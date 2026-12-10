<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankQuestion extends Model
{
    public $timestamps = false;
    protected $fillable = ['course_id', 'source_question_id', 'topic', 'difficulty', 'content'];
    protected $casts = ['content' => 'array'];
}
