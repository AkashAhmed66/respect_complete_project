<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;

/** Text written with formatting in the dashboard: `description` stays plain, `description_html` carries the formatting. */
class FormattedTextTest extends ContentTestCase
{
    use TicketFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        config(['respect.cache.content_ttl' => 0]);
    }

    public function test_notices_tips_and_trainings_carry_both_the_plain_and_the_formatted_text(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $html = '<h2>Safety</h2><p>Wear <strong>helmets</strong>.</p>';

        foreach (['notices', 'tips', 'trainings'] as $path) {
            $this->makeContent($path, ['factory_id' => $factory->id, 'departments' => 'HR,  Production', 'description' => "Safety\n\nWear helmets.", 'description_html' => $html]);
            $this->makeContent($path, ['factory_id' => $factory->id, 'departments' => 'HR,  Production', 'title' => 'Old', 'description' => 'Written before formatting existed']);

            $rows = collect($this->getJson("/api/v1/$path", $this->bearer($user))->assertOk()->json('data'))->keyBy('title');

            $this->assertSame("Safety\n\nWear helmets.", $rows['Title']['description']);
            $this->assertSame($html, $rows['Title']['description_html'], $path);
            $this->assertNull($rows['Old']['description_html'], $path);
            $this->assertSame('Written before formatting existed', $rows['Old']['description']);
        }
    }

    public function test_a_single_item_has_the_formatted_text_too(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $id = $this->makeContent('notices', ['factory_id' => $factory->id, 'departments' => 'HR,  Production', 'description_html' => '<p><em>Hi</em></p>']);

        $this->getJson("/api/v1/notices/$id", $this->bearer($user))->assertOk()->assertJsonPath('data.description_html', '<p><em>Hi</em></p>');
    }

    public function test_grievance_details_have_a_formatted_copy_when_the_dashboard_wrote_it(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $ticket = $this->ticketFor($user, ['details' => 'Plain', 'details_html' => '<p><strong>Plain</strong></p>']);
        $other = $this->ticketFor($user, ['details' => 'Worker wrote this']);

        $rows = collect($this->getJson('/api/v1/tickets', $this->bearer($user))->assertOk()->json('data'))->keyBy('id');

        $this->assertSame('<p><strong>Plain</strong></p>', $rows[$ticket->id]['details_html']);
        $this->assertSame('Plain', $rows[$ticket->id]['details']);
        $this->assertNull($rows[$other->id]['details_html']);
        $this->assertSame(1, DB::table('tickets')->where('id', $ticket->id)->count());
    }

    public function test_pictures_in_the_formatted_text_get_their_address(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $this->makeContent('notices', [
            'factory_id' => $factory->id, 'departments' => 'HR,  Production',
            'description_html' => '<p>Look</p><img data-file="1766999999_abcdefghij.jpg" alt="Exit door"><div data-youtube="dQw4w9WgXcQ"></div>',
        ]);

        $html = $this->getJson('/api/v1/notices', $this->bearer($user))->assertOk()->json('data.0.description_html');

        $this->assertStringContainsString('<img src="'.url('/images').'/1766999999_abcdefghij.jpg" data-file="1766999999_abcdefghij.jpg" alt="Exit door">', $html);
        $this->assertStringContainsString('<div data-youtube="dQw4w9WgXcQ"></div>', $html);
    }
}
