<?php

namespace Tests\Unit;

use App\Models\Ticket;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TicketEvidenceFromApiTest extends TestCase
{
    public function test_photo_on_the_api_server_is_linked_and_fetched_for_exports(): void
    {
        config(['services.api_images_url' => 'https://api.example.com/images']);
        Http::fake(['api.example.com/*' => Http::response('PNGDATA', 200)]);

        $ticket = (new Ticket)->forceFill(['imageUrl' => 'ticket-remote-1.jpg']);

        $this->assertSame('https://api.example.com/images/ticket-remote-1.jpg', $ticket->evidenceUrl());
        $path = $ticket->evidencePath();
        $this->assertNotNull($path);
        $this->assertSame('PNGDATA', file_get_contents($path));
    }

    public function test_unreachable_api_photo_is_reported_as_missing(): void
    {
        config(['services.api_images_url' => 'https://api.example.com/images']);
        Http::fake(['api.example.com/*' => Http::response('', 404)]);

        $this->assertNull(((new Ticket)->forceFill(['imageUrl' => 'ticket-gone.jpg']))->evidencePath());
    }

    public function test_without_an_api_address_nothing_is_fetched(): void
    {
        config(['services.api_images_url' => null]);
        Http::fake();

        $this->assertNull(((new Ticket)->forceFill(['imageUrl' => 'ticket-x.jpg']))->evidencePath());
        Http::assertNothingSent();
    }
}
