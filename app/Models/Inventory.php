<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Inventory extends Model
{
    protected $fillable = ['item_name', 'category', 'stock', 'unit', 'min_stock'];

    public function procurements(): HasMany
    {
        return $this->hasMany(Procurement::class);
    }
}
