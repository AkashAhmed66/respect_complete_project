<?php

namespace App\Services\Content;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Serialises one user's submissions. Inside a transaction we take a row lock on the caller's own
 * `users` row, so "already submitted?" + insert cannot interleave for two parallel requests of the
 * same user, while different users never wait on each other (a lock on the survey row would make
 * everybody who takes the same quiz queue up). It needs no cache, so it also holds when the cache is down.
 */
class SubmissionGuard
{
    public function run(User $user, callable $work): mixed
    {
        return DB::transaction(function () use ($user, $work) {
            DB::table('users')->where('id', $user->id)->lockForUpdate()->value('id');

            return $work();
        });
    }
}
