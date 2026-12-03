<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\AdminEventPageRequest;
use App\Http\Requests\ChangeRoleRequest;
use App\Http\Requests\PageRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\UserResource;
use App\Models\Event;
use App\Models\User;
use App\Services\AdminService;
use Illuminate\Support\Facades\Gate;

class AdminController
{
    public function users(PageRequest $request)
    {
        Gate::authorize('admin');
        $query = $request->validated('q');
        $pattern = $query !== null && $query !== '' ? '%'.addcslashes($query, '\\%_').'%' : null;

        return UserResource::collection(User::query()
            ->when($pattern, fn ($users) => $users->where(fn ($person) => $person->whereLike('name', $pattern)->orWhereLike('email', $pattern)))
            ->orderBy('id')->paginate($request->pageSize()));
    }

    public function changeRole(ChangeRoleRequest $request, User $user, AdminService $admin): UserResource
    {
        return new UserResource($admin->changeRole($request->user(), $user, $request->validated('role')));
    }

    public function events(AdminEventPageRequest $request)
    {
        $status = $request->validated('status');

        return EventResource::collection(Event::search($request->validated('q'))
            ->withCount('activeRegistrations')
            ->when($status, fn ($events) => $events->where('status', $status))
            ->latest('id')->paginate($request->pageSize()));
    }
}
