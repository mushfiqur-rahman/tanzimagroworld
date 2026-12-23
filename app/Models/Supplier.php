<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Someone the shop buys goods from. */
class Supplier extends Model
{
    protected $fillable = ['name', 'phone', 'address', 'note'];

    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }
}
