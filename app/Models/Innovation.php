<?php

namespace App\Models;

use App\Enums\InnovationPriority;
use App\Enums\InnovationStatus;
use App\Enums\InnovationType;
use Database\Factories\InnovationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Innovation extends Model
{
    /** @use HasFactory<InnovationFactory> */
    use HasFactory;

    /** @var list<string> */
    protected $fillable = [
        'title',
        'description',
        'type',
        'status',
        'priority',
        'start_date',
        'anticipated_release_date',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'anticipated_release_date' => 'date',
            'archived_at' => 'datetime',
            'status' => InnovationStatus::class,
            'type' => InnovationType::class,
            'priority' => InnovationPriority::class,
        ];
    }

    public function owningTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'owning_team_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function responsiblePerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(InnovationActivity::class, 'innovation_id');
    }

    public function archivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'archived_by_user_id');
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('archived_at');
    }

    public function scopeArchived(Builder $query): void
    {
        $query->whereNotNull('archived_at');
    }
}
