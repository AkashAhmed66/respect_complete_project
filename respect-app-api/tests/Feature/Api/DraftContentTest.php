<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;

/** Quizzes and satisfaction surveys saved as drafts in the dashboard are invisible to workers. */
class DraftContentTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['respect.cache.content_ttl' => 0]);
    }

    public function test_a_draft_quiz_is_not_listed_opened_or_answerable(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $live = $this->makeSurvey(['title' => 'Live quiz'], [['text' => 'Q?', 'options' => ['a', 'b'], 'answer' => 1]]);
        $draft = $this->makeSurvey(['title' => 'Draft quiz', 'draft' => 1], [['text' => 'Q?', 'options' => ['a', 'b'], 'answer' => 1]]);
        $question = DB::table('questions')->where('surveyId', $draft)->value('id');

        $titles = collect($this->getJson('/api/v1/surveys', $this->bearer($user))->assertOk()->json('data'))->pluck('title')->all();
        $this->assertSame(['Live quiz'], $titles);

        $this->getJson("/api/v1/surveys/$live", $this->bearer($user))->assertOk();
        $this->getJson("/api/v1/surveys/$draft", $this->bearer($user))->assertNotFound();
        $this->postJson("/api/v1/surveys/$draft/attempts", ['answers' => [['question_id' => $question, 'option' => 1]]], $this->bearer($user))->assertNotFound();
        $this->assertSame(0, DB::table('survey_responses')->where('survey_id', $draft)->count());
    }

    public function test_a_draft_satisfaction_survey_is_not_listed_opened_or_answerable(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $live = $this->makeHappiness(['title' => 'Live survey'], [['text' => 'Q?']]);
        $draft = $this->makeHappiness(['title' => 'Draft survey', 'draft' => 1], [['text' => 'Q?']]);
        $question = DB::table('happy_questions')->where('happy_id', $draft)->value('id');

        $titles = collect($this->getJson('/api/v1/happiness-surveys', $this->bearer($user))->assertOk()->json('data'))->pluck('title')->all();
        $this->assertSame(['Live survey'], $titles);

        $this->getJson("/api/v1/happiness-surveys/$live", $this->bearer($user))->assertOk();
        $this->getJson("/api/v1/happiness-surveys/$draft", $this->bearer($user))->assertNotFound();
        $this->postJson("/api/v1/happiness-surveys/$draft/responses", ['answers' => [['question_id' => $question, 'option' => 1]]], $this->bearer($user))->assertNotFound();
        $this->assertSame(0, DB::table('happiness_responses')->where('survey_id', $draft)->count());
    }

    public function test_publishing_a_draft_makes_it_appear(): void
    {
        $factory = $this->makeFactory();
        $user = $this->makeUser([], $factory);
        $draft = $this->makeSurvey(['title' => 'Soon', 'draft' => 1], [['text' => 'Q?', 'options' => ['a', 'b']]]);

        $this->assertSame([], $this->getJson('/api/v1/surveys', $this->bearer($user))->json('data'));

        DB::table('surveys')->where('id', $draft)->update(['draft' => 0]);

        $this->assertSame(['Soon'], collect($this->getJson('/api/v1/surveys', $this->bearer($user))->json('data'))->pluck('title')->all());
    }

    public function test_legacy_lists_skip_drafts_too(): void
    {
        $factory = $this->makeFactory();
        $this->makeSurvey(['title' => 'Live quiz', 'factory_id' => $factory->id]);
        $this->makeSurvey(['title' => 'Draft quiz', 'factory_id' => $factory->id, 'draft' => 1]);
        $this->makeHappiness(['title' => 'Live survey', 'factory_id' => $factory->id]);
        $this->makeHappiness(['title' => 'Draft survey', 'factory_id' => $factory->id, 'draft' => 1]);

        $this->getJson("/api/survey/{$factory->id}")->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Live quiz');
        $this->getJson("/api/happiness/{$factory->id}")->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Live survey');
    }
}
