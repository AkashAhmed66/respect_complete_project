<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DashboardFixtures;
use Tests\TestCase;

/** The publishing panel of the five content pages: form, department chips and phone preview. */
class ContentEditorPanelTest extends TestCase
{
    use DashboardFixtures, RefreshDatabase;

    /** page => [form id, preview module, default picture or null, field ids the page script reads] */
    private const PAGES = [
        '/notice-management' => ['addNewNoticeForm', 'notice', 'notice.jpg', ['notice-title', 'notice-description', 'notice-author', 'notice-image']],
        '/tips-management' => ['addNewTipsForm', 'tip', 'tips.jpg', ['add-title', 'add-description', 'add-author', 'add-link', 'add-cat', 'add-image']],
        '/training-management' => ['addNewTrainingForm', 'training', 'training.jpg', ['training-title', 'training-description', 'training-author', 'training-link', 'training-image']],
        '/survey-management' => ['addNewSurveyForm', 'quiz', 'survey.jpg', ['add-title', 'add-endDate', 'add-author', 'add-image']],
        '/happiness-management' => ['addNewHappinessForm', 'survey', 'happiness.jpg', ['add-title', 'add-endDate', 'add-date']],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpFixtures();
        foreach (['Production', 'Finishing & Packing'] as $name) {
            DB::table('departments')->insert(['name' => $name, 'factoryId' => $this->factory->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function test_each_content_page_has_the_editor_with_a_phone_preview(): void
    {
        $this->actingAs($this->factoryAdmin);

        foreach (self::PAGES as $page => [$formId, $module, $picture, $fields]) {
            $response = $this->get($page)->assertOk();
            $response->assertSee('id="'.$formId.'"', false)
                ->assertSee('data-ce-module="'.$module.'"', false)
                ->assertSee('class="ce-phone"', false)
                ->assertSee('data-ce-default-image="'.asset('images/'.$picture).'"', false)
                // The fields the page scripts read and the validator checks
                ->assertSee('id="data_id"', false)
                ->assertSee('name="departments" id="departments"', false)
                // One chip per department of this factory, under the name the scripts read
                ->assertSee('name="option" id="department-0"', false)
                ->assertSee('value="Finishing &amp; Packing"', false);
            foreach ($fields as $id) {
                $response->assertSee('id="'.$id.'"', false);
            }
            // The old inline department script is gone (the editor handles it).
            $response->assertDontSee('function toggleAllCheckboxes', false);
        }
    }

    public function test_tip_categories_are_radio_cards_named_category(): void
    {
        DB::table('tipscategories')->insert(['category' => 'Work Place Safety', 'logoUrl' => 'about.jpg']);
        $id = DB::table('tipscategories')->where('category', 'Work Place Safety')->value('id');

        $this->actingAs($this->factoryAdmin)->get('/tips-management')
            ->assertOk()
            ->assertSee('type="radio" class="btn-check" name="category" id="add-cat-'.$id.'" value="'.$id.'" data-label="Work Place Safety"', false)
            ->assertSee('ri-shield-check-line', false);
    }

    public function test_quizzes_and_surveys_use_a_date_field_with_quick_picks(): void
    {
        $this->actingAs($this->factoryAdmin);

        foreach (['/survey-management', '/happiness-management'] as $page) {
            $this->get($page)->assertOk()
                ->assertSee('type="date" class="form-control" id="add-endDate" name="endDate"', false)
                ->assertSee('data-ce-days="7"', false);
        }
    }

    public function test_a_factory_without_departments_gets_a_hint_instead_of_chips(): void
    {
        DB::table('departments')->delete();

        $this->actingAs($this->factoryAdmin)->get('/notice-management')
            ->assertOk()
            ->assertSee('This factory has no departments yet')
            ->assertDontSee('id="selectAll"', false);
    }

    public function test_viewers_without_the_manage_permission_get_no_editor(): void
    {
        $this->actingAs($this->inFactory($this->brand, $this->factory));

        foreach (array_keys(self::PAGES) as $page) {
            $this->get($page)->assertOk()->assertDontSee('content-editor', false);
        }
    }

    public function test_no_panel_blocks_closing_by_clicking_outside_of_it(): void
    {
        $quiz = DB::table('surveys')->insertGetId(['title' => 'Quiz', 'author' => 'HR', 'date' => now(), 'imageUrl' => 'survey.jpg', 'factory_id' => $this->factory->id]);
        $survey = DB::table('happiness')->insertGetId(['title' => 'Mood', 'date' => now(), 'factory_id' => $this->factory->id]);
        $pages = array_merge(array_keys(self::PAGES), ["/question-management/{$quiz}", "/happy-question-management/{$survey}", '/tutorial']);

        $this->actingAs($this->superAdmin);
        foreach ($pages as $page) {
            // A static backdrop is what stops a click outside from closing a modal or side panel.
            $this->get($page)->assertOk()->assertDontSee('data-bs-backdrop="static"', false);
        }
    }
}
