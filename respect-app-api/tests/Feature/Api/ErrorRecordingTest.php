<?php

namespace Tests\Feature\Api;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** API errors are kept, grouped, in the dashboard's `error_events` table for its System health page. */
class ErrorRecordingTest extends TestCase
{
    use DatabaseTransactions;

    public function test_an_unhandled_error_is_recorded_once_per_kind_with_its_request(): void
    {
        Route::middleware('api')->get('/api/v1/_test-boom/{n}', fn (int $n) => throw new RuntimeException("Ticket {$n} could not be loaded"));

        $this->getJson('/api/v1/_test-boom/41', ['X-Request-Id' => 'req-abc-123'])->assertStatus(500);
        $this->getJson('/api/v1/_test-boom/42')->assertStatus(500);

        $rows = DB::table('error_events')->where('app', 'api')->where('type', RuntimeException::class)->get();
        $this->assertCount(1, $rows, 'The same error with another number is the same group');
        $row = $rows->first();
        $this->assertSame(2, (int) $row->occurrences);
        $this->assertSame('Ticket 42 could not be loaded', $row->message);
        $this->assertSame('GET', $row->method);
        $this->assertStringContainsString('/api/v1/_test-boom/42', $row->url);
        $this->assertStringNotContainsString(base_path(), (string) $row->trace);
    }

    public function test_client_mistakes_are_not_recorded(): void
    {
        $this->getJson('/api/v1/no-such-endpoint')->assertNotFound();
        $this->postJson('/api/v1/auth/login', [])->assertUnprocessable();

        $this->assertSame(0, DB::table('error_events')->where('app', 'api')->count());
    }
}
