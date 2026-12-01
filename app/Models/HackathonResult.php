<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HackathonResult extends Model
{
    use HasUuids;

    protected $table = 'hackathon_results';

    protected $fillable = [
        'hackathon_id',
        'hackathon_group_id',
        'squad_id',
        'project_id',
        'user_id',
        'placement',
        'final_score',
        'award_title',
        'is_podium',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'placement' => 'integer',
            'final_score' => 'decimal:2',
            'is_podium' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function hackathon(): BelongsTo
    {
        return $this->belongsTo(Hackathon::class, 'hackathon_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(HackathonGroup::class, 'hackathon_group_id');
    }

    public function squad(): BelongsTo
    {
        return $this->belongsTo(Squad::class, 'squad_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
