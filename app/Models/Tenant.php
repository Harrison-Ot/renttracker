<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = ['room_id', 'name', 'id_number', 'phone', 'email', 'move_in_date', 'deposit_amount', 'deposit_paid_at', 'deposit_method', 'left_at'];

    protected function casts(): array
    {
        return ['move_in_date' => 'date', 'deposit_amount' => 'decimal:2', 'deposit_paid_at' => 'date', 'left_at' => 'datetime'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
