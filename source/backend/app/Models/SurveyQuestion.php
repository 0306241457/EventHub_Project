<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SurveyQuestion extends Model
{
    public $timestamps = false;

    protected $fillable = ['prompt', 'type', 'position', 'required'];

    protected function casts(): array
    {
        return ['required' => 'boolean'];
    }

    public function answers(): HasMany
    {
        return $this->hasMany(SurveyAnswer::class, 'question_id');
    }
}
