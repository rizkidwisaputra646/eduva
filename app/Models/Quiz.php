<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Quiz extends Model
{
    use HasFactory;

    protected $fillable = [
        'course_id',
        'topic',
        'title',
        'description',
        'type', // 'quiz' or 'assignment'
        'detect_tab_switch',
        'monitoring_policy',
        'duration',
        'start_time',
        'deadline',
        'max_attempts',
        'allow_retake',
        'grade_policy',
        'order',
        'is_visible',
    ];

    protected $casts = [
        'monitoring_policy' => 'array',
        'start_time' => 'datetime',
        'deadline' => 'datetime',
        'duration' => 'integer',
        'is_visible' => 'boolean',
        'detect_tab_switch' => 'boolean',
        'max_attempts' => 'integer',
        'allow_retake' => 'boolean',
    ];

    public function course()
    {
        return $this->belongsTo(Course::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class);
    }

    public function submissions()
    {
        return $this->hasMany(Submission::class);
    }

    public function examLogs()
    {
        return $this->hasMany(ExamLog::class);
    }

    public function examSessions()
    {
        return $this->hasMany(ExamSession::class);
    }

    public function attemptWindows()
    {
        return $this->hasMany(ExamAttemptWindow::class);
    }

    public function effectiveAttemptSettings(?int $userId = null): array
    {
        $window = null;
        if ($userId) {
            $window = $this->attemptWindows()->where('is_active', true)
                ->where('user_id', $userId)->latest('id')->first();
            $window ??= $this->attemptWindows()->where('is_active', true)
                ->whereNull('user_id')->latest('id')->first();
        }

        return [
            'max_attempts' => $window ? $window->attempt_limit : $this->max_attempts,
            'allow_retake' => $window ? (bool) $window->allow_retake : (bool) $this->allow_retake,
            'grade_policy' => $window?->grade_policy ?? $this->grade_policy ?? 'highest',
            'start_time' => $window?->start_time ?? $this->start_time,
            'deadline' => $window?->deadline ?? $this->deadline,
            'duration' => $window?->duration ?? $this->duration,
        ];
    }

    public function effectiveScoreForUser(int $userId): ?int
    {
        $submissions = $this->submissions()->where('user_id', $userId)->whereNotNull('score')->get();
        if ($submissions->isEmpty()) {
            return null;
        }

        $policy = $this->effectiveAttemptSettings($userId)['grade_policy'];
        if ($policy === 'latest') {
            return (int) $submissions->sortByDesc('attempt_number')->first()->score;
        }

        return (int) $submissions->max('score');
    }

    public function getFormattedDurationAttribute(): string
    {
        if (! $this->duration || $this->duration <= 0) {
            return 'Tanpa Batas Durasi';
        }

        $hours = floor($this->duration / 60);
        $minutes = $this->duration % 60;

        if ($hours > 0 && $minutes > 0) {
            return "{$hours} Jam {$minutes} Menit";
        } elseif ($hours > 0) {
            return "{$hours} Jam";
        } else {
            return "{$minutes} Menit";
        }
    }
}
