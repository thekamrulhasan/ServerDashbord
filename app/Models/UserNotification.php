<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserNotification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'body',
        'icon',
        'data',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getIsReadAttribute(): bool
    {
        return $this->read_at !== null;
    }

    public function markAsRead(): void
    {
        $this->update(['read_at' => now()]);
    }

    public function getTypeBadgeAttribute(): string
    {
        return match ($this->type) {
            'alert' => 'danger',
            'warning' => 'warning',
            'success' => 'success',
            'info' => 'info',
            default => 'primary',
        };
    }

    public function getTypeIconAttribute(): string
    {
        return match ($this->type) {
            'alert' => 'fas fa-exclamation-triangle',
            'warning' => 'fas fa-exclamation-circle',
            'success' => 'fas fa-check-circle',
            'info' => 'fas fa-info-circle',
            default => 'fas fa-bell',
        };
    }
}
