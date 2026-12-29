<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use HasFactory;

    protected $fillable = ['room_number', 'type', 'monthly_rent', 'status', 'occupied', 'due_day'];

    protected function casts(): array
    {
        return ['monthly_rent' => 'decimal:2', 'occupied' => 'boolean'];
    }

    public function tenants(): HasMany
    {
        return $this->hasMany(Tenant::class)->whereNull('left_at');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latePaymentRequests(): HasMany
    {
        return $this->hasMany(LatePaymentRequest::class);
    }

    public function dueDates(): HasMany
    {
        return $this->hasMany(DueDate::class);
    }

    public function currentTenant(): HasOne
    {
        return $this->hasOne(Tenant::class)->whereNull('left_at')->latestOfMany();
    }
}
