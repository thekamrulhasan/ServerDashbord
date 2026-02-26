<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeploymentStep extends Model
{
    use HasFactory;

    protected $fillable = [
        'deployment_id',
        'name',
        'status',
        'output',
        'order',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'order' => 'integer',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function deployment()
    {
        return $this->belongsTo(Deployment::class);
    }

    public function getStatusIconAttribute(): string
    {
        return match ($this->status) {
            'success' => 'fas fa-check-circle text-success',
            'failed' => 'fas fa-times-circle text-danger',
            'running' => 'fas fa-spinner fa-spin text-info',
            'pending' => 'fas fa-clock text-warning',
            'skipped' => 'fas fa-forward text-secondary',
            default => 'fas fa-question-circle text-muted',
        };
    }
}
