<?php

namespace App\Modules\Purchases\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Models\PurchaseOrder;
use App\Modules\Purchases\Models\PurchaseOrderItem;
use App\Modules\Purchases\Services\PurchaseOrderService;
use App\Modules\Partners\Models\Supplier;
use App\Modules\Warehouse\Models\Warehouse;
use App\Modules\Catalog\Models\Product;
use App\Helpers\DocumentNumberHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class PurchaseOrderController extends Controller
{
    public function __construct(
        private PurchaseOrderService $purchaseOrderService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view purchase orders');

        $query = PurchaseOrder::with(['supplier', 'warehouse']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('po_number', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate(20);

        return view('purchases.orders.index', compact('orders'));
    }

    public function create(): View
    {
        $this->authorize('create purchase orders');

        $suppliers = Supplier::where('status', 'active')->get();
        $warehouses = Warehouse::with('locations')->get();
        $products = Product::where('is_active', true)->get();

        return view('purchases.orders.create', compact('suppliers', 'warehouses', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create purchase orders');

        $validated = $request->validate([
            'supplier_id' => 'required|exists:suppliers,id',
            'warehouse_id' => 'required|exists:warehouses,id',
            'expected_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.location_id' => 'required|exists:locations,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ], [
            'items.*.location_id.required' => __('warehouse.location_required'),
            'items.*.location_id.exists' => __('warehouse.location_invalid'),
        ]);

        $order = PurchaseOrder::create([
            'po_number' => DocumentNumberHelper::generatePurchaseOrderNumber(),
            'supplier_id' => $validated['supplier_id'],
            'warehouse_id' => $validated['warehouse_id'],
            'expected_date' => $validated['expected_date'],
            'status' => 'DRAFT',
            'created_by' => auth()->id(),
        ]);

        foreach ($validated['items'] as $item) {
            if (!isset($item['location_id']) || empty($item['location_id'])) {
                throw new \Exception("Location ID is required for all items");
            }


            PurchaseOrderItem::create([
                'purchase_order_id' => $order->id,
                'product_id' => $item['product_id'],
                'location_id' => $item['location_id'],
                'quantity' => $item['quantity'],
                'quantity_received' => 0,
            ]);
        }

        return redirect()->route('purchases.orders.show', $order)
            ->with('success', __('purchases.created_successfully'));
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        $this->authorize('view purchase orders');

        $purchaseOrder->load(['supplier', 'warehouse', 'items.product', 'items.location', 'receipts', 'lots']);

        return view('purchases.orders.show', compact('purchaseOrder'));
    }

    public function confirm(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('confirm purchase orders');

        try {
            $this->purchaseOrderService->confirm($purchaseOrder);

            return redirect()->route('purchases.orders.show', $purchaseOrder)
                ->with('success', __('purchases.confirmed_successfully'));
        } catch (\Exception $e) {
            return redirect()->route('purchases.orders.show', $purchaseOrder)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Create a receipt from purchase order
     */
    public function createReceipt(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('create receipts');

        if (!in_array($purchaseOrder->status, ['CONFIRMED', 'PARTIALLY_RECEIVED'])) {
            return redirect()->route('purchases.orders.show', $purchaseOrder)
                ->with('error', __('purchases.only_confirmed_can_create_receipt'));
        }

        try {
            $receiptService = app(\App\Modules\Purchases\Services\ReceiptService::class);
            $receipt = $receiptService->createFromPurchaseOrder($purchaseOrder);

            return redirect()->route('purchases.receipts.show', $receipt)
                ->with('success', __('purchases.receipt_created_successfully'));
        } catch (\Exception $e) {
            return redirect()->route('purchases.orders.show', $purchaseOrder)
                ->with('error', $e->getMessage());
        }
    }


    public function cancel(PurchaseOrder $purchaseOrder): RedirectResponse
    {
        $this->authorize('edit purchase orders');

        try {
            $this->purchaseOrderService->cancel($purchaseOrder);

            return redirect()->route('purchases.orders.show', $purchaseOrder)
                ->with('success', 'Purchase order cancelled.');
        } catch (\Exception $e) {
            return redirect()->route('purchases.orders.show', $purchaseOrder)
                ->with('error', $e->getMessage());
        }
    }
}

