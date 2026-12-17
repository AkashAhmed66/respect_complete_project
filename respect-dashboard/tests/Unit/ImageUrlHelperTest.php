<?php

namespace Tests\Unit;

use App\Helpers\Helpers;
use Tests\TestCase;

class ImageUrlHelperTest extends TestCase
{
    public function test_local_files_stay_local(): void
    {
        config(['services.api_images_url' => 'https://api.example.com/images']);
        $this->assertStringContainsString('/images/user.jpg', Helpers::imageUrl('user.jpg'));
        $this->assertStringNotContainsString('api.example.com', Helpers::imageUrl('user.jpg'));
    }

    public function test_files_missing_locally_load_from_the_api(): void
    {
        config(['services.api_images_url' => 'https://api.example.com/images/']);
        $this->assertSame('https://api.example.com/images/ticket-abc.jpg', Helpers::imageUrl('ticket-abc.jpg'));
    }

    public function test_without_api_address_it_falls_back_to_local_and_absolute_urls_pass_through(): void
    {
        config(['services.api_images_url' => null]);
        $this->assertStringContainsString('/images/ticket-abc.jpg', Helpers::imageUrl('ticket-abc.jpg'));
        $this->assertSame('https://cdn.test/a.png', Helpers::imageUrl('https://cdn.test/a.png'));
        $this->assertStringContainsString('/images/user.jpg', Helpers::imageUrl('', 'user.jpg'));
    }
}
