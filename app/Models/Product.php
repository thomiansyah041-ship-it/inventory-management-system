<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id',
        'brand_id',
        'sku',
        'asset_id',
        'name',
        'unit',
        'description',
        'image_path',
        'min_stock',
        'condition'
    ];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function inventories()
    {
        return $this->hasMany(Inventory::class);
    }

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    // Get current active loans for this product
    public function activeLoans()
    {
        return $this->hasMany(Loan::class)->where('status', 'active');
    }

    // Scope for filtering stock status
    public function scopeFilterStockStatus($query, $status)
    {
        return $query->when($status, function ($q) use ($status) {
            if ($status === 'low_stock') {
                $q->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM inventories WHERE product_id = products.id AND condition = "baik") <= min_stock');
            } elseif ($status === 'out_of_stock') {
                $q->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM inventories WHERE product_id = products.id AND condition = "baik") = 0');
            } elseif ($status === 'in_stock') {
                $q->whereRaw('(SELECT COALESCE(SUM(quantity), 0) FROM inventories WHERE product_id = products.id AND condition = "baik") > 0');
            }
        });
    }

    // Get primary location for this product (highest good condition stock)
    public function getPrimaryLocationAttribute()
    {
        return $this->inventories()
            ->with('location')
            ->where('condition', 'baik')
            ->orderBy('quantity', 'desc')
            ->first()?->location;
    }

    // Get total stock by condition
    public function getStockByCondition($condition)
    {
        return $this->inventories()
            ->where('condition', $condition)
            ->sum('quantity');
    }

    // Get total good condition stock
    public function getTotalGoodStockAttribute()
    {
        return $this->getStockByCondition('baik');
    }

    // Get total damaged stock
    public function getTotalDamagedStockAttribute()
    {
        return $this->getStockByCondition('rusak');
    }

    // Get total maintenance stock
    public function getTotalMaintenanceStockAttribute()
    {
        return $this->getStockByCondition('maintenance');
    }

    // Get total lost stock
    public function getTotalLostStockAttribute()
    {
        return $this->getStockByCondition('hilang');
    }

    // Get all stock conditions summary
    public function getStockSummaryAttribute()
    {
        return [
            'baik' => $this->getTotalGoodStockAttribute(),
            'rusak' => $this->getTotalDamagedStockAttribute(),
            'maintenance' => $this->getTotalMaintenanceStockAttribute(),
            'hilang' => $this->getTotalLostStockAttribute(),
        ];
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
