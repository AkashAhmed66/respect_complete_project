<?php

namespace Tests\Feature;

use App\Services\TutorialVideos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

class TutorialVideosTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();

        // Never touch the real public/videos folder.
        $this->directory = sys_get_temp_dir().DIRECTORY_SEPARATOR.'tutorial-test-'.uniqid();
        File::makeDirectory($this->directory);
        config(['tutorial.directory' => $this->directory]);
        foreach (['1. Sign in.mp4', '2. Employees.mp4', '10. Reports.mp4'] as $name) {
            File::put($this->directory.DIRECTORY_SEPARATOR.$name, 'video');
        }
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    private function files(): array
    {
        return app(TutorialVideos::class)->lessons()->pluck('file')->all();
    }

    public function test_lessons_are_ordered_by_the_number_in_their_file_names(): void
    {
        $this->assertSame(['1. Sign in.mp4', '2. Employees.mp4', '10. Reports.mp4'], $this->files());
    }

    public function test_a_super_admin_sees_the_manage_controls_and_others_do_not(): void
    {
        $this->actingAs($this->superAdmin)->get('/tutorial')->assertOk()->assertSee('Add video')->assertSee('data-rename data-file', false);
        $this->actingAs($this->factoryAdmin)->get('/tutorial')->assertOk()->assertDontSee('Add video')->assertDontSee('data-rename data-file', false);
        auth()->logout();
        $this->get('/tutorial')->assertOk()->assertDontSee('Add video')->assertDontSee('data-rename data-file', false);
    }

    public function test_only_the_super_admin_may_manage_videos(): void
    {
        $this->actingAs($this->factoryAdmin);
        $this->patch('/tutorial/videos', ['file' => '1. Sign in.mp4', 'title' => 'X'])->assertForbidden();
        $this->delete('/tutorial/videos', ['file' => '1. Sign in.mp4'])->assertForbidden();
        $this->post('/tutorial/videos', ['title' => 'X', 'video' => UploadedFile::fake()->create('x.mp4', 10, 'video/mp4')])->assertForbidden();
        $this->assertCount(3, $this->files());

        auth()->logout();
        $this->delete('/tutorial/videos', ['file' => '1. Sign in.mp4'])->assertRedirect(route('login'));
    }

    public function test_adding_a_video_names_the_file_from_position_and_title(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/tutorial/videos', ['position' => 3, 'title' => 'Grievances / Tickets?', 'video' => UploadedFile::fake()->create('clip.mp4', 50, 'video/mp4')])
            ->assertRedirect(route('tutorial'))
            ->assertSessionHas('success');

        // Characters that cannot be in a file name are removed; the new lesson slots in by its number.
        $this->assertSame(['1. Sign in.mp4', '2. Employees.mp4', '3. Grievances Tickets.mp4', '10. Reports.mp4'], $this->files());
    }

    public function test_uploads_must_be_mp4_and_may_not_overwrite_an_existing_lesson(): void
    {
        $this->actingAs($this->superAdmin);

        $this->post('/tutorial/videos', ['position' => 5, 'title' => 'Notes', 'video' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertSessionHasErrors('video');
        $this->post('/tutorial/videos', ['position' => 1, 'title' => 'Sign in', 'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4')])
            ->assertSessionHasErrors('title');
        $this->post('/tutorial/videos', ['position' => 4, 'title' => '???', 'video' => UploadedFile::fake()->create('a.mp4', 10, 'video/mp4')])
            ->assertSessionHasErrors('title');

        $this->assertCount(3, $this->files());
    }

    public function test_renaming_changes_the_order(): void
    {
        $this->actingAs($this->superAdmin)
            ->patch('/tutorial/videos', ['file' => '10. Reports.mp4', 'position' => 0, 'title' => 'Welcome'])
            ->assertRedirect(route('tutorial'))
            ->assertSessionHas('success');

        $this->assertSame(['0. Welcome.mp4', '1. Sign in.mp4', '2. Employees.mp4'], $this->files());
        $this->assertSame('video', File::get($this->directory.DIRECTORY_SEPARATOR.'0. Welcome.mp4'));
    }

    public function test_renaming_cannot_overwrite_another_lesson_or_reach_outside_the_folder(): void
    {
        $this->actingAs($this->superAdmin);

        $this->patch('/tutorial/videos', ['file' => '2. Employees.mp4', 'position' => 1, 'title' => 'Sign in'])->assertSessionHasErrors('title');
        $this->patch('/tutorial/videos', ['file' => '../../../.env', 'title' => 'x'])->assertNotFound();
        $this->delete('/tutorial/videos', ['file' => '..\\..\\composer.json'])->assertNotFound();
        $this->delete('/tutorial/videos', ['file' => 'nothing.mp4'])->assertNotFound();

        $this->assertSame(['1. Sign in.mp4', '2. Employees.mp4', '10. Reports.mp4'], $this->files());
    }

    public function test_deleting_removes_the_file(): void
    {
        $this->actingAs($this->superAdmin)
            ->delete('/tutorial/videos', ['file' => '2. Employees.mp4'])
            ->assertRedirect(route('tutorial'));

        $this->assertSame(['1. Sign in.mp4', '10. Reports.mp4'], $this->files());
        $this->assertFileDoesNotExist($this->directory.DIRECTORY_SEPARATOR.'2. Employees.mp4');
    }

    public function test_the_permission_is_dynamic_any_role_can_be_granted_it(): void
    {
        $this->actingAs($this->superAdmin)->get('/roles/create')->assertOk()->assertSee('tutorials.manage');

        $this->actingAs($this->superAdmin)->post('/roles', [
            'name' => 'Trainer',
            'permissions' => ['dashboard.access', 'analytics.view', 'tutorials.manage'],
        ])->assertRedirect('/roles');
        $role = \App\Models\Role::query()->where('roleName', 'Trainer')->firstOrFail();
        $trainer = $this->makeUser($role->roleId, ['factory_id' => $this->factory->id, 'email' => 'trainer@test.test']);

        $this->actingAs($trainer)->get('/tutorial')->assertOk()->assertSee('Add video')->assertSee('data-rename data-file', false);
        $this->actingAs($trainer)->patch('/tutorial/videos', ['file' => '10. Reports.mp4', 'position' => 3, 'title' => 'Reports'])->assertRedirect(route('tutorial'));
        $this->actingAs($trainer)->delete('/tutorial/videos', ['file' => '3. Reports.mp4'])->assertRedirect(route('tutorial'));
        $this->assertSame(['1. Sign in.mp4', '2. Employees.mp4'], $this->files());

        // Without the permission the same role is refused, so access follows the role and nothing else.
        $this->actingAs($this->superAdmin)->put('/roles/'.$role->roleId, [
            'name' => 'Trainer', 'permissions' => ['dashboard.access', 'analytics.view'],
        ])->assertRedirect('/roles');
        $this->actingAs($trainer->fresh())->delete('/tutorial/videos', ['file' => '1. Sign in.mp4'])->assertForbidden();
    }
}
