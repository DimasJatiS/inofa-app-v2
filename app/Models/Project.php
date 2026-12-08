<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Laravel\Scout\Searchable;

class Project extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'consumer_id',
        'title',
        'description',
        'budget',
        'deadline',
        'status',
        'views_count',
        'is_featured',
        'requirements',
    ];

    protected $casts = [
        'budget'       => 'decimal:2',
        'deadline'     => 'date',
        'is_featured'  => 'boolean',
        'requirements' => 'array',
    ];

    public function consumer()
    {
        return $this->belongsTo(User::class, 'consumer_id');
    }

    public function skills()
    {
        return $this->belongsToMany(Skill::class, 'project_skills')
                    ->withPivot('required_level')
                    ->withTimestamps();
    }

    public function agreement()
    {
        return $this->hasOne(ProjectAgreement::class);
    }

    public function agreements()
    {
        return $this->hasMany(ProjectAgreement::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    // Alias untuk compatibility dengan code yang menggunakan 'offers'
    public function offers()
    {
        return $this->agreements();
    }

    /** Skill levels as chosen when posting a project (skills.*.required_level is 1-4). */
    public const SKILL_LEVELS = [1 => 'Beginner', 2 => 'Intermediate', 3 => 'Advanced', 4 => 'Expert'];

    public static function skillLevelLabel($level): ?string
    {
        return $level ? (self::SKILL_LEVELS[(int) round($level)] ?? null) : null;
    }

    /** Overall experience level: the average required level of the project's skills. */
    public function experienceLabel(): ?string
    {
        return self::skillLevelLabel($this->skills->avg('pivot.required_level'));
    }
}
