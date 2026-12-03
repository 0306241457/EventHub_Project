<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SurveyService
{
    public function save(Event $event, array $input, bool $create): Survey
    {
        return DB::transaction(function () use ($event, $input, $create) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            $survey = $locked->survey()->lockForUpdate()->first();
            if ($create && $survey) {
                throw new BusinessException('SURVEY_EXISTS', 'Sự kiện đã có khảo sát.');
            }
            abort_if(! $create && ! $survey, 404);
            if ($locked->status === 'cancelled') {
                throw new BusinessException('EVENT_CANCELLED', 'Sự kiện đã bị hủy.');
            }

            if (! $survey) {
                $survey = new Survey;
                $survey->event_id = $locked->id;
                $survey->is_published = false;
            }
            if (isset($input['closes_at'])) {
                $input['closes_at'] = Carbon::parse($input['closes_at'])->utc();
            }

            $questions = $input['questions'] ?? null;
            $survey->fill($input);
            if ($survey->closes_at && $survey->closes_at->lte($locked->ends_at)) {
                throw ValidationException::withMessages(['closes_at' => 'Hạn khảo sát phải sau giờ kết thúc sự kiện.']);
            }
            if ($survey->is_published && ! Survey::eventHasEnded($locked)) {
                throw new BusinessException('SURVEY_NOT_PUBLISHABLE', 'Chỉ có thể công bố khảo sát sau khi sự kiện kết thúc.');
            }

            $survey->save();
            if ($questions !== null) {
                $this->updateQuestions($survey, $questions);
            }

            return $survey->load('questions');
        }, 3);
    }

    public function participantRegistration(Event $event, User $participant): Registration
    {
        abort_unless($participant->role === 'participant', 403);
        $registration = $event->registrations()->where('user_id', $participant->id)->where('status', 'checked_in')->first();
        abort_unless($registration, 403);

        return $registration;
    }

    public function submit(Event $event, User $participant, array $input): SurveyResponse
    {
        return DB::transaction(function () use ($event, $participant, $input) {
            $locked = Event::lockForUpdate()->findOrFail($event->id);
            $registration = $this->participantRegistration($locked, $participant);
            $survey = $locked->survey()->lockForUpdate()->firstOrFail();
            if ($survey->responses()->where('registration_id', $registration->id)->exists()) {
                throw new BusinessException('SURVEY_ALREADY_SUBMITTED', 'Bạn đã gửi phản hồi cho khảo sát này.');
            }
            if (! $survey->isOpen($locked)) {
                throw new BusinessException('SURVEY_CLOSED', 'Khảo sát hiện chưa mở hoặc đã đóng.');
            }

            $answers = $this->validateAnswers($survey, $input);
            $response = $survey->responses()->create([
                'registration_id' => $registration->id,
                'submitted_at' => now(),
            ]);
            $response->answers()->createMany($answers);

            return $response;
        }, 3);
    }

    private function updateQuestions(Survey $survey, array $input): void
    {
        $questions = collect($input)->values()->map(fn (array $question, int $index) => [
            'prompt' => $question['prompt'],
            'type' => $question['type'],
            'position' => $index + 1,
            'required' => (bool) $question['required'],
        ])->all();

        $existing = $survey->questions()->get()->map->only(['prompt', 'type', 'position', 'required'])->all();
        if ($existing === $questions) {
            return;
        }
        if ($survey->responses()->exists()) {
            throw new BusinessException('SURVEY_QUESTIONS_LOCKED', 'Câu hỏi không thể thay đổi sau khi có phản hồi.');
        }

        $survey->questions()->delete();
        $survey->questions()->createMany($questions);
    }

    private function validateAnswers(Survey $survey, array $input): array
    {
        $byQuestion = collect($input)->keyBy('question_id');
        $questions = $survey->questions()->get()->keyBy('id');
        if ($byQuestion->keys()->diff($questions->keys())->isNotEmpty()) {
            throw ValidationException::withMessages(['answers' => 'Một câu hỏi không thuộc khảo sát này.']);
        }

        $answers = [];
        $errors = [];
        foreach ($questions as $id => $question) {
            $value = $byQuestion->get($id)['value'] ?? null;
            if ($value === null || $value === '') {
                if ($question->required) {
                    $errors['answers.'.$id] = 'Vui lòng trả lời câu '.$question->position.'.';
                }

                continue;
            }

            $rating = $question->type === 'rating';
            if ($rating && (! is_int($value) || $value < 1 || $value > 5)) {
                $errors['answers.'.$id] = 'Điểm đánh giá phải là số nguyên từ 1 đến 5.';

                continue;
            }
            if (! $rating && (! is_string($value) || mb_strlen($value) > 3000)) {
                $errors['answers.'.$id] = 'Phản hồi phải là văn bản tối đa 3000 ký tự.';

                continue;
            }

            $answers[] = [
                'question_id' => $id,
                'rating_value' => $rating ? $value : null,
                'text_value' => $rating ? null : $value,
            ];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $answers;
    }

    public function results(Event $event): array
    {
        return DB::transaction(function () use ($event) {
            $survey = $event->survey()->with('questions')->withCount('responses')->firstOrFail();
            $questions = $survey->questions->map(function ($question) {
                $base = $question->only(['id', 'prompt', 'type']);
                if ($question->type === 'text') {
                    $texts = $question->answers()->whereNotNull('text_value')->orderBy('id')->pluck('text_value');

                    return $base + ['answer_count' => $texts->count(), 'texts' => $texts];
                }

                $counts = $question->answers()->selectRaw('rating_value, COUNT(*) AS total')
                    ->groupBy('rating_value')->pluck('total', 'rating_value')->all();
                $distribution = array_replace(array_fill_keys(range(1, 5), 0), $counts);
                $total = array_sum($distribution);
                $weighted = array_sum(array_map(fn ($rating, $count) => $rating * $count, array_keys($distribution), $distribution));

                return $base + [
                    'answer_count' => $total,
                    'average' => $total ? round($weighted / $total, 2) : null,
                    'distribution' => $distribution,
                ];
            });

            return ['survey_id' => $survey->id, 'response_count' => $survey->responses_count, 'questions' => $questions];
        });
    }
}
