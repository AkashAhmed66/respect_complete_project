<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\Support\Fixtures;
use Tests\TestCase;

class MeTest extends TestCase
{
    use DatabaseTransactions, Fixtures;

    public function test_me_returns_the_profile_with_the_placeholder_avatar_as_null(): void
    {
        $user = $this->makeUser(['imageUrl' => 'user.jpg']);

        $this->getJson('/api/v1/me', $this->bearer($user))
            ->assertOk()->assertJsonPath('data.id', $user->id)->assertJsonPath('data.image_url', null);
    }

    public function test_change_password_requires_the_current_one_and_revokes_other_sessions(): void
    {
        $user = $this->makeUser();
        $other = $user->createToken('other-phone');
        $headers = $this->bearer($user);

        $this->putJson('/api/v1/me/password', [
            'current_password' => 'wrong', 'password' => 'Brand#New123', 'password_confirmation' => 'Brand#New123',
        ], $headers)->assertStatus(422)->assertJsonValidationErrors('current_password');

        $this->putJson('/api/v1/me/password', [
            'current_password' => 'Secret#123', 'password' => 'short', 'password_confirmation' => 'short',
        ], $headers)->assertStatus(422)->assertJsonValidationErrors('password');

        $this->putJson('/api/v1/me/password', [
            'current_password' => 'Secret#123', 'password' => 'Brand#New123', 'password_confirmation' => 'Brand#New123',
        ], $headers)->assertNoContent();

        $this->assertTrue(\Hash::check('Brand#New123', $user->fresh()->password));
        $this->assertNull(\Laravel\Sanctum\PersonalAccessToken::find($other->accessToken->id), 'other sessions must be revoked');
    }

    public function test_photo_upload_validates_type_and_stores_an_unguessable_name(): void
    {
        $user = $this->makeUser();
        config(['respect.images.disk_path' => sys_get_temp_dir().'/respect-test-images-'.uniqid()]);

        $this->post('/api/v1/me/photo', ['image' => UploadedFile::fake()->create('evil.php', 10, 'text/x-php')], $this->bearer($user) + ['Accept' => 'application/json'])
            ->assertStatus(422)->assertJsonValidationErrors('image');

        $this->post('/api/v1/me/photo', ['image' => UploadedFile::fake()->image('me.png', 200, 200)], $this->bearer($user) + ['Accept' => 'application/json'])
            ->assertOk();

        $stored = $user->fresh()->imageUrl;
        $this->assertMatchesRegularExpression('/^avatar-[0-9a-f-]{36}\.png$/', $stored);
        $this->assertFileExists(config('respect.images.disk_path').'/'.$stored);
    }

    public function test_device_token_can_be_updated_and_cleared(): void
    {
        $user = $this->makeUser();
        $headers = $this->bearer($user);

        $this->putJson('/api/v1/me/device', ['fcm_token' => 'tok-1'], $headers)->assertNoContent();
        $this->assertSame('tok-1', $user->fresh()->fcm_token);

        $this->putJson('/api/v1/me/device', ['fcm_token' => null], $headers)->assertNoContent();
        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_badges_default_to_zero_and_reset_adjusts_more_like_the_legacy_api(): void
    {
        $user = $this->makeUser();
        $headers = $this->bearer($user);

        $this->getJson('/api/v1/me/badges', $headers)->assertOk()
            ->assertJsonPath('data', ['notice' => 0, 'tips' => 0, 'quiz' => 0, 'survey' => 0, 'ticket' => 0, 'training' => 0, 'more' => 0]);

        DB::table('notification_counts')->insert([
            'user_id' => $user->id, 'factory_id' => $user->factory_id, 'notice_count' => 4, 'quiz_count' => 2, 'more_count' => 3,
        ]);

        // A reset answers with every badge as it is now, so the app needs no second request.
        $this->postJson('/api/v1/me/badges/notice/reset', [], $headers)->assertOk()
            ->assertJsonPath('data.notice', 0)->assertJsonPath('data.quiz', 2)->assertJsonPath('data.more', 3);
        $this->postJson('/api/v1/me/badges/quiz/reset', [], $headers)->assertOk()
            ->assertJsonPath('data.quiz', 0)->assertJsonPath('data.more', 2);

        $this->getJson('/api/v1/me/badges', $headers)
            ->assertJsonPath('data.notice', 0)->assertJsonPath('data.quiz', 0)
            ->assertJsonPath('data.more', 2); // only quiz/survey/training lower "more", by one
    }

    public function test_badge_reset_only_accepts_known_counters_and_never_touches_other_users(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        DB::table('notification_counts')->insert(['user_id' => $other->id, 'factory_id' => 1, 'notice_count' => 9]);

        $this->postJson('/api/v1/me/badges/notice_count; DROP TABLE users/reset', [], $this->bearer($user))->assertNotFound();
        $this->postJson('/api/v1/me/badges/notice/reset', [], $this->bearer($user))->assertOk();

        $this->assertSame(9, (int) DB::table('notification_counts')->where('user_id', $other->id)->value('notice_count'));
    }
}
