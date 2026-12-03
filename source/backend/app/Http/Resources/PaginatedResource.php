<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class PaginatedResource extends JsonResource
{
    protected static function newCollection($resource): AnonymousResourceCollection
    {
        return new class($resource, static::class) extends AnonymousResourceCollection
        {
            public function paginationInformation($request, $paginated, $default): array
            {
                unset($default['links'], $default['meta']['links'], $default['meta']['path']);

                return $default;
            }
        };
    }
}
