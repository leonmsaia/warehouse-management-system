<?php
namespace App\Http\Controllers\Warehouse;
use App\Http\Controllers\Controller;
use App\Modules\Catalog\Models\Product;
use App\Modules\Warehouse\Models\Location;
use App\Modules\Warehouse\Models\Lot;
class LabelController extends Controller {
    public function product(Product $product) { $this->authorize('view products'); return view('warehouse.label',['type'=>'Producto','title'=>$product->name,'code'=>$product->barcode ?: $product->sku,'detail'=>'SKU: '.$product->sku]); }
    public function location(Location $location) { $this->authorize('view warehouses'); return view('warehouse.label',['type'=>'Ubicación','title'=>$location->code,'code'=>$location->code,'detail'=>'Depósito: '.($location->warehouse->name ?? '')]); }
    public function lot(Lot $lot) { $this->authorize('view purchase orders'); return view('warehouse.label',['type'=>'Lote','title'=>$lot->lot_number,'code'=>$lot->lot_number,'detail'=>($lot->product->name ?? '').($lot->expiry_date ? ' · Vence: '.$lot->expiry_date->format('Y-m-d') : '')]); }
}
