<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LatePaymentRequest extends Model
{
    protected $fillable = ['room_id', 'tenant_id', 'message', 'sent_at', 'status'];
    protected function casts(): array { return ['sent_at' => 'datetime']; }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class); }
}
