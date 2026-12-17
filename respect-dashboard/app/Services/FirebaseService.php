<?php

namespace App\Services;

use App\Models\User;
use App\Services\Push\PushResult;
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
 * - The audience is read from the database in chunks (never all at once) and filtered by department in SQL.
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

    private const TITLE_LENGTH = 120;

    private const BODY_LENGTH = 140;

    /**
     * The fields of the pushed item that the app uses to open each screen (see `mapLegacyPushItem` in the app's
     * api/mappers.ts). The lists of quizzes and surveys ignore the item, so a short one is enough.
     */
    private const ITEM_FIELDS = [
        'ViewNoticeScreen' => ['id', 'title', 'description', 'date', 'imageUrl', 'author', 'departments', 'factory_id'],
        'ViewTipScreen' => ['id', 'title', 'description', 'date', 'imageUrl', 'author', 'departments', 'factory_id', 'categoryId', 'link', 'surveyId'],
        'ViewTrainingScreen' => ['id', 'title', 'description', 'date', 'imageUrl', 'author', 'departments', 'factory_id', 'link', 'surveyId'],
        'ViewTicketScreen' => ['id', 'ticket_number', 'topic', 'title', 'details', 'status', 'anonymus', 'imageUrl', 'created_at'],
        'survey' => ['id', 'title'],
        'happySurvey' => ['id', 'title'],
    ];

    /** Long free text that may be shortened when a message is too big, in the order it is tried. */
    private const SHORTENABLE = ['description', 'details'];

    public function __construct(private ?Messaging $messaging = null) {}

    /**
     * Tell the audience of a piece of content (notice, tip, training, quiz, survey) that it was published: every
     * user of its factory in one of its departments, or everyone when it was published platform-wide (factory 0).
     *
     * @return PushResult how it went (no native return type: callers ignore it, and test doubles return nothing)
     */
    public function pushNotification(string $screen, object $item)
    {
        if (! ($messaging = $this->messaging())) {
            return PushResult::none();
        }

        $text = (string) ($item->description ?? '') ?: 'You have a new Survey';
        [$message, $shortened] = $this->message($screen, $item, (string) $item->title, $text);

        $result = $this->deliver($messaging, $this->audience($item), $message, $shortened);
        $this->record($screen, $item, $result);

        return $result;
    }

    /**
     * Tell a worker that the factory replied to their grievance.
     *
     * @return PushResult
     */
    public function pushChat(string $screen, object $ticket)
    {
        if (! ($messaging = $this->messaging())) {
            return PushResult::none();
        }

        [$message, $shortened] = $this->message($screen, $ticket, 'Admin', 'You got a reply from admin for your ticket');
        $audience = $this->withToken(User::query()->whereKey($ticket->user_id));

        return $this->deliver($messaging, $audience, $message, $shortened);
    }

    /** Users who have a device token. Only the id and the token are read. */
    private function withToken(Builder $query): Builder
    {
        return $query->whereNotNull('remember_token')->where('remember_token', '!=', '')->select(['id', 'remember_token']);
    }

    private function audience(object $item): Builder
    {
        $query = $this->withToken(User::query());

        if ((string) $item->factory_id === '0') {
            return $query;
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
    private function message(string $screen, object $item, string $title, string $text): array
    {
        $title = Str::limit($title, self::TITLE_LENGTH, '…');
        // The tray only has room for a few lines; the full text travels in the item.
        $body = Str::limit(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), self::BODY_LENGTH, '…');

        $fields = self::ITEM_FIELDS[$screen] ?? ['id', 'title'];
        $slim = Arr::only($item instanceof Arrayable ? $item->toArray() : (array) $item, $fields);

        $data = fn (array $slim, bool $cut) => ['screen' => $screen, 'item' => json_encode($slim, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]
            + ($cut ? ['truncated' => '1'] : []);
        $fits = fn (array $slim, bool $cut) => $this->size($title, $body, $data($slim, $cut)) <= self::MAX_PAYLOAD_BYTES;

        $cut = false;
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

        $message = CloudMessage::new()
            ->withNotification(['title' => $title, 'body' => $body])
            ->withData($data($slim, $cut));

        return [$message, $cut];
    }

    /** Bytes of the notification and data parts of a message, as Firebase counts them. */
    private function size(string $title, string $body, array $data): int
    {
        return strlen((string) json_encode(['notification' => ['title' => $title, 'body' => $body], 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    /** Send to the audience in chunks, read Firebase's answer for each device, and clear tokens it says are dead. */
    private function deliver(Messaging $messaging, Builder $audience, CloudMessage $message, bool $shortened): PushResult
    {
        $recipients = $sent = $failed = $pruned = 0;
        $seen = [];

        $audience->chunkById(self::BATCH, function ($users) use ($messaging, $message, &$recipients, &$sent, &$failed, &$pruned, &$seen) {
            // A device that several accounts share is notified once.
            $tokens = $users->pluck('remember_token')->filter()->reject(fn ($token) => isset($seen[$token]))->unique()->values();
            foreach ($tokens as $token) {
                $seen[$token] = true;
            }
            if ($tokens->isEmpty()) {
                return;
            }
            $recipients += $tokens->count();

            try {
                $report = $messaging->sendMulticast($message, $tokens->all());
            } catch (Throwable $e) {
                // This chunk is lost, the next ones are still sent.
                $failed += $tokens->count();
                Log::warning('Push notification failed', ['error' => $e->getMessage()]);

                return;
            }

            $sent += $report->successes()->count();
            $failed += $report->failures()->count();

            $dead = array_values(array_unique(array_merge($report->unknownTokens(), $report->invalidTokens())));
            if ($dead !== []) {
                // Uninstalled apps and signed-out devices: stop sending to them. A new login brings a new token.
                $pruned += User::query()->whereIn('remember_token', $dead)->update(['remember_token' => null]);
            }

            $other = $report->failures()->filter(fn ($item) => ! in_array($item->target()->value(), $dead, true))->getItems();
            if ($other !== []) {
                Log::warning('Push notification was refused for some devices', [
                    'count' => count($other),
                    'first_error' => $other[0]->error()?->getMessage(),
                ]);
            }
        });

        return new PushResult($recipients, $sent, $failed, $pruned, $shortened);
    }

    /** Keep the outcome, so "did everyone get it?" can be answered. Never breaks the publishing that called it. */
    private function record(string $screen, object $item, PushResult $result): void
    {
        try {
            DB::table('push_deliveries')->insert([
                'screen' => $screen,
                'item_id' => $item->id ?? null,
                'factory_id' => isset($item->factory_id) ? (int) $item->factory_id : null,
                'recipients' => $result->recipients,
                'sent' => $result->sent,
                'failed' => $result->failed,
                'pruned' => $result->pruned,
                'shortened' => $result->shortened,
            ]);
        } catch (Throwable $e) {
            Log::warning('Could not record the push delivery: '.$e->getMessage());
        }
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
