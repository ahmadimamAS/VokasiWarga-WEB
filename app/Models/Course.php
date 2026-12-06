<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Course extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'name',
        'partner_id',
        'created_by_role',
        'thumbnail_path',
        'slug',
        'category',
        'icon',
        'description',
        'lesson_title',
        'practice_points',
        'duration_minutes',
        'level',
        'passing_score',
        'max_attempts',
        'is_active',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'practice_points' => 'array'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(CourseEnrollment::class);
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }

    public function jobListings(): HasMany
    {
        return $this->hasMany(JobListing::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class)->where('is_active', true)->orderBy('position');
    }
}
