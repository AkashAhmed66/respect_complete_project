<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A deliberate, client-facing error. Rendered as the standard envelope
 * `{message, code, request_id}` with the given HTTP status.
 */
class ApiException extends RuntimeException
{
    /** @param array<string, array<int, string>>|null $errors */
    public function __construct(
        public readonly int $status,
        public readonly string $errorCode,
        string $message,
        public readonly ?array $errors = null,
    ) {
        parent::__construct($message);
    }

    public static function unauthenticated(string $code = 'unauthenticated', string $message = 'Unauthenticated.'): self
    {
        return new self(401, $code, $message);
    }

    public static function forbidden(string $code = 'forbidden', string $message = 'This action is not allowed.'): self
    {
        return new self(403, $code, $message);
    }

    public static function notFound(string $message = 'Not found.'): self
    {
        return new self(404, 'not_found', $message);
    }

    public static function conflict(string $code, string $message): self
    {
        return new self(409, $code, $message);
    }
}
