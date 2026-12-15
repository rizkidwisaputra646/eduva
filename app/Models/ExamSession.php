<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExamSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'question_packet',
        'policy_snapshot',
        'quiz_id',
        'user_id',
        'attempt_number',
        'is_retake',
        'access_restriction',
        'started_at',
        'expires_at',
        'submitted_at',
        'status',
    ];

    protected $hidden = ['question_packet'];

    protected $casts = [
        'question_packet' => 'array',
        'draft_files' => 'array',
        'auto_submitted_at' => 'datetime',
        'fullscreen_active' => 'boolean',
        'connection_interrupted' => 'boolean',
        'policy_snapshot' => 'array',
        'draft_answers' => 'array',
        'focus_lost_at' => 'datetime',
        'last_heartbeat_at' => 'datetime',
        'started_at' => 'datetime',
        'expires_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    public function guardReference(): string
    {
        // A per-attempt watermark that does not expose the student's name or NIM.
        return strtoupper(substr(hash_hmac('sha256', 'guard-reference:'.$this->id, config('app.key')), 0, 8));
    }

    public static function blocksStudy(User $user): bool
    {
        return $user?->role === 'siswa' && self::query()
            ->where('user_id', $user->id)
            ->where('status', 'in_progress')
            ->whereNull('submitted_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hitung sisa detik pengerjaan berdasarkan waktu server sekarang.
     */
    public function getRemainingSecondsAttribute(): int
    {
        if (! $this->expires_at) {
            return -1; // Tanpa batas waktu (unlimited)
        }

        $now = now();
        if ($now->greaterThanOrEqualTo($this->expires_at)) {
            return 0;
        }

        return $now->diffInSeconds($this->expires_at, false);
    }

    /**
     * Cek apakah sesi sudah kedaluwarsa secara waktu server.
     */
    public function isExpired(int $gracePeriodSeconds = 60): bool
    {
        if (! $this->expires_at) {
            return false;
        }

        return now()->greaterThan($this->expires_at->copy()->addSeconds($gracePeriodSeconds));
    }
}
