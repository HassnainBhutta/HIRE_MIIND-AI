<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Application extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'job_id',
        'candidate_id',
        'cv_file_path',
        'cv_raw_text',
        'ai_match_score',
        'ai_matched_skills',
        'ai_missing_skills',
        'ai_summary',
        'recruiter_notes',
        'stage',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ai_match_score' => 'integer',
            'ai_matched_skills' => 'array',
            'ai_missing_skills' => 'array',
        ];
    }

    /**
     * The job this application belongs to.
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    /**
     * The candidate who submitted this application.
     */
    public function candidate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'candidate_id');
    }

    /**
     * The AI interview associated with this application.
     */
    public function interview(): HasOne
    {
        return $this->hasOne(Interview::class);
    }
}
