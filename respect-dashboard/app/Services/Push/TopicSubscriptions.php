<?php

namespace App\Services\Push;

use App\Models\User;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Throwable;

/**
 * Keeps each phone's Firebase topics in step with the database: `users.remember_token` (the device token), `factory_id` and
 * `department`. Run every minute by `push:sync-topics`.
 *
 * `push_subscriptions` holds one row per person who is subscribed: the token, factory and department it was made for. A
 * person whose current values differ from their row (a new login, a changed department) is "pending": they still get
 * the per-device push until the next run subscribes them. A person who logged out, or was deleted, is unsubscribed so
 * the phone stops receiving topic messages.
 */
final class TopicSubscriptions
{
    /** Firebase takes at most 1000 tokens per subscribe / unsubscribe call. */
    private const TOKENS_PER_CALL = 1000;

    public function __construct(private Messaging $messaging) {}

    /**
     * A SQL condition for "this user's subscription row matches who they are now", to be used with whereExists /
     * whereNotExists on a query over `users`.
     */
    public static function inSync(): \Closure
    {
        return fn (QueryBuilder $row) => $row->selectRaw('1')->from('push_subscriptions as ps')
            ->whereColumn('ps.user_id', 'users.id')
            ->whereColumn('ps.token', 'users.remember_token')
            ->whereRaw('ps.factory_id <=> users.factory_id')
            ->whereRaw("ps.department = LOWER(TRIM(COALESCE(users.department, '')))");
    }

    /**
     * One pass: subscribe the pending people, unsubscribe the ones who left. Does at most `$limit` people of each kind.
     *
     * @return array{subscribed: int, unsubscribed: int, cleared: int, failed: int}
     */
    public function sync(int $limit = 5000): array
    {
        $pending = User::query()->select(['id', 'factory_id', 'department', 'remember_token'])
            ->whereNotNull('remember_token')->where('remember_token', '!=', '')
            ->whereNotExists(self::inSync())
            ->orderBy('id')->limit($limit)->get();

        $rows = DB::table('push_subscriptions')->whereIn('user_id', $pending->pluck('id'))->get()->keyBy('user_id');

        $stale = DB::table('push_subscriptions as ps')->leftJoin('users as u', 'u.id', '=', 'ps.user_id')
            ->where(fn ($q) => $q->whereNull('u.id')->orWhereNull('u.remember_token')->orWhere('u.remember_token', ''))
            ->select('ps.*')->limit($limit)->get();

        // What to take off which devices first (a device that changed hands, or left a department)...
        $unsubscribe = [];
        foreach ($stale as $row) {
            foreach (json_decode($row->topics, true) ?: [] as $topic) {
                $unsubscribe[$topic][$row->token] = true;
            }
        }
        $desired = [];
        foreach ($pending as $user) {
            $topics = PushTopics::forUser($user->factory_id === null ? null : (int) $user->factory_id, $user->department);
            $desired[$user->id] = $topics;
            if ($old = $rows->get($user->id)) {
                $before = json_decode($old->topics, true) ?: [];
                $gone = $old->token === $user->remember_token ? array_diff($before, $topics) : $before;
                foreach ($gone as $topic) {
                    $unsubscribe[$topic][$old->token] = true;
                }
            }
        }
        // ... then what to put on which devices.
        $subscribe = [];
        foreach ($pending as $user) {
            foreach ($desired[$user->id] as $topic) {
                $subscribe[$topic][$user->remember_token] = true;
            }
        }

        $unsubscribeFailed = $this->run($unsubscribe, fn (string $topic, array $tokens) => $this->messaging->unsubscribeFromTopic($topic, $tokens));
        $subscribeFailed = $this->run($subscribe, fn (string $topic, array $tokens) => $this->messaging->subscribeToTopic($topic, $tokens));

        $dead = array_keys(array_filter($subscribeFailed + $unsubscribeFailed, fn ($why) => $why === 'dead'));
        $cleared = $dead === [] ? 0 : User::query()->whereIn('remember_token', $dead)->update(['remember_token' => null]);

        $subscribed = 0;
        foreach ($pending as $user) {
            if (isset($subscribeFailed[$user->remember_token])) {
                continue; // tried again next run (or the token was dead and the person is no longer pending)
            }
            DB::table('push_subscriptions')->updateOrInsert(['user_id' => $user->id], [
                'token' => $user->remember_token,
                'factory_id' => $user->factory_id,
                'department' => PushTopics::key($user->department),
                'topics' => json_encode($desired[$user->id]),
                'synced_at' => now(),
            ]);
            $subscribed++;
        }

        $unsubscribed = 0;
        foreach ($stale as $row) {
            if (isset($unsubscribeFailed[$row->token]) && $unsubscribeFailed[$row->token] !== 'dead') {
                continue; // keep the row so the next run tries again
            }
            DB::table('push_subscriptions')->where('user_id', $row->user_id)->delete();
            $unsubscribed++;
        }

        return ['subscribed' => $subscribed, 'unsubscribed' => $unsubscribed, 'cleared' => $cleared, 'failed' => count($subscribeFailed) + count($unsubscribeFailed)];
    }

    /**
     * Runs one Firebase call per topic and 1000 tokens. Returns the tokens that failed, each with why: `dead` (Firebase says
     * the token is not valid any more) or `error` (try again later).
     *
     * @param  array<string, array<string, true>>  $topics  topic => [token => true]
     * @return array<string, 'dead'|'error'>
     */
    private function run(array $topics, callable $call): array
    {
        $failed = [];
        foreach ($topics as $topic => $tokens) {
            foreach (array_chunk(array_keys($tokens), self::TOKENS_PER_CALL) as $chunk) {
                try {
                    $answer = $call((string) $topic, $chunk)[$topic] ?? [];
                } catch (Throwable $e) {
                    Log::warning('Push topic subscription call failed', ['topic' => $topic, 'error' => $e->getMessage()]);
                    foreach ($chunk as $token) {
                        $failed[$token] ??= 'error';
                    }

                    continue;
                }
                foreach ($answer as $token => $result) {
                    if ($result !== 'OK') {
                        $failed[$token] = in_array($result, ['NOT_FOUND', 'INVALID_ARGUMENT', 'UNREGISTERED'], true) ? 'dead' : ($failed[$token] ?? 'error');
                    }
                }
            }
        }

        return $failed;
    }
}
