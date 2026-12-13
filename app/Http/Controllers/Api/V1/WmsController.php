<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Modules\Warehouse\Models\{Stock,Location,Lot,StockMovement};
use App\Modules\Warehouse\Services\InventoryService;
use App\Modules\Purchases\Models\{PurchaseOrder,Receipt};
use App\Modules\Purchases\Services\{ReceiptService,PurchaseOrderService};
use App\Modules\Sales\Models\{SalesOrder,Shipment};
use App\Modules\Sales\Services\SalesOrderService;
use App\Helpers\DocumentNumberHelper;

class WmsController extends Controller
{
    private function permit(Request $r, string $ability): void {
        abort_unless($r->user()->can($ability) && $r->user()->tokenCan($ability), 403, 'Permiso insuficiente.');
    }
    private function page(Request $r): int { return max(1,min(100,(int)$r->query('per_page',25))); }
    private function spec(string $resource): array {
        return match ($resource) {
            'products' => [\App\Modules\Catalog\Models\Product::class,'products','products', ['sku'=>'required|string|max:100','name'=>'required|string|max:255','description'=>'nullable|string','barcode'=>'nullable|string|max:255','category_id'=>'nullable|exists:product_categories,id','brand_id'=>'nullable|exists:product_brands,id','unit_of_measure'=>'nullable|string|max:30','track_inventory'=>'boolean','is_active'=>'boolean','min_stock'=>'nullable|integer|min:0','reorder_point'=>'nullable|integer|min:0']],
            'brands' => [\App\Modules\Catalog\Models\ProductBrand::class,'products','product_brands',['name'=>'required|string|max:255','description'=>'nullable|string','website'=>'nullable|url|max:255','is_active'=>'boolean']],
            'tags' => [\App\Modules\Catalog\Models\ProductTag::class,'products','product_tags',['name'=>'required|string|max:255','description'=>'nullable|string']],
            'attributes' => [\App\Modules\Catalog\Models\ProductAttribute::class,'products','product_attributes',['name'=>'required|string|max:255','description'=>'nullable|string','is_required'=>'boolean','is_filterable'=>'boolean','sort_order'=>'integer|min:0']],
            'categories' => [\App\Modules\Catalog\Models\ProductCategory::class,'products','product_categories',['name'=>'required|string|max:255','slug'=>'required|string|max:191','description'=>'nullable|string','parent_id'=>'nullable|exists:product_categories,id','is_active'=>'boolean']],
            'customers' => [\App\Modules\Partners\Models\Customer::class,'customers','customers',['code'=>'required|string|max:100','name'=>'required|string|max:255','legal_name'=>'nullable|string|max:255','tax_id'=>'nullable|string|max:100','email'=>'nullable|email|max:255','phone'=>'nullable|string|max:50','shipping_address'=>'nullable|string','status'=>'in:active,inactive']],
            'suppliers' => [\App\Modules\Partners\Models\Supplier::class,'suppliers','suppliers',['code'=>'required|string|max:100','name'=>'required|string|max:255','legal_name'=>'nullable|string|max:255','tax_id'=>'nullable|string|max:100','email'=>'nullable|email|max:255','phone'=>'nullable|string|max:50','address'=>'nullable|string','lead_time_days'=>'nullable|integer|min:0','status'=>'in:active,inactive']],
            'warehouses' => [\App\Modules\Warehouse\Models\Warehouse::class,'warehouses','warehouses',['code'=>'required|string|max:100','name'=>'required|string|max:255','address'=>'nullable|string','is_active'=>'boolean']],
            'locations' => [Location::class,'warehouses','locations',['warehouse_id'=>'required|exists:warehouses,id','code'=>'required|string|max:100','name'=>'nullable|string|max:255','type'=>'required|in:storage,picking,receiving,shipping','status'=>'in:active,inactive']],
            default => abort(404),
        };
    }
    public function me(Request $r) { return response()->json(['id'=>$r->user()->id,'name'=>$r->user()->name,'abilities'=>$r->user()->currentAccessToken()->abilities,'expires_at'=>$r->user()->currentAccessToken()->expires_at]); }
    public function index(Request $r) {
        [$m,$perm]=$this->spec($r->route('resource'));$this->permit($r,'view '.$perm);$query=$m::query();
        if($r->route('resource')==='products' && $r->filled('barcode')) $query->where('barcode',(string)$r->query('barcode'));
        if($r->route('resource')==='products' && $r->filled('sku')) $query->where('sku',(string)$r->query('sku'));
        return response()->json($query->orderBy('id')->paginate($this->page($r)));
    }
    public function show(Request $r,int $id) { [$m,$perm]=$this->spec($r->route('resource'));$this->permit($r,'view '.$perm);$data=$m::findOrFail($id);if($r->route('resource')==='products')$data->load(['tags','attributes']);if($r->route('resource')==='attributes')$data->load('values');return response()->json(['data'=>$data]); }
    private function data(Request $r,array $spec,?int $id=null): array {
        [$model,,$table,$rules]=$spec;
        if ($id!==null) foreach ($rules as $key=>$value) $rules[$key]='sometimes|'.$value;
        if ($table==='products') { $rules['sku']=[$id?'sometimes':'required','string','max:100',Rule::unique($table,'sku')->ignore($id)];$rules['barcode']=['nullable','string','max:255',Rule::unique($table,'barcode')->ignore($id)]; }
        if (in_array($table,['warehouses','locations','customers','suppliers'],true)) $rules['code']=[$id?'sometimes':'required','string','max:100',Rule::unique($table,'code')->ignore($id)];
        if (in_array($table,['product_brands','product_tags'],true)) $rules['name']=[$id?'sometimes':'required','string','max:255',Rule::unique($table,'name')->ignore($id)];
        if ($table==='product_categories') $rules['slug']=[$id?'sometimes':'required','string','max:191',Rule::unique($table,'slug')->ignore($id)];
        return $r->validate($rules);
    }
    public function store(Request $r) { $spec=$this->spec($r->route('resource'));[$m,$perm]=$spec;$this->permit($r,'create '.$perm);$object=$m::create($this->data($r,$spec));return response()->json(['data'=>$object],201); }
    public function update(Request $r,int $id) {
        $spec=$this->spec($r->route('resource'));[$m,$perm]=$spec;$this->permit($r,'edit '.$perm);$o=$m::findOrFail($id);$data=$this->data($r,$spec,$id);
        if ($r->route('resource') === 'locations' && isset($data['warehouse_id']) && (int)$data['warehouse_id'] !== (int)$o->warehouse_id) throw \Illuminate\Validation\ValidationException::withMessages(['warehouse_id'=>'No se puede cambiar el depósito de una ubicación existente.']);
        if ($r->route('resource') === 'categories' && isset($data['parent_id'])) {
            $parent=(int)$data['parent_id'];$visited=[];
            while($parent) { if($parent===$id || isset($visited[$parent])) throw \Illuminate\Validation\ValidationException::withMessages(['parent_id'=>'La categoría no puede formar un ciclo.']);$visited[$parent]=true;$parent=(int)\App\Modules\Catalog\Models\ProductCategory::whereKey($parent)->value('parent_id'); }
        }
        $o->update($data);return response()->json(['data'=>$o->fresh()]);
    }
    public function destroy(Request $r,int $id) { [$m,$perm]=$this->spec($r->route('resource'));$this->permit($r,'delete '.$perm);$o=$m::findOrFail($id);$o->delete();return response()->json(['deleted'=>true]); }
    private function balancesQuery() { return DB::table('lot_balances as b')->leftJoin('lots as l','l.id','=','b.lot_id')->select('b.stock_id')->selectRaw('SUM(CASE WHEN l.expiry_date < ? THEN b.on_hand ELSE 0 END) AS expired', [now()->toDateString()])->selectRaw('SUM(CASE WHEN l.expiry_date IS NULL OR l.expiry_date >= ? THEN b.on_hand-b.reserved ELSE 0 END) AS eligible', [now()->toDateString()])->groupBy('b.stock_id'); }
    private function stocks() { return Stock::query()->join('locations as loc','loc.id','=','stocks.location_id')->leftJoinSub($this->balancesQuery(),'b','b.stock_id','=','stocks.id')->select('stocks.*')->selectRaw('COALESCE(b.expired,0) as expired, CASE WHEN loc.status = ? THEN COALESCE(b.eligible,0) ELSE 0 END AS eligible', ['active']); }
    public function stock(Request $r) { $this->permit($r,'view stock');$q=$this->stocks();if($r->filled('product_id'))$q->where('stocks.product_id',$r->integer('product_id'));if($r->filled('warehouse_id'))$q->where('loc.warehouse_id',$r->integer('warehouse_id'));return response()->json($q->orderBy('stocks.id')->paginate($this->page($r))); }
    public function stockDetail(Request $r,Stock $stock) { $this->permit($r,'view stock');$o=$this->stocks()->where('stocks.id',$stock->id)->firstOrFail();$last=(int)StockMovement::where('product_id',$o->product_id)->where(fn($q)=>$q->where('from_location_id',$o->location_id)->orWhere('to_location_id',$o->location_id))->max('id');return response()->json(['data'=>$o,'last_movement_id'=>$last]); }
    public function count(Request $r,Stock $stock,InventoryService $service) { $this->permit($r,'adjust stock');$d=$r->validate(['expected'=>'required|numeric|min:0|decimal:0,2','expected_reserved'=>'required|numeric|min:0|decimal:0,2','expected_movement'=>'required|integer|min:0','counted'=>'required|numeric|min:0|max:9999999999.99|decimal:0,2','reason'=>'required|string|min:3|max:200']);return $this->run(fn()=> $service->countStock($stock,(float)$d['expected'],(float)$d['expected_reserved'],(float)$d['counted'],$d['reason'],(int)$d['expected_movement'])); }
    public function movement(Request $r,InventoryService $service) {
        $d=$r->validate(['type'=>['required',Rule::in(['TRANSFER','ADJUSTMENT_IN','ADJUSTMENT_OUT'])],'product_id'=>['required',Rule::exists('products','id')->where('is_active',true)->where('track_inventory',true)->whereNull('deleted_at')],'location_id'=>['required',Rule::exists('locations','id')->where('status','active')],'to_location_id'=>['nullable','required_if:type,TRANSFER','different:location_id',Rule::exists('locations','id')->where('status','active')],'quantity'=>'required|numeric|gt:0|max:9999999999.99|decimal:0,2','reason'=>'required|string|min:3|max:255']);
        $this->permit($r,$d['type']==='TRANSFER'?'transfer stock':'adjust stock');$p=\App\Modules\Catalog\Models\Product::findOrFail($d['product_id']);$l=Location::findOrFail($d['location_id']);
        return $this->run(fn()=> $d['type']==='TRANSFER'?$service->transferStock($p,$l,Location::findOrFail($d['to_location_id']),(float)$d['quantity'],null,$d['reason']):$service->adjustStock($p,$l,(float)$d['quantity'],$d['type'],null,$d['reason']));
    }
    public function movements(Request $r) { $this->permit($r,'view stock');return response()->json(StockMovement::query()->orderByDesc('id')->paginate($this->page($r))); }
    public function lots(Request $r) { $this->permit($r,'view purchase orders');return response()->json(Lot::query()->orderBy('id')->paginate($this->page($r))); }
    public function lot(Request $r,Lot $lot) { $this->permit($r,'view purchase orders');return response()->json(['data'=>$lot->load('balances')]); }
    private function run(\Closure $call,int $status=200) { try { $result=$call();return response()->json(['data'=>$result],$status); } catch (\Illuminate\Database\QueryException $e) {throw $e;} catch (\Exception $e) {return response()->json(['message'=>$e->getMessage()],409);} }
    public function inboundIndex(Request $r) { $this->permit($r,'view purchase orders');return response()->json(PurchaseOrder::orderByDesc('id')->paginate($this->page($r))); }
    public function inboundShow(Request $r,PurchaseOrder $order) { $this->permit($r,'view purchase orders');return response()->json(['data'=>$order->load(['items','receipts'])]); }
    public function inboundCreate(Request $r) {
        $this->permit($r,'create purchase orders');$d=$r->validate(['supplier_id'=>['required',Rule::exists('suppliers','id')->where('status','active')->whereNull('deleted_at')],'warehouse_id'=>['required',Rule::exists('warehouses','id')->where('is_active',true)->whereNull('deleted_at')],'expected_date'=>'required|date','items'=>'required|array|min:1|max:200','items.*.product_id'=>['required',Rule::exists('products','id')->where('is_active',true)->whereNull('deleted_at')],'items.*.location_id'=>['required',Rule::exists('locations','id')->where('status','active')],'items.*.quantity'=>'required|numeric|gt:0|max:99999999.99|decimal:0,2']);
        foreach($d['items'] as $item) if (!Location::whereKey($item['location_id'])->where('warehouse_id',$d['warehouse_id'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['items'=>'La ubicación debe pertenecer al depósito de la orden.']);
        return $this->run(function()use($d,$r){return DB::transaction(function()use($d,$r){$o=PurchaseOrder::create(['po_number'=>DocumentNumberHelper::generatePurchaseOrderNumber(),'supplier_id'=>$d['supplier_id'],'warehouse_id'=>$d['warehouse_id'],'expected_date'=>$d['expected_date'],'status'=>'DRAFT','created_by'=>$r->user()->id]);foreach($d['items'] as $item)$o->items()->create($item+['quantity_received'=>0]);return $o->load('items');});},201);
    }
    public function inboundConfirm(Request $r,PurchaseOrder $order,PurchaseOrderService $s) { $this->permit($r,'confirm purchase orders');return $this->run(fn()=>DB::transaction(function()use($order,$s){$o=PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();return $s->confirm($o);})); }
    public function inboundCancel(Request $r,PurchaseOrder $order,PurchaseOrderService $s) { $this->permit($r,'edit purchase orders');return $this->run(fn()=>DB::transaction(function()use($order,$s){$o=PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();return $s->cancel($o);})); }
    public function receiptCreate(Request $r,PurchaseOrder $order,ReceiptService $s) { $this->permit($r,'create receipts');return $this->run(fn()=>DB::transaction(function()use($order,$s){$o=PurchaseOrder::whereKey($order->id)->lockForUpdate()->firstOrFail();if(!in_array($o->status,['CONFIRMED','PARTIALLY_RECEIVED'],true))throw new \RuntimeException('La orden no admite recepciones.');$o->load('items');return $s->createFromPurchaseOrder($o)->load('items');}),201); }
    public function receiptIndex(Request $r) { $this->permit($r,'view receipts');return response()->json(Receipt::orderByDesc('id')->paginate($this->page($r))); }
    public function receiptShow(Request $r,Receipt $receipt) { $this->permit($r,'view receipts');return response()->json(['data'=>$receipt->load(['items','lots'])]); }
    public function receive(Request $r,Receipt $receipt,ReceiptService $s) {
        $this->permit($r,'receive receipts');$d=$r->validate(['quantities'=>'required|array|min:1','quantities.*'=>'required|numeric|min:0|decimal:0,2','expiry_dates'=>'nullable|array','expiry_dates.*'=>'nullable|date_format:Y-m-d','scan_mode'=>'nullable|boolean','scan_codes'=>'nullable|array','scan_codes.*'=>'nullable|string|max:255']);
        if($r->boolean('scan_mode')){ $receipt->loadMissing('items.product');app(\App\Modules\Warehouse\Services\BarcodeVerification::class)->verify($receipt->items,$d['scan_codes']??[],$d['quantities']); }
        return $this->run(fn()=>$s->receive($receipt,$d['quantities'],$d['expiry_dates']??[])->load(['items','lots']));
    }
    public function outboundIndex(Request $r) { $this->permit($r,'view sales orders');return response()->json(SalesOrder::orderByDesc('id')->paginate($this->page($r))); }
    public function outboundShow(Request $r,SalesOrder $order) {
        $this->permit($r,'view sales orders');
        $allocations=DB::table('lot_allocations as a')->join('lot_balances as b','b.id','=','a.balance_id')->join('stocks as st','st.id','=','b.stock_id')->leftJoin('lots as l','l.id','=','b.lot_id')->where('a.sales_order_id',$order->id)->where('a.reserved','>',0)->select('st.product_id','st.location_id','b.lot_id','l.lot_number','l.expiry_date','a.reserved')->orderBy('st.product_id')->orderBy('st.location_id')->get();
        return response()->json(['data'=>$order->load(['items','shipments']),'allocations'=>$allocations]);
    }
    public function outboundCreate(Request $r) {
        $this->permit($r,'create sales orders');$d=$r->validate(['customer_id'=>['required',Rule::exists('customers','id')->where('status','active')->whereNull('deleted_at')],'warehouse_id'=>['required',Rule::exists('warehouses','id')->where('is_active',true)->whereNull('deleted_at')],'requested_ship_date'=>'required|date','items'=>'required|array|min:1|max:200','items.*.product_id'=>['required',Rule::exists('products','id')->where('is_active',true)->whereNull('deleted_at')],'items.*.quantity'=>'required|numeric|gt:0|max:99999999.99|decimal:0,2']);
        return $this->run(function()use($d,$r){return DB::transaction(function()use($d,$r){$o=SalesOrder::create(['order_number'=>DocumentNumberHelper::generateSalesOrderNumber(),'customer_id'=>$d['customer_id'],'warehouse_id'=>$d['warehouse_id'],'requested_ship_date'=>$d['requested_ship_date'],'status'=>'DRAFT','created_by'=>$r->user()->id]);foreach($d['items'] as $item)$o->items()->create($item+['quantity_reserved'=>0,'quantity_shipped'=>0]);return $o->load('items');});},201);
    }
    public function outboundConfirm(Request $r,SalesOrder $order,SalesOrderService $s) { $this->permit($r,'confirm sales orders');return $this->run(fn()=>$s->confirm($order)); }
    public function outboundCancel(Request $r,SalesOrder $order,SalesOrderService $s) { $this->permit($r,'edit sales orders');return $this->run(fn()=>$s->cancel($order)); }
    public function dispatch(Request $r,SalesOrder $order,SalesOrderService $s) {
        $this->permit($r,'ship shipments');$d=$r->validate(['quantities'=>'required|array|min:1','quantities.*'=>'required|numeric|min:0|decimal:0,2','expected_shipped'=>'required|array|min:1','expected_shipped.*'=>'required|numeric|min:0|decimal:0,2','scan_mode'=>'nullable|boolean','scan_codes'=>'nullable|array','scan_codes.*'=>'nullable|string|max:255']);
        if($r->boolean('scan_mode')){$order->loadMissing('items.product');app(\App\Modules\Warehouse\Services\BarcodeVerification::class)->verify($order->items,$d['scan_codes']??[],$d['quantities']);}
        return $this->run(fn()=>$s->complete($order,$d['quantities'],$d['expected_shipped']));
    }
    public function shipments(Request $r) { $this->permit($r,'view shipments');return response()->json(Shipment::orderByDesc('id')->paginate($this->page($r))); }
    public function shipment(Request $r,Shipment $shipment) { $this->permit($r,'view shipments');return response()->json(['data'=>$shipment->load('items')]); }
    public function attributeValueCreate(Request $r, \App\Modules\Catalog\Models\ProductAttribute $attribute) {
        $this->permit($r,'edit products');$d=$r->validate(['value'=>'required|string|max:255','color_code'=>'nullable|string|max:7']);$value=$attribute->values()->create($d);return response()->json(['data'=>$value],201);
    }
    public function attributeValueUpdate(Request $r, \App\Modules\Catalog\Models\ProductAttribute $attribute, int $value) {
        $this->permit($r,'edit products');$d=$r->validate(['value'=>'sometimes|required|string|max:255','color_code'=>'nullable|string|max:7']);$v=$attribute->values()->findOrFail($value);$v->update($d);return response()->json(['data'=>$v->fresh()]);
    }
    public function attributeValueDelete(Request $r, \App\Modules\Catalog\Models\ProductAttribute $attribute, int $value) {
        $this->permit($r,'edit products');$attribute->values()->findOrFail($value)->delete();return response()->json(['deleted'=>true]);
    }
    public function productTags(Request $r, \App\Modules\Catalog\Models\Product $product) {
        $this->permit($r,'edit products');$d=$r->validate(['tags'=>'present|array|max:200','tags.*'=>'required|integer|distinct|exists:product_tags,id']);$product->tags()->sync($d['tags']);return response()->json(['data'=>$product->load('tags')]);
    }
    public function productAttributes(Request $r, \App\Modules\Catalog\Models\Product $product) {
        $this->permit($r,'edit products');$d=$r->validate(['attributes'=>'present|array|max:200','attributes.*.attribute_id'=>'required|integer|distinct|exists:product_attributes,id','attributes.*.value_id'=>'required|integer|exists:product_attribute_values,id']);$pairs=[];
        foreach($d['attributes'] as $x) { if(!\App\Modules\Catalog\Models\ProductAttributeValue::whereKey($x['value_id'])->where('attribute_id',$x['attribute_id'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['attributes'=>'El valor no pertenece al atributo.']);$pairs[$x['attribute_id']]=['attribute_value_id'=>$x['value_id']]; }
        $product->attributes()->sync($pairs);return response()->json(['data'=>$product->load('attributes')]);
    }
    public function revokeToken(Request $r) { $r->user()->currentAccessToken()->delete();return response()->json(['revoked'=>true]); }
    public function counts(Request $r,Stock $stock) {
        $this->permit($r,'view stock');return response()->json(DB::table('stock_counts')->where('stock_id',$stock->id)->orderByDesc('id')->paginate($this->page($r)));
    }
    public function lotMovements(Request $r,Lot $lot) {
        $this->permit($r,'view stock');$this->permit($r,'view purchase orders');
        return response()->json(DB::table('lot_movement_lines as ml')->join('lot_balances as b','b.id','=','ml.balance_id')->join('stock_movements as m','m.id','=','ml.movement_id')->where('b.lot_id',$lot->id)->select('m.id','m.type','m.product_id','m.from_location_id','m.to_location_id','m.reference_type','m.reference_id','m.created_at','ml.quantity')->orderByDesc('m.id')->paginate($this->page($r)));
    }
}
