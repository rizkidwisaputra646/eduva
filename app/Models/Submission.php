<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Submission extends Model
{
    use HasFactory;

    protected $fillable = ['quiz_id', 'user_id', 'exam_session_id', 'attempt_number', 'is_retake', 'file_path', 'answers', 'score', 'feedback'];

    protected $casts = [
        'answers' => 'array',
        'is_retake' => 'boolean',
        'attempt_number' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function examSession()
    {
        return $this->belongsTo(ExamSession::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }
}
