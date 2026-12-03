<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\SurveyRequest;
use App\Http\Requests\SurveyResponseRequest;
use App\Http\Resources\SurveyResource;
use App\Models\Event;
use App\Models\Survey;
use App\Services\SurveyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SurveyController
{
    public function __construct(private readonly SurveyService $surveys) {}

    public function store(SurveyRequest $request, Event $event)
    {
        $survey = $this->surveys->save($event, $request->validated(), create: true);

        return (new SurveyResource($survey, $event->refresh()))->response()->setStatusCode(201);
    }

    public function update(SurveyRequest $request, Event $event): SurveyResource
    {
        $survey = $this->surveys->save($event, $request->validated(), create: false);

        return new SurveyResource($survey, $event->refresh());
    }

    public function show(Request $request, Event $event): SurveyResource
    {
        if (Gate::allows('manage', $event)) {
            return new SurveyResource($event->survey()->with('questions')->firstOrFail(), $event);
        }

        $registration = $this->surveys->participantRegistration($event, $request->user());
        abort_unless(Survey::eventHasEnded($event), 404);
        $survey = $event->survey()->where('is_published', true)->with('questions')->firstOrFail();

        return new SurveyResource($survey, $event, $survey->responses()->where('registration_id', $registration->id)->exists());
    }

    public function submit(SurveyResponseRequest $request, Event $event)
    {
        $response = $this->surveys->submit($event, $request->user(), $request->validated('answers'));

        return response()->json(['data' => [
            'id' => $response->id,
            'submitted_at' => $response->submitted_at->toIso8601ZuluString(),
        ]], 201);
    }

    public function results(Event $event)
    {
        Gate::authorize('manage', $event);

        return response()->json(['data' => $this->surveys->results($event)]);
    }
}
