<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Task extends Model
{
    use HasFactory;
    protected $fillable = [
        'title',
        'description',
        'owner_id',
        'assigned_to',
        'status',
    ];

    protected $casts = [
        'status' => 'string',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function isOwnedBy(int $userId): bool
    {
        return $this->owner_id === $userId;
    }

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }
}
