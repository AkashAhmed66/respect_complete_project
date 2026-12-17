<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\Support\Fixtures;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use DatabaseTransactions, Fixtures;

    public function test_login_with_email_returns_token_and_user(): void
    {
        $user = $this->makeUser(['email' => 'a@example.test']);

        $this->postJson('/api/v1/auth/login', ['identifier' => 'a@example.test', 'password' => 'Secret#123'])
            ->assertOk()
            ->assertJsonStructure(['token', 'token_type', 'expires_at', 'user' => ['id', 'name', 'factory_id', 'department']])
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonMissingPath('user.password')
            ->assertJsonMissingPath('user.remember_token');
    }

    public function test_login_with_phone_and_device_token_registers_push_token(): void
    {
        $user = $this->makeUser(['phone' => '01712345678']);

        $this->postJson('/api/v1/auth/login', [
            'identifier' => '0171 234-5678', 'password' => 'Secret#123', 'device' => ['fcm_token' => 'device-abc'],
        ])->assertOk();

        $this->assertSame('device-abc', $user->fresh()->fcm_token);
    }

    public function test_device_token_moves_to_the_latest_account_on_that_device(): void
    {
        $first = $this->makeUser();
        $second = $this->makeUser();
        $first->forceFill(['remember_token' => 'shared-device'])->save();

        $this->postJson('/api/v1/auth/login', [
            'identifier' => $second->email, 'password' => 'Secret#123', 'device' => ['fcm_token' => 'shared-device'],
        ])->assertOk();

        $this->assertNull($first->fresh()->fcm_token, 'the previous account must stop receiving pushes');
        $this->assertSame('shared-device', $second->fresh()->fcm_token);
    }

    public function test_wrong_password_and_unknown_user_are_indistinguishable(): void
    {
        $user = $this->makeUser();

        $wrong = $this->postJson('/api/v1/auth/login', ['identifier' => $user->email, 'password' => 'nope'])
            ->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');
        $unknown = $this->postJson('/api/v1/auth/login', ['identifier' => 'ghost@example.test', 'password' => 'nope'])
            ->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');

        $this->assertSame($wrong->json('message'), $unknown->json('message'));
    }

    public function test_duplicate_phone_numbers_authenticate_the_matching_account(): void
    {
        $factory = $this->makeFactory();
        $this->makeUser(['phone' => '01799999999', 'email' => 'x1@example.test', 'password' => bcrypt('One#12345')], $factory);
        $two = $this->makeUser(['phone' => '01799999999', 'email' => 'x2@example.test', 'password' => bcrypt('Two#12345')], $factory);

        $this->postJson('/api/v1/auth/login', ['identifier' => '01799999999', 'password' => 'Two#12345'])
            ->assertOk()->assertJsonPath('user.id', $two->id);
    }

    public function test_suspended_factory_cannot_sign_in(): void
    {
        $factory = $this->makeFactory(['suspand' => 1]);
        $user = $this->makeUser([], $factory);

        $this->postJson('/api/v1/auth/login', ['identifier' => $user->email, 'password' => 'Secret#123'])
            ->assertForbidden()->assertJsonPath('code', 'factory_suspended');
    }

    public function test_login_validates_input_with_the_standard_envelope(): void
    {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonStructure(['message', 'code', 'errors' => ['identifier', 'password'], 'request_id']);
    }

    public function test_login_is_rate_limited_per_identifier(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login', ['identifier' => $user->email, 'password' => 'bad'])->assertUnauthorized();
        }

        $this->postJson('/api/v1/auth/login', ['identifier' => $user->email, 'password' => 'bad'])
            ->assertStatus(429)->assertJsonPath('code', 'rate_limited')->assertHeader('Retry-After');
    }

    public function test_protected_routes_require_a_token(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->makeUser();
        $plain = $user->createToken('t', ['*'], now()->subMinute())->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$plain)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_logout_revokes_the_token_and_clears_the_push_token(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['remember_token' => 'dev'])->save();
        $headers = $this->bearer($user);

        $this->postJson('/api/v1/auth/logout', [], $headers)->assertNoContent();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertNull($user->fresh()->fcm_token);
    }

    public function test_refresh_rotates_the_token(): void
    {
        $user = $this->makeUser();
        $old = $this->bearer($user);

        $response = $this->postJson('/api/v1/auth/refresh', [], $old)->assertOk()->assertJsonStructure(['token', 'expires_at']);

        $this->assertSame(1, $user->tokens()->count());
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_only_the_five_newest_tokens_are_kept(): void
    {
        $user = $this->makeUser();

        for ($i = 0; $i < 7; $i++) {
            $this->postJson('/api/v1/auth/login', ['identifier' => $user->email, 'password' => 'Secret#123'])->assertOk();
            DB::table('notification_counts')->count(); // keep the loop honest about unrelated tables
        }

        $this->assertSame(5, $user->tokens()->count());
    }

    public function test_health_reports_dependencies(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok', 'checks' => ['database' => 'ok', 'cache' => 'ok', 'images' => 'ok']]);
    }

    public function test_health_reports_when_photos_cannot_be_saved_without_failing(): void
    {
        config(['respect.images.disk_path' => sys_get_temp_dir().'/respect-missing-'.uniqid()]);

        $this->getJson('/api/v1/health')->assertOk()->assertJson(['status' => 'ok', 'checks' => ['images' => 'fail']]);
    }

    public function test_every_response_carries_a_request_id(): void
    {
        $this->getJson('/api/v1/me')->assertHeader('X-Request-Id');
        $this->getJson('/api/v1/nope')->assertNotFound()->assertJsonPath('code', 'not_found');
    }
}
