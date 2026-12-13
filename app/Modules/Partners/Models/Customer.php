<?php

namespace App\Modules\Partners\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'legal_name',
        'tax_id',
        'email',
        'phone',
        'shipping_address',
        'status',
    ];

    public function salesOrders(): HasMany
    {
        return $this->hasMany(\App\Modules\Sales\Models\SalesOrder::class);
    }

}

