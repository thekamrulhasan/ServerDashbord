<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Server extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'hostname',
        'ip_address',
        'status',
        'os',
        'cpu_cores',
        'ram_gb',
        'disk_gb',
        'environment',
        'description',
        'ssh_user',
        'ssh_password',
        'ssh_key',
        'ssh_port',
        'created_by',
    ];

    protected $hidden = [
        'ssh_password',
        'ssh_key',
    ];

    protected function casts(): array
    {
        return [
            'cpu_cores' => 'integer',
            'ram_gb' => 'decimal:2',
            'disk_gb' => 'decimal:2',
            'ssh_password' => 'encrypted',
            'ssh_key' => 'encrypted',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function metrics()
    {
        return $this->hasMany(ServerMetric::class);
    }

    public function latestMetric()
    {
        return $this->hasOne(ServerMetric::class)->latestOfMany('recorded_at');
    }

    public function deployments()
    {
        return $this->hasMany(Deployment::class);
    }

    public function logs()
    {
        return $this->hasMany(SystemLog::class);
    }

    public function alerts()
    {
        return $this->hasMany(Alert::class);
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'online' => 'success',
            'offline' => 'danger',
            'maintenance' => 'warning',
            'degraded' => 'info',
            default => 'secondary',
        };
    }
}
