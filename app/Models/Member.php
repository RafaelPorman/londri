<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Member extends Model
{
    protected $fillable = ['card_number', 'customer_name', 'phone', 'status'];

    public function washSessions(): HasMany
    {
        return $this->hasMany(WashSession::class);
    }
}
