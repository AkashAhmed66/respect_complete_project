<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** Notices, tips, trainings and grievances written with the rich text editor. */
class RichTextContentTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
    }

    private function body(string $html, array $extra = []): array
    {
        return $extra + ['id' => -1, 'title' => 'Fire drill', 'description' => $html, 'author' => 'HR', 'departments' => 'Production'];
    }

    public function test_a_notice_keeps_its_formatting_and_a_plain_copy(): void
    {
        $html = '<h2>Safety</h2><p>Wear <strong>helmets</strong>.</p><ul><li>One</li><li>Two</li></ul>';

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body($html))->assertOk()->assertExactJson(['Created']);

        $row = DB::table('notices')->first();
        $this->assertSame($html, $row->description_html);
        $this->assertSame("Safety\n\nWear helmets.\n\n• One\n• Two", $row->description);

        $this->actingAs($this->factoryAdmin)->getJson("/notice-list/{$row->id}/edit")
            ->assertOk()->assertJsonPath('description_html', $html);
    }

    public function test_nothing_dangerous_is_stored(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body('<p onclick="x()">Hello <script>alert(1)</script><a href="javascript:alert(1)">there</a></p><img src=x onerror=alert(1)>'))->assertOk();

        $row = DB::table('notices')->first();
        $this->assertSame('<p>Hello there</p>', $row->description_html);
        $this->assertSame('Hello there', $row->description);
    }

    public function test_the_editors_empty_state_is_refused_and_the_readable_length_is_what_counts(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body('<p><br></p>'))->assertJsonValidationErrors('description');
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body('<p>'.str_repeat('a', 4001).'</p>'))->assertJsonValidationErrors('description');
        $this->assertSame(0, DB::table('notices')->count());

        // Tags do not count against the 4,000 readable characters.
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body('<p>'.str_repeat('<strong>a</strong>', 1500).'</p>'))->assertOk();
    }

    public function test_text_sent_without_formatting_still_works_and_becomes_paragraphs(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body('Plain words'))->assertOk();

        $row = DB::table('notices')->first();
        $this->assertSame('Plain words', $row->description);
        $this->assertSame('<p>Plain words</p>', $row->description_html);
    }

    public function test_tips_and_trainings_are_formatted_too(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/tips-list', $this->body('<p><em>Tip</em></p>', ['categoryId' => 1, 'link' => '']))->assertOk();
        $this->actingAs($this->factoryAdmin)->postJson('/training-list', $this->body('<p><u>Train</u></p>', ['link' => '']))->assertOk();

        $this->assertSame('<p><em>Tip</em></p>', DB::table('tips')->value('description_html'));
        $this->assertSame('<p><u>Train</u></p>', DB::table('trainings')->value('description_html'));
        $this->assertSame('Tip', DB::table('tips')->value('description'));
    }

    public function test_grievance_details_are_formatted_and_shown_that_way_in_the_conversation(): void
    {
        $this->actingAs($this->factoryAdmin)->postJson('/ticket-list', [
            'id' => -1, 'title' => 'Blocked exit', 'topic' => 'Safety',
            'details' => '<p>The exit is <strong>blocked</strong><script>x()</script></p>',
        ])->assertOk();

        $ticket = DB::table('tickets')->first();
        $this->assertSame('The exit is blocked', $ticket->details);
        $this->assertSame('<p>The exit is <strong>blocked</strong></p>', $ticket->details_html);

        $this->actingAs($this->factoryAdmin)->get('/app/chat/'.Crypt::encryptString((string) $ticket->id))
            ->assertOk()
            ->assertSee('<strong>blocked</strong>', false)
            ->assertDontSee('x()', false);

        // A grievance a worker wrote in the app has no formatted copy: shown as plain text, escaped.
        $plain = DB::table('tickets')->insertGetId([
            'topic' => 'Safety', 'title' => 'Plain', 'details' => 'Worker <b>wrote</b> this', 'factory_id' => $this->factory->id,
            'status' => 'open', 'user_id' => $this->employee->id, 'anonymus' => 0, 'ticket_number' => 'T'.random_int(10000, 99999),
        ]);
        $this->actingAs($this->factoryAdmin)->get('/app/chat/'.Crypt::encryptString((string) $plain))
            ->assertOk()->assertSee('Worker &lt;b&gt;wrote&lt;/b&gt; this', false);
    }

    public function test_pictures_for_the_text_are_uploaded_and_named_by_the_server(): void
    {
        $file = \Illuminate\Http\UploadedFile::fake()->image('photo.png', 600, 400);

        $response = $this->actingAs($this->factoryAdmin)->postJson('/rich-text/images', ['image' => $file])->assertOk();

        $name = $response->json('file');
        $this->assertMatchesRegularExpression('/^\d+_[a-z0-9]{10}\.png$/', $name);
        $this->assertFileExists(public_path('images/'.$name));
        $this->assertStringEndsWith('/images/'.$name, $response->json('url'));
        @unlink(public_path('images/'.$name));
    }

    public function test_only_pictures_are_accepted_and_only_by_people_who_write_texts(): void
    {
        $this->actingAs($this->factoryAdmin)
            ->post('/rich-text/images', ['image' => \Illuminate\Http\UploadedFile::fake()->create('shell.php', 1, 'application/x-php')], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->actingAs($this->factoryAdmin)->postJson('/rich-text/images', [])->assertJsonValidationErrors('image');

        $this->actingAs($this->employee)
            ->post('/rich-text/images', ['image' => \Illuminate\Http\UploadedFile::fake()->image('p.png')], ['Accept' => 'application/json'])
            ->assertForbidden();
    }

    public function test_a_notice_keeps_its_picture_divider_and_table(): void
    {
        $html = '<p>Look</p><img data-file="1766999999_abcdefghij.jpg" alt="Exit"><hr><table><tr><td>A</td><td>B</td></tr></table>';

        $this->actingAs($this->factoryAdmin)->postJson('/notice-list', $this->body($html))->assertOk();

        $row = DB::table('notices')->first();
        $this->assertSame($html, $row->description_html);
        $this->assertSame("Look\n\n[Picture: Exit]\n\n— — —\n\nA | B", $row->description);
    }
}
