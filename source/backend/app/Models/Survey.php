<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Survey extends Model
{
    public $timestamps = false;

    protected $fillable = ['title', 'closes_at', 'is_published'];

    protected function casts(): array
    {
        return ['closes_at' => 'datetime', 'is_published' => 'boolean'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(SurveyQuestion::class)->orderBy('position');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(SurveyResponse::class);
    }

    public function isOpen(Event $event): bool
    {
        return $this->is_published
            && $this->eventHasEnded($event)
            && ($this->closes_at === null || now()->lte($this->closes_at));
    }

    public static function eventHasEnded(Event $event): bool
    {
        return in_array($event->status, ['published', 'completed'], true) && now()->gt($event->ends_at);
    }
}
