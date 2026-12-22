<?php

namespace App\Support\Security;

use App\Mail\DeleteFactoryMail;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

/**
 * Deleting a factory or a brand account is confirmed with a 4-digit code
 * emailed to the signed-in user. The code is generated and checked on the
 * server (stored hashed in the session for 10 minutes, single use).
 */
class DeletionConfirmation
{
    private const TTL_SECONDS = 600;

    public function __construct(private readonly Session $session) {}

    public function send(string $subject, int|string $id, string $email, string $what = 'the deletion'): void
    {
        $code = (string) random_int(1000, 9999);

        $this->session->put($this->key($subject, $id), [
            'hash' => Hash::make($code),
            'expires_at' => now()->addSeconds(self::TTL_SECONDS)->getTimestamp(),
        ]);

        Mail::to($email)->send(new DeleteFactoryMail([
            'title' => 'Enter this 4-digit code to confirm '.$what,
            'body' => 'Verification code: '.$code,
        ]));
    }

    /** Checks (and uses up) the code for this subject. */
    public function verify(string $subject, int|string $id, ?string $code): bool
    {
        $entry = $this->session->pull($this->key($subject, $id));

        return is_array($entry)
            && $code !== null
            && $entry['expires_at'] >= now()->getTimestamp()
            && Hash::check(trim($code), $entry['hash']);
    }

    /** The one code that confirms deleting this whole set of rows at once (it is no good for any other set). */
    public static function forMany(array $ids): string
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        sort($ids);

        return 'many-'.sha1(implode(',', $ids));
    }

    private function key(string $subject, int|string $id): string
    {
        return "deletion_confirmation.{$subject}.{$id}";
    }
}
