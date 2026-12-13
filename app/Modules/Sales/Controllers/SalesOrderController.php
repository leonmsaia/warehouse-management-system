<?php

namespace App\Modules\Sales\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\SalesOrder;
use App\Modules\Sales\Models\SalesOrderItem;
use App\Modules\Sales\Services\SalesOrderService;
use App\Modules\Partners\Models\Customer;
use App\Modules\Warehouse\Models\Warehouse;
use App\Modules\Catalog\Models\Product;
use App\Helpers\DocumentNumberHelper;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class SalesOrderController extends Controller
{
    public function __construct(
        private SalesOrderService $salesOrderService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view sales orders');

        $query = SalesOrder::with(['customer', 'warehouse']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhereHas('customer', function ($q) use ($search) {
                      $q->where('name', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->latest()->paginate(20);

        return view('sales.orders.index', compact('orders'));
    }

    public function create(): View
    {
        $this->authorize('create sales orders');

        $customers = Customer::where('status', 'active')->get();
        $warehouses = Warehouse::all();
        $products = Product::where('is_active', true)->get();

        return view('sales.orders.create', compact('customers', 'warehouses', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create sales orders');

        // Determine if creating new customer
        $createNewCustomer = $request->has('create_new_customer') && $request->create_new_customer == '1';

        if ($createNewCustomer) {
            $validated = $request->validate([
                'customer_name' => 'required|string|max:255',
                'customer_email' => 'nullable|email|max:255',
                'customer_phone' => 'nullable|string|max:50',
                'customer_tax_id' => 'nullable|string|max:50',
                'warehouse_id' => 'required|exists:warehouses,id',
                'requested_ship_date' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
            ]);

            // Create new customer
            $customer = Customer::create([
                'code' => $this->generateCustomerCode(),
                'name' => $validated['customer_name'],
                'legal_name' => $validated['customer_name'],
                'email' => $validated['customer_email'] ?? null,
                'phone' => $validated['customer_phone'] ?? null,
                'tax_id' => $validated['customer_tax_id'] ?? null,
                'status' => 'active',
            ]);

            $customerId = $customer->id;
        } else {
            $validated = $request->validate([
                'customer_id' => 'required|exists:customers,id',
                'warehouse_id' => 'required|exists:warehouses,id',
                'requested_ship_date' => 'required|date',
                'items' => 'required|array|min:1',
                'items.*.product_id' => 'required|exists:products,id',
                'items.*.quantity' => 'required|numeric|min:0.01',
            ]);

            $customerId = $validated['customer_id'];
        }

        $order = SalesOrder::create([
            'order_number' => DocumentNumberHelper::generateSalesOrderNumber(),
            'customer_id' => $customerId,
            'warehouse_id' => $validated['warehouse_id'],
            'requested_ship_date' => $validated['requested_ship_date'],
            'status' => 'DRAFT',
            'created_by' => auth()->id(),
        ]);

        foreach ($validated['items'] as $item) {

            SalesOrderItem::create([
                'order_id' => $order->id,
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'quantity_shipped' => 0,
                'quantity_reserved' => 0,
            ]);
        }

        $message = __('sales.created_successfully');
        if ($createNewCustomer) {
            $message .= ' ' . __('sales.customer_created_successfully');
        }

        return redirect()->route('sales.orders.show', $order)
            ->with('success', $message);
    }

    /**
     * Generate unique customer code
     */
    private function generateCustomerCode(): string
    {
        // Use same format as CustomerController
        $code = 'CUS-' . str_pad(Customer::max('id') + 1, 6, '0', STR_PAD_LEFT);
        
        // Ensure uniqueness
        while (Customer::where('code', $code)->exists()) {
            $code = 'CUS-' . str_pad(Customer::max('id') + 1, 6, '0', STR_PAD_LEFT);
        }
        
        return $code;
    }

    public function show(SalesOrder $salesOrder): View
    {
        $this->authorize('view sales orders');

        $salesOrder->load(['customer', 'warehouse', 'items.product', 'shipments']);

        $preparedByProduct = app(\App\Modules\Warehouse\Services\PickingService::class)->lines($salesOrder->id)
            ->groupBy('product_id')->map(fn($rows) => $rows->sum(fn($row) => min((float)($row->picked ?? 0), (float)$row->reserved)))->all();
        $readyToShip = [];
        foreach ($salesOrder->items as $item) {
            if (!$item->product->track_inventory) { $readyToShip[$item->id] = max(0, (float)$item->quantity - (float)$item->quantity_shipped); continue; }
            $ready = min((float)$item->quantity_reserved, $preparedByProduct[$item->product_id] ?? 0);
            $readyToShip[$item->id] = $ready;
            $preparedByProduct[$item->product_id] = max(0, ($preparedByProduct[$item->product_id] ?? 0) - $ready);
        }
        return view('sales.orders.show', compact('salesOrder', 'readyToShip'));
    }

    public function confirm(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorize('confirm sales orders');

        try {
            $this->salesOrderService->confirm($salesOrder);

            return redirect()->route('sales.orders.show', $salesOrder)
                ->with('success', 'Sales order confirmed and stock reserved.');
        } catch (\Exception $e) {
            return redirect()->route('sales.orders.show', $salesOrder)
                ->with('error', $e->getMessage());
        }
    }

    public function cancel(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorize('edit sales orders');

        try {
            $this->salesOrderService->cancel($salesOrder);

            return redirect()->route('sales.orders.show', $salesOrder)
                ->with('success', __('sales.cancelled_successfully'));
        } catch (\Exception $e) {
            return redirect()->route('sales.orders.show', $salesOrder)
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Complete a confirmed sales order (mark as shipped)
     */
    public function complete(Request $request, SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorize('ship shipments');
        $data = $request->validate(['scan_mode' => ['nullable', 'boolean'], 'scan_codes' => ['nullable', 'array'], 'scan_codes.*' => ['nullable', 'string', 'max:255'], 'quantities' => ['sometimes', 'required', 'array', 'min:1'], 'quantities.*' => ['required', 'numeric', 'min:0', 'decimal:0,2'], 'expected_shipped' => ['required_with:quantities', 'array'], 'expected_shipped.*' => ['required', 'numeric', 'min:0', 'decimal:0,2']]);
        if ($request->boolean('scan_mode')) {
            $salesOrder->loadMissing('items.product');
            app(\App\Modules\Warehouse\Services\BarcodeVerification::class)->verify($salesOrder->items, $data['scan_codes'] ?? [], $data['quantities'] ?? null);
        }

        try {
            $this->salesOrderService->complete($salesOrder, $data['quantities'] ?? null, $data['expected_shipped'] ?? null);

            return redirect()->route('sales.orders.show', $salesOrder)
                ->with('success', 'Despacho registrado.');
        } catch (\Exception $e) {
            return redirect()->route('sales.orders.show', $salesOrder)
                ->with('error', $e->getMessage())->withInput();
        }
    }

    /**
     * Delete a draft sales order
     */
    public function destroy(SalesOrder $salesOrder): RedirectResponse
    {
        $this->authorize('delete sales orders');

        if ($salesOrder->status !== 'DRAFT') {
            return redirect()->route('sales.orders.index')
                ->with('error', __('sales.only_draft_can_be_deleted'));
        }

        try {
            $salesOrder->delete();

            return redirect()->route('sales.orders.index')
                ->with('success', __('sales.deleted_successfully'));
        } catch (\Exception $e) {
            return redirect()->route('sales.orders.index')
                ->with('error', $e->getMessage());
        }
    }
}

