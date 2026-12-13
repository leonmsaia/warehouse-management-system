<?php
namespace App\Http\Controllers\Warehouse;
use App\Http\Controllers\Controller;
use App\Modules\Warehouse\Models\Warehouse;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Purchases\Models\{PurchaseOrder,Receipt};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $data=$request->validate(['warehouse_id'=>'nullable|integer|exists:warehouses,id']);
        $warehouseId=$data['warehouse_id']??null;
        $user=$request->user();
        $warehouses=$user->can('view warehouses')?Warehouse::orderBy('name')->get():collect();
        if (!$user->can('view warehouses')) $warehouseId=null;
        $summary=[];
        if($user->can('view sales orders')) $summary['outbound']=SalesOrder::whereIn('status',['CONFIRMED','PARTIALLY_SHIPPED'])->when($warehouseId,fn($q)=>$q->where('warehouse_id',$warehouseId))->count();
        if($user->can('view purchase orders')) {
            $q=PurchaseOrder::whereIn('status',['CONFIRMED','PARTIALLY_RECEIVED'])->when($warehouseId,fn($q)=>$q->where('warehouse_id',$warehouseId));
            $summary['inbound']=(clone $q)->count();
            $summary['overdue']=(clone $q)->whereDate('expected_date','<',today())->count();
        }
        if($user->can('view receipts')) $summary['receipts']=Receipt::where('status','DRAFT')->when($warehouseId,fn($q)=>$q->where('warehouse_id',$warehouseId))->count();
        $expiring=collect(); $lowStock=collect();
        if($user->can('view stock')) {
            $expiring=DB::table('lot_balances as b')->join('lots as l','l.id','=','b.lot_id')->join('stocks as s','s.id','=','b.stock_id')->join('locations as loc','loc.id','=','s.location_id')->join('products as p','p.id','=','s.product_id')->where('b.on_hand','>',0)->whereNotNull('l.expiry_date')->whereDate('l.expiry_date','<=',today()->addDays(30))->when($warehouseId,fn($q)=>$q->where('loc.warehouse_id',$warehouseId))->select('s.id as stock_id','p.name','p.sku','loc.code as location','l.lot_number','l.expiry_date','b.on_hand')->orderBy('l.expiry_date')->limit(10)->get();
            if ($user->can('view products')) {
                $available=DB::table('stocks as s')->join('locations as loc','loc.id','=','s.location_id')->join('lot_balances as b','b.stock_id','=','s.id')->leftJoin('lots as l','l.id','=','b.lot_id')->where('loc.status','active')->when($warehouseId,fn($q)=>$q->where('loc.warehouse_id',$warehouseId))->select('s.product_id')->selectRaw('SUM(CASE WHEN l.expiry_date IS NULL OR l.expiry_date >= ? THEN b.on_hand-b.reserved ELSE 0 END) AS eligible',[today()->toDateString()])->groupBy('s.product_id');
                $lowStock=DB::table('products as p')->leftJoinSub($available,'a','a.product_id','=','p.id')->whereNull('p.deleted_at')->where('p.is_active',true)->where('p.track_inventory',true)->where('p.min_stock','>',0)->whereRaw('COALESCE(a.eligible, 0) <= p.min_stock')->select('p.id','p.sku','p.name','p.min_stock')->selectRaw('COALESCE(a.eligible,0) as eligible')->orderBy('eligible')->orderBy('p.name')->limit(10)->get();
            }
        }
        return view('dashboard',compact('warehouses','warehouseId','summary','expiring','lowStock'));
    }
}
