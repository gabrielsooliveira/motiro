<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ConflictOfInterest extends Model
{
    use HasUuids;

    protected $table = 'conflicts_of_interest';

    protected $fillable = [
        'hackathon_id',
        'user_id',
        'project_id',
        'hackathon_group_id',
        'reason',
        'status',
    ];

    public function hackathon()
    {
        return $this->belongsTo(Hackathon::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function group()
    {
        return $this->belongsTo(HackathonGroup::class, 'hackathon_group_id');
    }
}
