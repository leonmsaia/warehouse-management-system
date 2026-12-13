<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Warehouse\Services\PickingService;
use Illuminate\Http\Request;
class PickingController extends Controller {
 private function permit(Request $r,string $ability):void {abort_unless($r->user()->can($ability) && $r->user()->tokenCan($ability),403);}
 public function show(Request $r,SalesOrder $order,PickingService $s) {$this->permit($r,'view sales orders');return response()->json($s->state($order->id));}
 public function claim(Request $r,SalesOrder $order,PickingService $s) {$this->permit($r,'ship shipments');return response()->json($s->claim($order->id,$r->user()->id));}
 public function release(Request $r,SalesOrder $order,PickingService $s) {$this->permit($r,'ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0']);return response()->json($s->release($order->id,$r->user()->id,$d['revision']));}
 public function update(Request $r,SalesOrder $order,PickingService $s) {$this->permit($r,'ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0','allocation_id'=>'required|integer|min:1','location'=>'required|string|max:255','product'=>'required|string|max:255','lot'=>'nullable|string|max:255','quantity'=>'required|numeric|min:0|decimal:0,2','note'=>'nullable|string|max:255']);return response()->json($s->update($order->id,$r->user()->id,$d['revision'],$d['allocation_id'],$d['location'],$d['product'],$d['lot']??null,$d['quantity'],$d['note']??null));}
 public function scan(Request $r,SalesOrder $order,PickingService $s) {$this->permit($r,'ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0','allocation_id'=>'required|integer|min:1','location'=>'required|string|max:255','product'=>'required|string|max:255','lot'=>'nullable|string|max:255']);return response()->json($s->scan($order->id,$r->user()->id,$d['revision'],$d['allocation_id'],$d['location'],$d['product'],$d['lot']??null));}
 public function stage(Request $r,SalesOrder $order,PickingService $s) {$this->permit($r,'ship shipments');$d=$r->validate(['revision'=>'required|integer|min:0','allocation_id'=>'required|integer|min:1','destination_id'=>'required|integer|min:1','quantity'=>'required|numeric|gt:0|decimal:0,2']);return response()->json($s->stage($order->id,$r->user()->id,$d['revision'],$d['allocation_id'],$d['destination_id'],$d['quantity']));}

}
