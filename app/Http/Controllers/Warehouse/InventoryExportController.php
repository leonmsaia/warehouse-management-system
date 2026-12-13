<?php
namespace App\Http\Controllers\Warehouse;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryExportController extends Controller
{
    private function safe($value): string
    {
        $value=(string)($value ?? '');
        return preg_match('/^[\\s\\x00-\\x1F]*[=+\\-@]/u',$value) ? "'".$value : $value;
    }
    private function csv(string $name, array $columns, $rows, \Closure $format)
    {
        return response()->streamDownload(function () use ($columns,$rows,$format) {
            $out=fopen('php://output','w');fwrite($out,"\xEF\xBB\xBF");fputcsv($out,$columns,';', '"', '');
            foreach($rows->cursor() as $row) fputcsv($out,$format($row),';','"','');
            fclose($out);
        },$name,['Content-Type'=>'text/csv; charset=UTF-8','X-Content-Type-Options'=>'nosniff']);
    }
    public function stock(Request $request)
    {
        $this->authorize('view stock');
        $data=$request->validate(['warehouse_id'=>'nullable|integer|exists:warehouses,id','product_id'=>'nullable|integer|exists:products,id','search'=>'nullable|string|max:255']);
        $balances=DB::table('lot_balances as b')->leftJoin('lots as l','l.id','=','b.lot_id')->select('b.stock_id')->selectRaw('SUM(CASE WHEN l.expiry_date < ? THEN b.on_hand ELSE 0 END) as expired',[today()->toDateString()])->selectRaw('SUM(CASE WHEN l.expiry_date IS NULL OR l.expiry_date >= ? THEN b.on_hand-b.reserved ELSE 0 END) as eligible',[today()->toDateString()])->groupBy('b.stock_id');
        $rows=DB::table('stocks as s')->join('products as p','p.id','=','s.product_id')->join('locations as l','l.id','=','s.location_id')->join('warehouses as w','w.id','=','l.warehouse_id')->leftJoinSub($balances,'b','b.stock_id','=','s.id')->when($data['warehouse_id']??null,fn($q,$id)=>$q->where('w.id',$id))->when($data['product_id']??null,fn($q,$id)=>$q->where('p.id',$id))->when($data['search']??null,fn($q,$term)=>$q->where(fn($q)=>$q->where('p.sku','like',"%{$term}%")->orWhere('p.name','like',"%{$term}%")->orWhere('p.barcode','like',"%{$term}%")))->select('p.sku','p.name','w.name as warehouse','l.code as location','s.qty_on_hand','s.qty_reserved')->selectRaw('COALESCE(b.expired,0) as expired, CASE WHEN l.status = ? THEN COALESCE(b.eligible,0) ELSE 0 END as eligible',['active'])->orderBy('s.id');
        return $this->csv('stock-wms.csv',['SKU','Producto','Depósito','Ubicación','Existencia','Reservado','Vencido','Habilitado'], $rows,fn($x)=>[$this->safe($x->sku),$this->safe($x->name),$this->safe($x->warehouse),$this->safe($x->location),$x->qty_on_hand,$x->qty_reserved,$x->expired,$x->eligible]);
    }
    public function movements(Request $request)
    {
        $this->authorize('view stock');$data=$request->validate(['warehouse_id'=>'nullable|integer|exists:warehouses,id','product_id'=>'nullable|integer|exists:products,id','from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d']);
        if(isset($data['from'],$data['to']) && $data['from']>$data['to']) throw \Illuminate\Validation\ValidationException::withMessages(['to'=>'La fecha final debe ser posterior a la inicial.']);
        $rows=DB::table('stock_movements as m')->join('products as p','p.id','=','m.product_id')->leftJoin('locations as a','a.id','=','m.from_location_id')->leftJoin('locations as b','b.id','=','m.to_location_id')->leftJoin('users as u','u.id','=','m.user_id')->when($data['warehouse_id']??null,fn($q,$id)=>$q->where(fn($q)=>$q->where('a.warehouse_id',$id)->orWhere('b.warehouse_id',$id)))->when($data['product_id']??null,fn($q,$id)=>$q->where('p.id',$id))->when($data['from']??null,fn($q,$date)=>$q->where('m.created_at','>=',$date.' 00:00:00'))->when($data['to']??null,fn($q,$date)=>$q->where('m.created_at','<',\Carbon\Carbon::parse($date)->addDay()->toDateString().' 00:00:00'))->select('m.id','m.created_at','m.type','p.sku','p.name','a.code as origin','b.code as destination','m.quantity','u.name as actor','m.notes')->orderBy('m.id');
        return $this->csv('movimientos-wms.csv',['ID','Fecha','Tipo','SKU','Producto','Origen','Destino','Cantidad','Usuario','Motivo'], $rows,fn($x)=>[$x->id,$x->created_at,$this->safe($x->type),$this->safe($x->sku),$this->safe($x->name),$this->safe($x->origin),$this->safe($x->destination),$x->quantity,$this->safe($x->actor),$this->safe($x->notes)]);
    }
}
