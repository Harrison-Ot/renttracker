<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DueDate extends Model
{
    use HasFactory;

    protected $fillable = ['room_id', 'period_covered', 'due_date'];

    protected function casts(): array
    {
        return ['due_date' => 'date'];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
}
