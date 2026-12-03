<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Event extends Model
{
    protected $fillable = [
        'title', 'description', 'location', 'starts_at', 'ends_at',
        'registration_deadline', 'checkin_opens_at', 'capacity',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'checkin_opens_at' => 'datetime',
        ];
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->whereIn('status', ['published', 'completed']);
    }

    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if ($search === null || $search === '') {
            return $query;
        }

        $pattern = '%'.addcslashes($search, '\\%_').'%';

        return $query->where(fn (Builder $event) => $event->whereLike('title', $pattern)
            ->orWhereLike('location', $pattern)->orWhereLike('description', $pattern));
    }

    public function canRegister(): bool
    {
        $now = now();

        return $this->status === 'published'
            && $now->lt($this->starts_at)
            && $now->lt($this->registration_deadline);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->active();
    }

    public function availableSpots(): int
    {
        $reserved = $this->active_registrations_count ?? $this->activeRegistrations()->count();

        return max(0, $this->capacity - $reserved);
    }

    public function survey(): HasOne
    {
        return $this->hasOne(Survey::class);
    }
}
