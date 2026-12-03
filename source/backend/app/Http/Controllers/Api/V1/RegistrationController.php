<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\PageRequest;
use App\Http\Resources\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RegistrationController
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function store(Request $request, Event $event)
    {
        abort_unless($request->user()->role === 'participant', 403);
        $registration = $this->registrations->register($event, $request->user());
        $this->loadEvent($registration);

        return (new RegistrationResource($registration))->response()
            ->setStatusCode($registration->wasRecentlyCreated ? 201 : 200);
    }

    public function mine(PageRequest $request)
    {
        abort_unless($request->user()->role === 'participant', 403);

        return RegistrationResource::collection(Registration::where('user_id', $request->user()->id)
            ->with(['checkIn', 'event' => fn ($query) => $query->withCount('activeRegistrations')])
            ->latest('registered_at')->orderByDesc('id')->paginate($request->pageSize()));
    }

    public function cancel(Registration $registration): RegistrationResource
    {
        Gate::authorize('view', $registration);
        $cancelled = $this->registrations->cancel($registration);
        $this->loadEvent($cancelled);

        return new RegistrationResource($cancelled);
    }

    public function attendees(PageRequest $request, Event $event)
    {
        Gate::authorize('manage', $event);

        return RegistrationResource::collection($event->registrations()->with(['user', 'checkIn'])
            ->latest('registered_at')->orderByDesc('id')->paginate($request->pageSize()));
    }

    private function loadEvent(Registration $registration): void
    {
        $registration->load(['checkIn', 'event' => fn ($query) => $query->withCount('activeRegistrations')]);
    }
}
