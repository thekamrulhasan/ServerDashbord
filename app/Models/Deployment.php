<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Deployment extends Model
{
    use HasFactory;

    protected $fillable = [
        'server_id',
        'user_id',
        'project_name',
        'branch',
        'commit_hash',
        'version',
        'status',
        'description',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function steps()
    {
        return $this->hasMany(DeploymentStep::class)->orderBy('order');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'success' => 'success',
            'failed' => 'danger',
            'running' => 'info',
            'pending' => 'warning',
            'cancelled' => 'secondary',
            'rollback' => 'dark',
            default => 'secondary',
        };
    }

    public function getDurationAttribute(): ?string
    {
        if (!$this->started_at || !$this->finished_at) return null;
        $diff = $this->started_at->diff($this->finished_at);
        if ($diff->h > 0) return $diff->format('%hh %im %ss');
        if ($diff->i > 0) return $diff->format('%im %ss');
        return $diff->format('%ss');
    }
}
