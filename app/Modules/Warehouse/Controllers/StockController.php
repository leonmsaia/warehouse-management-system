<?php

namespace App\Modules\Warehouse\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Warehouse\Models\Stock;
use App\Modules\Catalog\Models\Product;
use App\Modules\Warehouse\Models\Warehouse;
use App\Modules\Warehouse\Models\Location;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StockController extends Controller
{


    public function createMovement(): View
    {
        abort_unless(auth()->user()->can('adjust stock') || auth()->user()->can('transfer stock'), 403);
        $products = Product::where('is_active', true)->where('track_inventory', true)->orderBy('name')->get();
        $locations = Location::with('warehouse')->where('status', 'active')->orderBy('code')->get();
        return view('warehouse.stock.movement', compact('products', 'locations'));
    }

    public function storeMovement(Request $request, \App\Modules\Warehouse\Services\InventoryService $inventory)
    {
        $data = $request->validate([
            'type' => ['required', \Illuminate\Validation\Rule::in(['ADJUSTMENT_IN', 'ADJUSTMENT_OUT', 'TRANSFER'])],
            'product_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('products', 'id')->where('is_active', true)->where('track_inventory', true)],
            'location_id' => ['required', 'integer', \Illuminate\Validation\Rule::exists('locations', 'id')->where('status', 'active')],
            'to_location_id' => ['required_if:type,TRANSFER', 'nullable', 'integer', 'different:location_id', \Illuminate\Validation\Rule::exists('locations', 'id')->where('status', 'active')],
            'quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999.99', 'decimal:0,2'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);
        $this->authorize($data['type'] === 'TRANSFER' ? 'transfer stock' : 'adjust stock');
        $product = Product::findOrFail($data['product_id']);
        $location = Location::findOrFail($data['location_id']);
        try {
            if ($data['type'] === 'TRANSFER') {
                $inventory->transferStock($product, $location, Location::findOrFail($data['to_location_id']), (float) $data['quantity'], null, $data['reason']);
            } else {
                $inventory->adjustStock($product, $location, (float) $data['quantity'], $data['type'], null, $data['reason']);
            }
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['quantity' => $e->getMessage()]);
        }
        return redirect()->route('stock.index')->with('success', 'Movimiento registrado.');
    }

    public function count(Request $request, Stock $stock, \App\Modules\Warehouse\Services\InventoryService $inventory)
    {
        $this->authorize('adjust stock');
        $data = $request->validate([
            'expected' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'expected_reserved' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'expected_movement' => ['required', 'integer', 'min:0'],
            'counted' => ['required', 'numeric', 'min:0', 'max:9999999999.99', 'decimal:0,2'],
            'reason' => ['required', 'string', 'min:3', 'max:200'],
        ]);
        try {
            $inventory->countStock($stock, (float) $data['expected'], (float) $data['expected_reserved'], (float) $data['counted'], $data['reason'], (int) $data['expected_movement']);
        } catch (\RuntimeException $e) {
            return back()->withErrors(['counted' => $e->getMessage()]);
        }
        return redirect()->route('stock.show', $stock)->with('success', 'Conteo registrado.');
    }

    public function scan(Request $request)
    {
        $this->authorize('view stock');
        $data = $request->validate(['barcode' => ['required', 'string', 'max:255']]);
        $product = Product::where('barcode', trim($data['barcode']))->first();
        if (!$product) return redirect()->route('stock.index')->with('error', 'No se encontró un producto con ese código de barras.');
        return redirect()->route('stock.index', ['product_id' => $product->id]);
    }

    public function index(Request $request): View
    {
        $this->authorize('view stock');

        $balances = \Illuminate\Support\Facades\DB::table('lot_balances as b')
            ->leftJoin('lots as l', 'l.id', '=', 'b.lot_id')
            ->select('b.stock_id')
            ->selectRaw('SUM(CASE WHEN l.expiry_date < ? THEN b.on_hand ELSE 0 END) AS expired_quantity', [now()->toDateString()])
            ->selectRaw('SUM(CASE WHEN l.expiry_date IS NULL OR l.expiry_date >= ? THEN b.on_hand - b.reserved ELSE 0 END) AS eligible_quantity', [now()->toDateString()])
            ->groupBy('b.stock_id');
        $query = Stock::with(['product', 'location.warehouse'])
            ->leftJoinSub($balances, 'balances', 'balances.stock_id', '=', 'stocks.id')
            ->select('stocks.*')->selectRaw('COALESCE(balances.expired_quantity, 0) as expired_quantity, COALESCE(balances.eligible_quantity, 0) as eligible_quantity');

        if ($request->has('warehouse_id')) {
            $warehouse = Warehouse::find($request->warehouse_id);
            if ($warehouse) {
                $locationIds = $warehouse->locations->pluck('id');
                $query->whereIn('location_id', $locationIds);
            }
        }

        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('sku', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }

        $stocks = $query->paginate(50);

        $warehouses = Warehouse::all();
        $expiring = \Illuminate\Support\Facades\DB::table('lot_balances')
            ->join('lots', 'lots.id', '=', 'lot_balances.lot_id')
            ->join('stocks', 'stocks.id', '=', 'lot_balances.stock_id')
            ->join('products', 'products.id', '=', 'stocks.product_id')
            ->join('locations', 'locations.id', '=', 'stocks.location_id')
            ->where('lot_balances.on_hand', '>', 0)->whereNotNull('lots.expiry_date')
            ->whereDate('lots.expiry_date', '<=', now()->addDays(30)->toDateString())
            ->orderBy('lots.expiry_date')->select('lots.lot_number', 'lots.expiry_date', 'products.name as product_name', 'locations.code as location_code', 'lot_balances.on_hand')->limit(50)->get();

        return view('warehouse.stock.index', compact('stocks', 'warehouses', 'expiring'));
    }

    public function show(Stock $stock): View
    {
        $this->authorize('view stock');

        $stock->load(['product', 'location.warehouse']);
        $amounts = \Illuminate\Support\Facades\DB::table('lot_balances as b')->leftJoin('lots as l', 'l.id', '=', 'b.lot_id')->where('b.stock_id', $stock->id)
            ->selectRaw('COALESCE(SUM(CASE WHEN l.expiry_date < ? THEN b.on_hand ELSE 0 END), 0) as expired_quantity', [now()->toDateString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN l.expiry_date IS NULL OR l.expiry_date >= ? THEN b.on_hand - b.reserved ELSE 0 END), 0) as eligible_quantity', [now()->toDateString()])->first();
        $stock->expired_quantity = $amounts->expired_quantity;
        $stock->eligible_quantity = $amounts->eligible_quantity;
        
        // Load movements manually to ensure location_id is available
        $movements = \App\Modules\Warehouse\Models\StockMovement::where('product_id', $stock->product_id)
            ->where(function ($query) use ($stock) {
                $query->where('from_location_id', $stock->location_id)
                      ->orWhere('to_location_id', $stock->location_id);
            })
            ->with(['fromLocation', 'toLocation', 'user'])
            ->latest()
            ->limit(20)
            ->get();
        
        $stock->setRelation('movements', $movements);
        $lastMovementId = (int) \App\Modules\Warehouse\Models\StockMovement::where('product_id', $stock->product_id)->where(function ($q) use ($stock) { $q->where('from_location_id', $stock->location_id)->orWhere('to_location_id', $stock->location_id); })->max('id');
        $counts = \Illuminate\Support\Facades\DB::table('stock_counts')->leftJoin('users', 'users.id', '=', 'stock_counts.user_id')->where('stock_counts.stock_id', $stock->id)->orderByDesc('stock_counts.id')->limit(10)->select('stock_counts.*', 'users.name as user_name')->get();

        return view('warehouse.stock.show', compact('stock', 'lastMovementId', 'counts'));
    }
}

