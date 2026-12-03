<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class UserResource extends PaginatedResource
{
    public function toArray(Request $request): array
    {
        return $this->resource->only(['id', 'name', 'email', 'role']);
    }
}
