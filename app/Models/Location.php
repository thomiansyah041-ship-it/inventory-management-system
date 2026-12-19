<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Location extends Model
{
    use SoftDeletes;

    protected $fillable = ['code', 'name'];

    /**
     * Get the inventories for the location.
     */
    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }
}
