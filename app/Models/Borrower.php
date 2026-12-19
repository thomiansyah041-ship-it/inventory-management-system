<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Borrower extends Model
{
    protected $fillable = [
        'npp',
        'name',
        'division',
        'phone',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function loans()
    {
        return $this->hasMany(Loan::class);
    }

    // Get active loans for this borrower
    public function activeLoans()
    {
        return $this->hasMany(Loan::class)->where('status', 'active');
    }
}
