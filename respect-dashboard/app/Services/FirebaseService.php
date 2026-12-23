<?php

namespace App\Services;

use App\Jobs\SendChatPush;
use App\Jobs\SendContentPush;
use App\Jobs\SendPushChunk;
use App\Models\User;
use App\Services\Push\PushResult;
use App\Services\Push\PushTopics;
use App\Services\Push\TopicSubscriptions;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Throwable;

/**
 * Push notifications to the mobile app through Firebase Cloud Messaging.
 *
 * The device token lives in `users.remember_token` (written by the mobile API). Sending never breaks the
 * dashboard action that triggered it: a missing key file or an FCM error is logged and skipped.
 *
 * - Nothing is sent inside the web request. pushNotification()/pushChat() only queue a small job; a queue worker
 *   (queue "push", see docs/QUEUE-WORKERS.md) reads the audience in chunks, queues one job per 500 devices
 *   (SendPushChunk) so any number of workers send them in parallel, and a `push_deliveries` row follows the whole.
 * - People whose phone is subscribed to the audience's Firebase topics (`push_subscriptions`, kept by `push:sync-topics`)
 *   are notified with ONE call per topic, however many they are: Firebase does the fan-out. Everyone else (a new login,
 *   an older install the subscriptions have not reached yet) still gets the per-device push below, so nobody is missed.
 * - That audience is read from the database in chunks (never all at once) and filtered by department in SQL.
 * - The message carries only what the app reads, and is cut down to fit Firebase's size limit.
 * - Firebase's answer for each device is read: tokens it says are dead are cleared, and what was sent and what
 *   was not is counted and recorded (`push_deliveries`).
 */
class FirebaseService
{
    /** Devices per Firebase call. */
    private const BATCH = 500;

    /** Firebase refuses a message over 4096 bytes; keep room for the device token, the keys and some slack. */
    private const MAX_PAYLOAD_BYTES = 3500;

    public const CHAT_REPLY = 'reply';

    public const CHAT_CLOSED = 'closed';

    public const CHAT_EDITED = 'edited';

    public const CHAT_DELETED = 'deleted';

    /** A grievance the Super Admin opened for the worker. */
    public const CHAT_SENT = 'sent';

    /** Conversation changes that must not show a notification: the open app just reloads the chat. */
    private const SILENT_CHAT_EVENTS = [self::CHAT_EDITED, self::CHAT_DELETED];

    private const TITLE_LENGTH = 120;

    private const BODY_LENGTH = 140;

    /**
     * The fields of the pushed item that the app uses to open each screen (see `mapLegacyPushItem` in the app's
     * api/mappers.ts). The lists of quizzes and surveys ignore the item, so a short one is enough.
     */
    private const ITEM_FIELDS = [
        'ViewNoticeScreen' => ['id', 'title', 'description', 'description_html', 'date', 'imageUrl', 'author', 'departments', 'factory_id', 'by_platform'],
        'ViewTipScreen' => ['id', 'title', 'description', 'description_html', 'date', 'imageUrl', 'author', 'departments', 'factory_id', 'by_platform', 'categoryId', 'link', 'surveyId'],
        'ViewTrainingScreen' => ['id', 'title', 'description', 'description_html', 'date', 'imageUrl', 'author', 'departments', 'factory_id', 'by_platform', 'link', 'surveyId'],
        'ViewTicketScreen' => ['id', 'ticket_number', 'topic', 'title', 'details', 'details_html', 'status', 'anonymus', 'imageUrl', 'created_at', 'by_platform'],
        'survey' => ['id', 'title'],
        'happySurvey' => ['id', 'title'],
    ];

    /** Long free text that may be shortened when a message is too big, in the order it is tried. */
    private const SHORTENABLE = ['description', 'details'];

    /** The formatted copy of that text. It cannot be cut anywhere (a half tag is worse than none), so it goes first. */
    private const FORMATTED = ['description_html', 'details_html'];

    public function __construct(private ?Messaging $messaging = null) {}

    /**
     * Tell the audience of a piece of content (notice, tip, training, quiz, survey) that it was published: every
     * user of its factory in one of its departments, or everyone when it was published platform-wide (factory 0).
     *
     * Only queues the work, so the admin's request ends at once however many workers there are.
     */
    public function pushNotification(string $screen, object $item): void
    {
        SendContentPush::dispatch($screen, $this->snapshot($screen, $item));
    }

    /**
     * Tell a worker's app that their grievance conversation changed (queued, like pushNotification()). `$event` says
     * what happened: `reply` and `closed` show a notification; `edited` and `deleted` are silent (data only), they
     * just make an open app reload the chat.
     */
    public function pushChat(string $screen, object $ticket, string $event = self::CHAT_REPLY): void
    {
        SendChatPush::dispatch($screen, $this->snapshot($screen, $ticket), $event);
    }

    /**
     * Worker side of pushNotification(): builds the message once, records the delivery, and queues one job for every
     * 500 devices of the audience. Returns when everything is queued, not when it is sent.
     *
     * @param  array<string, mixed>|object  $item
     */
    public function fanOutNotification(string $screen, object $item): void
    {
        if (! $this->messaging()) {
            return;
        }

        $text = (string) ($item->description ?? '') ?: 'You have a new Survey';
        [$message, $shortened] = $this->message($screen, $item, (string) $item->title, $text);
        $message = json_decode(json_encode($message), true);

        $delivery = DB::table('push_deliveries')->insertGetId([
            'screen' => $screen,
            'status' => 'sending',
            'item_id' => $item->id ?? null,
            // -1 marks an item sent to several factories: the column only holds real factories (0 = everyone).
            'factory_id' => isset($item->factory_id) && (int) $item->factory_id >= 0 ? (int) $item->factory_id : null,
            'shortened' => $shortened,
        ]);

        $recipients = $chunks = 0;
        $seen = [];

        $recipients += $this->sendToTopics($delivery, $message, $item);

        // Only the people the topics do not cover yet, one job per 500 devices.
        $this->audience($item)->whereNotExists(TopicSubscriptions::inSync())->chunkById(self::BATCH, function ($users) use ($delivery, $message, &$recipients, &$chunks, &$seen) {
            // A device that several accounts share is notified once.
            $tokens = $users->pluck('remember_token')->filter()->reject(fn ($token) => isset($seen[$token]))->unique()->values();
            foreach ($tokens as $token) {
                $seen[$token] = true;
            }
            if ($tokens->isEmpty()) {
                return;
            }

            $recipients += $tokens->count();
            $chunks++;
            SendPushChunk::dispatch($delivery, $message, $tokens->all());
        });

        // chunks_total is written last: a chunk that finishes earlier cannot close the delivery before it is known.
        DB::table('push_deliveries')->where('id', $delivery)->update(['recipients' => $recipients, 'chunks_total' => $chunks]);
        $this->closeIfFinished($delivery);
    }

    /**
     * Worker side of one SendPushChunk: sends the message to up to 500 devices, reads Firebase's answer for each,
     * clears dead tokens and adds the counts to the delivery. `$final` = no more attempts: a Firebase outage is then
     * counted as failed devices instead of retried.
     *
     * @param  array<string, mixed>  $message
     * @param  array<int, string>  $tokens
     */
    public function sendChunk(int $delivery, array $message, array $tokens, bool $final = true): void
    {
        $messaging = $this->messaging();
        $sent = $failed = $pruned = 0;

        if ($messaging === null) {
            $failed = count($tokens);
        } else {
            try {
                [$sent, $failed, $pruned] = $this->sendTokens($messaging, CloudMessage::fromArray($message), collect($tokens));
            } catch (Throwable $e) {
                Log::warning('Push notification failed', ['error' => $e->getMessage()]);
                if (! $final) {
                    throw $e;
                }
                $failed = count($tokens);
            }
        }

        $this->settle($delivery, $sent, $failed, $pruned);
    }

    /** A chunk that could not be sent at all, even after retries: its devices count as failed. */
    public function abandonChunk(int $delivery, int $devices): void
    {
        $this->settle($delivery, 0, $devices, 0);
    }

    /**
     * Worker side of pushChat().
     *
     * @return PushResult
     */
    public function deliverChat(string $screen, object $ticket, string $event = self::CHAT_REPLY)
    {
        if (! ($messaging = $this->messaging())) {
            return PushResult::none();
        }

        $text = match ($event) {
            self::CHAT_CLOSED => 'Your grievance has been closed',
            self::CHAT_SENT => 'The Super Admin sent you a grievance',
            default => 'You got a reply from admin for your ticket',
        };
        [$message, $shortened] = $this->message($screen, $ticket, $event === self::CHAT_SENT ? 'Super Admin' : 'Admin', $text, $event, in_array($event, self::SILENT_CHAT_EVENTS, true));
        $audience = $this->withToken(User::query()->whereKey($ticket->user_id));

        return $this->deliver($messaging, $audience, $message, $shortened);
    }

    /**
     * The few fields a worker needs to build the message: what the app opens the screen with, plus what the audience
     * and the text come from. Small on purpose, it travels through the queue.
     *
     * @return array<string, mixed>
     */
    private function snapshot(string $screen, object $item): array
    {
        $all = $item instanceof Arrayable ? $item->toArray() : (array) $item;
        // Posted to several factories by a super admin: who it goes to travels with it (the queue worker has no models).
        if (method_exists($item, 'isTargeted') && $item->isTargeted()) {
            $all['audience'] = $item->audience();
        }

        return Arr::only($all, array_unique([...(self::ITEM_FIELDS[$screen] ?? ['id', 'title']), 'title', 'description', 'description_html', 'details_html', 'factory_id', 'departments', 'user_id', 'audience', 'by_platform']));
    }

    /** Users who have a device token. Only the id and the token are read. */
    private function withToken(Builder $query): Builder
    {
        return $query->whereNotNull('remember_token')->where('remember_token', '!=', '')->select(['id', 'remember_token']);
    }

    /**
     * One Firebase call per topic of the audience, for the people who are subscribed to them. Returns how many people that
     * covers. A topic nobody is subscribed to is not sent at all.
     *
     * @param  array<string, mixed>  $message
     */
    private function sendToTopics(int $delivery, array $message, object $item): int
    {
        $topics = PushTopics::forAudience($item);
        $covered = $topics === [] ? 0 : $this->audience($item)->whereExists(TopicSubscriptions::inSync())->count();
        if ($covered === 0) {
            return 0;
        }

        $failed = 0;
        foreach ($topics as $topic) {
            try {
                $this->messaging()?->send(CloudMessage::fromArray($message + ['topic' => $topic]));
            } catch (Throwable $e) {
                $failed++;
                Log::warning('Push notification to a topic failed', ['topic' => $topic, 'error' => $e->getMessage()]);
            }
        }

        DB::table('push_deliveries')->where('id', $delivery)->update([
            'topics' => json_encode($topics),
            'topic_recipients' => $covered,
            'sent' => DB::raw('sent + '.($failed === 0 ? $covered : 0)),
            'failed' => DB::raw('failed + '.($failed === 0 ? 0 : $covered)),
        ]);

        return $covered;
    }

    /** The topic subscriptions of the phones, kept in step with the database (see TopicSubscriptions). */
    public function topicSubscriptions(): ?TopicSubscriptions
    {
        $messaging = $this->messaging();

        return $messaging ? new TopicSubscriptions($messaging) : null;
    }

    private function audience(object $item): Builder
    {
        $query = $this->withToken(User::query());

        if ((string) $item->factory_id === '0') {
            return $query;
        }

        // Several factories, each with its own departments (or all of them).
        if (! empty($item->audience) && is_array($item->audience)) {
            return $query->where(function (Builder $any) use ($item) {
                $none = true;
                foreach ($item->audience as $target) {
                    $target = (array) $target;
                    $names = collect(explode(',', (string) ($target['departments'] ?? '')))->map(fn ($name) => trim($name))->filter()->unique()->values();
                    $any->orWhere(function (Builder $one) use ($target, $names) {
                        $one->where('factory_id', $target['factory_id']);
                        if (! ($target['all'] ?? false)) {
                            $names->isEmpty() ? $one->whereRaw('1 = 0') : $one->whereIn(DB::raw('TRIM(department)'), $names->all());
                        }
                    });
                    $none = false;
                }
                if ($none) {
                    $any->whereRaw('1 = 0');
                }
            });
        }

        $departments = collect(explode(',', (string) ($item->departments ?? '')))
            ->map(fn ($name) => trim($name))->filter()->unique()->values();

        // No departments chosen: nobody (as always).
        return $departments->isEmpty()
            ? $query->whereRaw('1 = 0')
            : $query->where('factory_id', $item->factory_id)->whereIn(DB::raw('TRIM(department)'), $departments->all());
    }

    /**
     * The message: a short title and body, plus the slimmed item. Returns [message, whether it was shortened].
     *
     * @return array{0: CloudMessage, 1: bool}
     */
    private function message(string $screen, object $item, string $title, string $text, ?string $event = null, bool $silent = false): array
    {
        $title = Str::limit($title, self::TITLE_LENGTH, '…');
        // The tray only has room for a few lines; the full text travels in the item.
        $body = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), self::BODY_LENGTH, '…');

        $fields = self::ITEM_FIELDS[$screen] ?? ['id', 'title'];
        $slim = Arr::only($item instanceof Arrayable ? $item->toArray() : (array) $item, $fields);

        $data = fn (array $slim, bool $cut) => ['screen' => $screen, 'item' => json_encode($slim, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
            + ($event !== null ? ['event' => $event] : [])
            + ($cut ? ['truncated' => '1'] : []);
        $fits = fn (array $slim, bool $cut) => $this->size($title, $body, $data($slim, $cut)) <= self::MAX_PAYLOAD_BYTES;

        $cut = false;
        if (! $fits($slim, $cut)) {
            // The plain text still carries the words (the app shows that when the formatted copy did not fit).
            $slim = Arr::except($slim, self::FORMATTED);
            $cut = true;
        }
        if (! $fits($slim, $cut)) {
            // Which departments it went to is the least useful part of the item.
            unset($slim['departments']);
            $cut = true;
        }
        if (! $fits($slim, $cut)) {
            foreach (self::SHORTENABLE as $field) {
                if (! isset($slim[$field])) {
                    continue;
                }
                $original = (string) $slim[$field];
                $length = mb_strlen($original);
                while (! $fits($slim, $cut) && $length > 40) {
                    $length = (int) floor($length * 0.85);
                    $slim[$field] = mb_substr($original, 0, $length).'…';
                }
                break;
            }
        }
        if (! $fits($slim, $cut)) {
            // Still too big (an enormous title): just enough to open the screen.
            $slim = ['id' => $slim['id'] ?? null, 'title' => Str::limit($title, 80, '…')];
        }

        if ($cut) {
            Log::info('Push notification payload shortened to fit Firebase\'s size limit.', ['screen' => $screen, 'item' => $item->id ?? null]);
        }

        $message = CloudMessage::new();
        if ($silent) {
            // Data only: nothing in the tray, but a running app gets it at once (high priority wakes it).
            $message = $message->withData($data($slim, $cut))
                ->withAndroidConfig(['priority' => 'high'])
                ->withApnsConfig(['headers' => ['apns-priority' => '5', 'apns-push-type' => 'background'], 'payload' => ['aps' => ['content-available' => 1]]]);
        } else {
            // High priority, so a phone in power saving shows it at once instead of batching it.
            $message = $message->withNotification(['title' => $title, 'body' => $body])->withData($data($slim, $cut))
                ->withAndroidConfig(['priority' => 'high']);
        }

        return [$message, $cut];
    }

    /** Bytes of the notification and data parts of a message, as Firebase counts them. */
    private function size(string $title, string $body, array $data): int
    {
        return strlen((string) json_encode(['notification' => ['title' => $title, 'body' => $body], 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** Send to the audience in chunks (one worker, used for a single worker's chat reply) and read Firebase's answer. */
    private function deliver(Messaging $messaging, Builder $audience, CloudMessage $message, bool $shortened): PushResult
    {
        $recipients = $sent = $failed = $pruned = 0;
        $seen = [];

        $audience->chunkById(self::BATCH, function ($users) use ($messaging, $message, &$recipients, &$sent, &$failed, &$pruned, &$seen) {
            $tokens = $users->pluck('remember_token')->filter()->reject(fn ($token) => isset($seen[$token]))->unique()->values();
            foreach ($tokens as $token) {
                $seen[$token] = true;
            }
            if ($tokens->isEmpty()) {
                return;
            }
            $recipients += $tokens->count();

            try {
                [$ok, $bad, $cleared] = $this->sendTokens($messaging, $message, $tokens);
            } catch (Throwable $e) {
                // This chunk is lost, the next ones are still sent.
                $failed += $tokens->count();
                Log::warning('Push notification failed', ['error' => $e->getMessage()]);

                return;
            }
            $sent += $ok;
            $failed += $bad;
            $pruned += $cleared;
        });

        return new PushResult($recipients, $sent, $failed, $pruned, $shortened);
    }

    /**
     * One Firebase call for up to 500 devices. Tokens Firebase says are dead (uninstalled apps, signed-out devices) are
     * cleared, so they are not sent to again; a new login brings a new token.
     *
     * @param  \Illuminate\Support\Collection<int, string>  $tokens
     * @return array{0: int, 1: int, 2: int} sent, failed, cleared
     */
    private function sendTokens(Messaging $messaging, CloudMessage $message, $tokens): array
    {
        $report = $messaging->sendMulticast($message, $tokens->all());

        $dead = array_values(array_unique(array_merge($report->unknownTokens(), $report->invalidTokens())));
        $pruned = $dead === [] ? 0 : User::query()->whereIn('remember_token', $dead)->update(['remember_token' => null]);

        $other = $report->failures()->filter(fn ($item) => ! in_array($item->target()->value(), $dead, true))->getItems();
        if ($other !== []) {
            Log::warning('Push notification was refused for some devices', [
                'count' => count($other),
                'first_error' => $other[0]->error()?->getMessage(),
            ]);
        }

        return [$report->successes()->count(), $report->failures()->count(), $pruned];
    }

    /** Adds one finished chunk to the delivery's counts, and closes the delivery when it was the last. */
    private function settle(int $delivery, int $sent, int $failed, int $pruned): void
    {
        try {
            DB::table('push_deliveries')->where('id', $delivery)->update([
                'sent' => DB::raw('sent + '.$sent),
                'failed' => DB::raw('failed + '.$failed),
                'pruned' => DB::raw('pruned + '.$pruned),
                'chunks_done' => DB::raw('chunks_done + 1'),
            ]);
            $this->closeIfFinished($delivery);
        } catch (Throwable $e) {
            Log::warning('Could not record the push delivery: '.$e->getMessage());
        }
    }

    /** Marks the delivery completed once every chunk is accounted for (and the coordinator knows how many there are). */
    private function closeIfFinished(int $delivery): void
    {
        DB::table('push_deliveries')
            ->where('id', $delivery)->where('status', 'sending')
            ->whereNotNull('chunks_total')->whereColumn('chunks_done', '>=', 'chunks_total')
            ->update(['status' => 'completed', 'finished_at' => now()]);
    }

    private function messaging(): ?Messaging
    {
        if ($this->messaging !== null) {
            return $this->messaging;
        }

        $credentials = config('services.firebase.credentials');
        if (! $credentials || ! is_file($credentials)) {
            Log::warning('Push notifications are off: Firebase credentials file not found.', ['path' => $credentials]);

            return null;
        }

        try {
            return $this->messaging = (new Factory)->withServiceAccount($credentials)->createMessaging();
        } catch (Throwable $e) {
            Log::warning('Push notifications are off: '.$e->getMessage());

            return null;
        }
    }
}
