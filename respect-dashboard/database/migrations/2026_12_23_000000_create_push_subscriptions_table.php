<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Which Firebase topics each worker's phone is subscribed to (see App\Services\Push\PushTopics). One row per person: the
 * token, factory and department the subscription was made for. A person whose current token / factory / department
 * differ from their row is not covered by topics yet and still gets the per-device push, so nobody is missed while the
 * subscriptions catch up (`push:sync-topics`, every minute).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->primary();
            // Same collation as users.remember_token / users.department, so they can be compared in SQL.
            $table->string('token', 512)->collation('utf8mb4_unicode_ci');
            $table->bigInteger('factory_id')->nullable();
            $table->string('department', 100)->collation('utf8mb4_unicode_ci')->default('');
            $table->json('topics');
            $table->timestamp('synced_at')->useCurrent();
        });

        Schema::table('push_deliveries', function (Blueprint $table) {
            // The topics a push was sent to, and how many phones were subscribed to them when it was sent.
            $table->json('topics')->nullable();
            $table->unsignedInteger('topic_recipients')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('push_deliveries', function (Blueprint $table) {
            $table->dropColumn(['topics', 'topic_recipients']);
        });
        Schema::dropIfExists('push_subscriptions');
    }
};
