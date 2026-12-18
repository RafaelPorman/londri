<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LostItem extends Model
{
    protected $fillable = ['user_id', 'item_description', 'machine_number', 'found_date', 'status', 'claimed_by'];

    protected function casts(): array
    {
        return ['found_date' => 'date'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
