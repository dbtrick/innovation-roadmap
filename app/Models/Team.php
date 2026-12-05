<?php

namespace App\Models;

use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = ['name'];

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_memberships', 'team_id', 'user_id');
    }

    public function managers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'team_manager_assignments', 'team_id', 'user_id');
    }

    public function innovations(): HasMany
    {
        return $this->hasMany(Innovation::class, 'owning_team_id');
    }
}
