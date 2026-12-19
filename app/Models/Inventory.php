<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Inventory extends Model
{
    protected $fillable = ['product_id', 'location_id', 'condition', 'quantity'];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class);
    }

    // Scope untuk filter berdasarkan kondisi
    public function scopeByCondition($query, $condition)
    {
        return $query->where('condition', $condition);
    }

    // Scope untuk kondisi baik saja
    public function scopeGoodCondition($query)
    {
        return $query->where('condition', 'baik');
    }

    // Get condition badge color
    public function getConditionColorAttribute()
    {
        return match($this->condition) {
            'baik' => 'success',
            'rusak' => 'destructive',
            'maintenance' => 'warning',
            'hilang' => 'secondary',
            default => 'default'
        };
    }
}
