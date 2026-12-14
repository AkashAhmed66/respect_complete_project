<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ticket_responses', function (Blueprint $table) {
            $table->unsignedBigInteger('reply_to_id')->nullable()->after('ticket_id');
            $table->timestamp('edited_at')->nullable();
            $table->boolean('is_deleted')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('ticket_responses', function (Blueprint $table) {
            $table->dropColumn(['reply_to_id', 'edited_at', 'is_deleted']);
        });
    }
};
