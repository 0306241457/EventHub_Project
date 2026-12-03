<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\EventRequest;
use App\Http\Requests\PageRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\EventService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class EventController
{
    public function __construct(private readonly EventService $events) {}

    public function index(PageRequest $request)
    {
        return EventResource::collection(Event::publiclyVisible()
            ->withCount('activeRegistrations')
            ->search($request->validated('q'))
            ->orderByRaw('CASE WHEN starts_at >= ? THEN 0 ELSE 1 END', [now()])
            ->orderBy('starts_at')->orderBy('id')->paginate($request->pageSize()));
    }

    public function show(Request $request, Event $event): EventResource
    {
        abort_unless(Gate::allows('view', $event), 404);

        return new EventResource($event);
    }

    public function organizerIndex(PageRequest $request)
    {
        Gate::authorize('create', Event::class);
        $user = $request->user();

        return EventResource::collection(Event::search($request->validated('q'))
            ->withCount('activeRegistrations')
            ->when($user->role === 'organizer', fn ($query) => $query->where('organizer_id', $user->id))
            ->latest('id')->paginate($request->pageSize()));
    }

    public function store(EventRequest $request)
    {
        return (new EventResource($this->events->create($request->user(), $request->validated())))
            ->response()->setStatusCode(201);
    }

    public function update(EventRequest $request, Event $event): EventResource
    {
        return new EventResource($this->events->update($event, $request->validated()));
    }

    public function publish(Event $event): EventResource
    {
        Gate::authorize('manage', $event);

        return new EventResource($this->events->publish($event));
    }

    public function cancel(Request $request, Event $event): EventResource
    {
        Gate::authorize('manage', $event);

        return new EventResource($this->events->cancel($event, $request->user()));
    }
}
