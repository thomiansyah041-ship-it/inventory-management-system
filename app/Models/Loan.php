<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Loan extends Model
{
    protected $fillable = [
        'product_id',
        'borrower_id',
        'location_id',
        'borrower_location_id',
        'return_location_id',
        'user_id',
        'type',
        'quantity',
        'condition',
        'notes',
        'loan_date',
        'return_date',
        'status',
    ];

    protected $casts = [
        'loan_date' => 'datetime',
        'return_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function borrower(): BelongsTo
    {
        return $this->belongsTo(Borrower::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function borrowerLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'borrower_location_id');
    }

    public function returnLocation(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'return_location_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Scope untuk loan yang masih aktif
    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }

    // Scope untuk loan yang sudah tidak aktif (dikembalikan)
    public function scopeInactive($query)
    {
        return $query->where('status', 'inactive');
    }

    // Check if loan is currently active
    public function isActive()
    {
        return $this->status === 'active';
    }

    // Check if loan is returned/inactive
    public function isReturned()
    {
        return $this->status === 'inactive' && $this->return_date !== null;
    }
}
