<?php
namespace App\Http\Controllers\Warehouse;
use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Warehouse\Services\PickingService;
use Illuminate\Http\Request;
class PickingController extends Controller {
 public function show(SalesOrder $salesOrder,PickingService $service) {
  $this->authorize('view sales orders');abort_unless(in_array($salesOrder->status,['CONFIRMED','PARTIALLY_SHIPPED']),404);
  return view('sales.orders.picking',['order'=>$salesOrder,'stagingLocations'=>\App\Modules\Warehouse\Models\Location::where('warehouse_id',$salesOrder->warehouse_id)->where('type','shipping')->where('status','active')->orderBy('code')->get()]+$service->state($salesOrder->id));
 }
 public function claim(Request $r,SalesOrder $salesOrder,PickingService $service) {
  $this->authorize('ship shipments');$service->claim($salesOrder->id,$r->user()->id);return back()->with('success','Preparación asignada.');
 }
 public function release(Request $r,SalesOrder $salesOrder,PickingService $service) {
  $this->authorize('ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0']);$service->release($salesOrder->id,$r->user()->id,$d['revision']);return back()->with('success','Preparación liberada.');
 }
 public function update(Request $r,SalesOrder $salesOrder,PickingService $service) {
  $this->authorize('ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0','allocation_id'=>'required|integer|min:1','location'=>'required|string|max:255','product'=>'required|string|max:255','lot'=>'nullable|string|max:255','quantity'=>'required|numeric|min:0|decimal:0,2','note'=>'nullable|string|max:255']);
  $service->update($salesOrder->id,$r->user()->id,$d['revision'],$d['allocation_id'],$d['location'],$d['product'],$d['lot']??null,$d['quantity'],$d['note']??null);return back()->with('success','Avance guardado.');
 }
 public function scan(Request $r,SalesOrder $salesOrder,PickingService $service) {
  $this->authorize('ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0','allocation_id'=>'required|integer|min:1','location'=>'required|string|max:255','product'=>'required|string|max:255','lot'=>'nullable|string|max:255']);
  $state=$service->scan($salesOrder->id,$r->user()->id,$d['revision'],$d['allocation_id'],$d['location'],$d['product'],$d['lot']??null);
  return $r->expectsJson() ? response()->json($state) : back()->with('success','Unidad contada.');
 }
 public function stage(Request $r,SalesOrder $salesOrder,PickingService $service) {
  $this->authorize('ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0','allocation_id'=>'required|integer|min:1','destination_id'=>'required|integer|min:1','quantity'=>'required|numeric|gt:0|decimal:0,2']);
  $service->stage($salesOrder->id,$r->user()->id,$d['revision'],$d['allocation_id'],$d['destination_id'],$d['quantity']);return back()->with('success','Stock trasladado a la ubicación de despacho.');
 }

}
