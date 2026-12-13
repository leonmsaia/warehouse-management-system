<?php

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Supplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'tax_id',
        'email',
        'phone',
        'address',
        'lead_time_days',
        'status',
    ];

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(\App\Modules\Purchases\Models\PurchaseOrder::class);
    }

}

