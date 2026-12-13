<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'sku',
        'name',
        'description',
        'barcode',
        'cost_price',
        'sale_price',
        'unit_of_measure',
        'weight',
        'length',
        'width',
        'height',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'weight' => 'decimal:2',
        'length' => 'decimal:2',
        'width' => 'decimal:2',
        'height' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relación con stocks
     */
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Relación con movimientos de stock
     */
    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Relación con items de órdenes
     */
    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Obtener stock en un almacén específico
     */
    public function getStockInWarehouse($warehouseId)
    {
        return $this->stocks()
            ->where('warehouse_id', $warehouseId)
            ->first();
    }
}

