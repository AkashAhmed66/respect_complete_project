<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the access paths the v1 API actually uses.
 *
 * The database is shared with the admin dashboard, so this migration is strictly additive
 * (no column or table is renamed or dropped) and every index is created only when missing.
 */
return new class extends Migration
{
    /** Content tables are listed per factory, newest first: (factory_id, date, id). */
    private const FEED_TABLES = ['notices', 'tips', 'trainings', 'surveys', 'happiness'];

    public function up(): void
    {
        // Login by phone number used to scan the whole users table.
        $this->index('users', 'users_phone_index', ['phone']);

        foreach (self::FEED_TABLES as $table) {
            $this->index($table, "{$table}_feed_index", ['factory_id', 'date', 'id']);
        }

        // "Has this user already answered?" lookups and per-user history.
        $this->index('survey_responses', 'survey_responses_user_survey_index', ['user_id', 'survey_id']);
        $this->index('happiness_responses', 'happiness_responses_user_survey_index', ['user_id', 'survey_id']);

        // One "seen" marker per (type, content, user): makes marking idempotent and race-free.
        $this->unique('notification_queues', 'notification_queues_unique', ['type', 'not_id', 'user_id']);

        // One badge row per user.
        $this->unique('notification_counts', 'notification_counts_user_unique', ['user_id']);

        // Ticket list per user and message list per ticket (cursor on id).
        $this->index('tickets', 'tickets_user_index', ['user_id', 'id']);
        $this->index('ticket_responses', 'ticket_responses_ticket_index', ['ticket_id', 'id']);

        // Token pruning (`sanctum:prune-expired`).
        $this->index('personal_access_tokens', 'personal_access_tokens_expires_index', ['expires_at']);
    }

    public function down(): void
    {
        // Intentionally empty: dropping indexes could silently degrade a shared production database.
    }

    private function index(string $table, string $name, array $columns): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
            return;
        }
        Schema::table($table, fn (Blueprint $t) => $t->index($columns, $name));
    }

    private function unique(string $table, string $name, array $columns): void
    {
        if (! Schema::hasTable($table) || Schema::hasIndex($table, $name)) {
            return;
        }
        Schema::table($table, fn (Blueprint $t) => $t->unique($columns, $name));
    }
};
