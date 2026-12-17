<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Throwable;

/**
 * Push notifications to the mobile app through Firebase Cloud Messaging.
 *
 * The device token lives in `users.remember_token` (written by the mobile
 * API). Sending never breaks the dashboard action that triggered it: a
 * missing key file or an FCM error is logged and skipped.
 */
class FirebaseService
{
    private const BATCH = 500;

    private ?Messaging $messaging = null;

    /**
     * Tell the audience of a piece of content (notice, tip, training, quiz,
     * survey) that it was published: every user of its factory in one of its
     * departments, or everyone when it was published platform-wide (factory 0).
     */
    public function pushNotification(string $screen, object $item): void
    {
        $tokens = $this->audience($item)->pluck('remember_token')->filter()->unique()->values();

        $body = $item->description ?? null ?: 'You have a new Survey';
        $this->sendToTokens($tokens, (string) $item->title, (string) $body, ['screen' => $screen, 'item' => $item]);
    }

    /** Tell a worker that the factory replied to their grievance. */
    public function pushChat(string $screen, object $ticket): void
    {
        $token = User::query()->whereKey($ticket->user_id)->value('remember_token');
        if ($token) {
            $this->sendToTokens(collect([$token]), 'Admin', 'You got a reply from admin for your ticket', ['screen' => $screen, 'item' => $ticket]);
        }
    }

    private function audience(object $item): Collection
    {
        $query = User::query()->whereNotNull('remember_token')->select(['id', 'remember_token', 'department']);

        if ((string) $item->factory_id === '0') {
            return $query->get();
        }

        $departments = collect(explode(',', (string) ($item->departments ?? '')))->map(fn ($d) => trim($d))->filter();

        return $query->where('factory_id', $item->factory_id)->get()
            ->filter(fn (User $user) => $departments->contains(trim((string) $user->department)));
    }

    private function sendToTokens(Collection $tokens, string $title, string $body, array $data): void
    {
        if ($tokens->isEmpty() || ! ($messaging = $this->messaging())) {
            return;
        }

        $message = CloudMessage::new()
            ->withNotification(['title' => $title, 'body' => $body])
            ->withData(array_map(fn ($value) => is_scalar($value) ? (string) $value : json_encode($value), $data));

        foreach ($tokens->chunk(self::BATCH) as $chunk) {
            try {
                $messaging->sendMulticast($message, $chunk->values()->all());
            } catch (Throwable $e) {
                Log::warning('Push notification failed', ['error' => $e->getMessage()]);
            }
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
