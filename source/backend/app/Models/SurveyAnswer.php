<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyAnswer extends Model
{
    public $timestamps = false;

    protected $fillable = ['question_id', 'rating_value', 'text_value'];
}
