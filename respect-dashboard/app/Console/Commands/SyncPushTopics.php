<?php

namespace App\Console\Commands;

use App\Services\FirebaseService;
use Illuminate\Console\Command;

/**
 * Subscribes workers' phones to their Firebase topics (and unsubscribes the ones who logged out), so a published notice is
 * sent with one call per department instead of one per phone. Scheduled every minute; run it by hand after a deploy to
 * subscribe everyone at once (`--limit=20000`). See docs/PUSH-TOPICS.md.
 */
class SyncPushTopics extends Command
{
    protected $signature = 'push:sync-topics {--limit=5000 : the most people subscribed (and the most unsubscribed) in one run}';

    protected $description = 'Keep the phones subscribed to the right Firebase topics';

    public function handle(FirebaseService $firebase): int
    {
        $subscriptions = $firebase->topicSubscriptions();
        if (! $subscriptions) {
            $this->warn('Firebase is not configured: nothing to do.');

            return self::SUCCESS;
        }

        $result = $subscriptions->sync(max(1, (int) $this->option('limit')));
        $this->info(sprintf(
            'Subscribed %d, unsubscribed %d, cleared %d dead tokens, %d failed (tried again next run).',
            $result['subscribed'], $result['unsubscribed'], $result['cleared'], $result['failed'],
        ));

        return self::SUCCESS;
    }
}
