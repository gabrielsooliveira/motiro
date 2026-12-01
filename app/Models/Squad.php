<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Representa um Squad (Equipe/Grupo de Competição) na plataforma Motirõ.
 * Possui líder obrigatório, pode ser inscrito coletivamente em hackathons
 * e acumula portfólio de projetos e histórico de colocações.
 */
class Squad extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'squads';

    protected $fillable = [
        'creator_id',
        'leader_id',
        'name',
        'slug',
        'description',
        'logo',
        'technologies',
        'area_of_focus',
        'created_by_organization',
    ];

    protected $appends = [
        'image_url',
    ];

    protected function casts(): array
    {
        return [
            'technologies' => 'array',
            'created_by_organization' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function leader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'leader_id');
    }

    public function isLeader(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->leader_id === $user->id;
    }

    public function isCreator(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $this->creator_id === $user->id;
    }

    public function isMember(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if ($this->relationLoaded('members')) {
            return $this->members->contains('id', $user->id);
        }

        return $this->members()->where('users.id', $user->id)->exists();
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->logo;
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'squad_members', 'squad_id', 'user_id')
            ->withPivot('id', 'role', 'joined_at')
            ->withTimestamps();
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(SquadMember::class, 'squad_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(SquadInvitation::class, 'squad_id');
    }

    public function hackathonGroups(): HasMany
    {
        return $this->hasMany(HackathonGroup::class, 'origin_squad_id');
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(HackathonRegistration::class, 'squad_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(Project::class, 'squad_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(HackathonResult::class, 'squad_id');
    }
}
