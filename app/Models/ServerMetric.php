<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServerMetric extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'server_id',
        'cpu_usage',
        'memory_usage',
        'disk_usage',
        'network_in',
        'network_out',
        'load_average',
        'process_count',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'cpu_usage' => 'decimal:2',
            'memory_usage' => 'decimal:2',
            'disk_usage' => 'decimal:2',
            'network_in' => 'decimal:2',
            'network_out' => 'decimal:2',
            'load_average' => 'decimal:2',
            'process_count' => 'integer',
            'recorded_at' => 'datetime',
        ];
    }

    public function server()
    {
        return $this->belongsTo(Server::class);
    }
}
