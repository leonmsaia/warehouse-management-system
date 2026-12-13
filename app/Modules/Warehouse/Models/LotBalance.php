<?php
namespace App\Modules\Warehouse\Models;
use Illuminate\Database\Eloquent\Model;
class LotBalance extends Model
{
    protected $table = 'lot_balances';
    protected $casts = ['on_hand' => 'decimal:2', 'reserved' => 'decimal:2'];
    public function stock() { return $this->belongsTo(Stock::class); }
}
