<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\BusinessException;
use App\Http\Resources\RegistrationResource;
use App\Models\Registration;
use App\Services\TicketService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TicketController
{
    public function __construct(private readonly TicketService $tickets) {}

    public function show(Request $request, Registration $registration)
    {
        Gate::authorize('view', $registration);
        $registration->load(['checkIn', 'event' => fn ($query) => $query->withCount('activeRegistrations')]);

        return response()->json(['data' => [
            ...(new RegistrationResource($registration))->resolve($request),
            'token' => $this->tickets->token($registration),
        ]])->header('Cache-Control', 'no-store, private');
    }

    public function resend(Registration $registration)
    {
        Gate::authorize('view', $registration);
        if ($this->tickets->token($registration) === null) {
            throw new BusinessException('TICKET_UNAVAILABLE', 'Vé đã hủy hoặc không còn khả dụng.');
        }
        if (! $this->tickets->queueConfirmation($registration->id, $registration->qr_token_hash)) {
            throw new BusinessException('EMAIL_QUEUE_UNAVAILABLE', 'Chưa thể gửi email. Vui lòng thử lại sau.', 503);
        }

        return response()->json(['data' => ['queued' => true]]);
    }
}
