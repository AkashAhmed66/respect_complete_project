<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Content posted by a super admin can go to several factories, each with its own departments.
 *
 * Such an item is stored once with `factory_id = -1` ("targeted") and one `content_targets` row per factory it goes to
 * (`departments` empty = every department of that factory). `factory_id = 0` still means everyone, and an ordinary
 * factory item is unchanged. `by_platform` marks what a super admin posted ("Posted by Super Admin" in the app, and
 * read-only for a factory's own admins); `posted_by` is the account that did it.
 */
return new class extends Migration
{
    private const CONTENT = ['notices', 'tips', 'trainings', 'surveys', 'happiness'];

    public function up(): void
    {
        if (! Schema::hasTable('content_targets')) {
            Schema::create('content_targets', function (Blueprint $table) {
                $table->id();
                $table->string('content_type', 20);
                $table->unsignedBigInteger('content_id');
                $table->unsignedBigInteger('factory_id');
                $table->text('departments')->nullable();
                $table->timestamps();

                $table->index(['content_type', 'content_id']);
                $table->index(['content_type', 'factory_id']);
            });
        }

        foreach ([...self::CONTENT, 'tickets'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                if (! Schema::hasColumn($name, 'by_platform')) {
                    $table->boolean('by_platform')->default(false);
                }
                if (! Schema::hasColumn($name, 'posted_by')) {
                    $table->unsignedBigInteger('posted_by')->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        foreach ([...self::CONTENT, 'tickets'] as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                foreach (['by_platform', 'posted_by'] as $column) {
                    if (Schema::hasColumn($name, $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
        Schema::dropIfExists('content_targets');
    }
};
