<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiConversation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'course_id',
        'material_id',
        'title',
        'study_mode',
        'difficulty',
    ];

    public function scopeAccessibleTo(Builder $query, User $user): Builder
    {
        $courses = $user->enrolledCourses()->where('courses.is_active', true)->select('courses.id');

        return $query->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('course_id')->orWhereIn('course_id', $courses->getQuery()))
            ->where(fn ($q) => $q->whereNull('material_id')->orWhereHas('material', fn ($material) => $material
                ->where('is_visible', true)->whereIn('course_id', $courses->getQuery())));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(AiMessage::class, 'conversation_id')->orderBy('created_at', 'asc');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(AiEvaluation::class, 'conversation_id')->orderBy('created_at', 'desc');
    }
}
