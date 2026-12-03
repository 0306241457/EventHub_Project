<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsEvents;
use Tests\TestCase;

class SurveyTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    public function test_survey_timing_eligibility_answer_validation_and_uniqueness(): void
    {
        $owner = $this->account('organizer');
        $event = $this->event($owner);
        $eligible = $this->account();
        $unscanned = $this->account();
        $this->checkIn($event, $owner, $this->ticket($event, $eligible));
        $this->ticket($event, $unscanned);

        $path = '/api/v1/events/'.$event->id.'/survey';
        $input = [
            'title' => 'Phản hồi workshop',
            'questions' => [
                ['prompt' => 'Bạn đánh giá thế nào?', 'type' => 'rating', 'required' => true],
                ['prompt' => 'Bạn có góp ý gì?', 'type' => 'text', 'required' => false],
            ],
        ];

        $draft = $this->actingAs($owner)->postJson($path, $input)->assertCreated()->assertJsonPath('data.is_published', false);
        $ratingQuestion = $draft->json('data.questions.0.id');
        $textQuestion = $draft->json('data.questions.1.id');
        $this->postJson($path, $input)->assertConflict()->assertJsonPath('code', 'SURVEY_EXISTS');
        $this->patchJson($path, ['is_published' => true])->assertConflict()->assertJsonPath('code', 'SURVEY_NOT_PUBLISHABLE');
        $this->actingAs($eligible)->getJson($path)->assertNotFound();

        $this->travelTo($event->ends_at->copy()->addMinute());
        $this->actingAs($owner)->patchJson($path, ['is_published' => true])->assertOk()->assertJsonPath('data.is_open', true);
        $this->actingAs($unscanned)->getJson($path)->assertForbidden();
        $this->postJson($path.'/responses', ['answers' => []])->assertForbidden();

        $this->actingAs($eligible)->getJson($path)->assertOk()->assertJsonPath('data.has_responded', false);
        $this->postJson($path.'/responses', ['answers' => []])->assertUnprocessable();
        $this->postJson($path.'/responses', ['answers' => [['question_id' => $ratingQuestion, 'value' => 6]]])->assertUnprocessable();
        $this->postJson($path.'/responses', ['answers' => [['question_id' => 99999, 'value' => 4]]])->assertUnprocessable();

        $answers = ['answers' => [
            ['question_id' => $ratingQuestion, 'value' => 4],
            ['question_id' => $textQuestion, 'value' => 'Buổi học rõ ràng.'],
        ]];
        $this->postJson($path.'/responses', $answers)->assertCreated();
        $this->postJson($path.'/responses', $answers)->assertConflict()->assertJsonPath('code', 'SURVEY_ALREADY_SUBMITTED');
        $this->getJson($path)->assertJsonPath('data.has_responded', true);
        $this->getJson($path.'/results')->assertForbidden();

        $this->actingAs($owner)->getJson($path.'/results')->assertOk()
            ->assertJsonPath('data.response_count', 1)
            ->assertJsonPath('data.questions.0.distribution.4', 1)
            ->assertJsonPath('data.questions.1.texts.0', 'Buổi học rõ ràng.');
        $this->patchJson($path, $input)->assertOk()->assertJsonPath('data.questions.0.id', $ratingQuestion);
        $input['questions'][0]['prompt'] = 'Câu hỏi thay đổi';
        $this->patchJson($path, $input)->assertConflict()->assertJsonPath('code', 'SURVEY_QUESTIONS_LOCKED');
        $this->assertDatabaseCount('survey_responses', 1);
        $this->assertDatabaseCount('survey_answers', 2);
    }

    public function test_survey_deadline_blocks_new_responses(): void
    {
        $owner = $this->account('organizer');
        $participant = $this->account();
        $event = $this->event($owner);
        $this->checkIn($event, $owner, $this->ticket($event, $participant));
        $this->travelTo($event->ends_at->copy()->addMinute());
        $closes = now()->addHour();

        $path = '/api/v1/events/'.$event->id.'/survey';
        $this->actingAs($owner)->postJson($path, [
            'title' => 'Khảo sát có hạn',
            'is_published' => true,
            'closes_at' => $closes->toIso8601ZuluString(),
            'questions' => [['prompt' => 'Góp ý', 'type' => 'text', 'required' => false]],
        ])->assertCreated();
        $this->travelTo($closes->addSecond());
        $this->actingAs($participant)->getJson($path)->assertOk()->assertJsonPath('data.is_open', false);
        $this->postJson($path.'/responses', ['answers' => []])->assertConflict()->assertJsonPath('code', 'SURVEY_CLOSED');
    }
}
