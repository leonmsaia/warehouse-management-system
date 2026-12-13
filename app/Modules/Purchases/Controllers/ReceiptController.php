<?php

namespace App\Modules\Purchases\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Purchases\Models\Receipt;
use App\Modules\Purchases\Services\ReceiptService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class ReceiptController extends Controller
{
    public function __construct(
        private ReceiptService $receiptService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('view receipts');

        $query = Receipt::with(['purchaseOrder.supplier', 'warehouse']);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('receipt_number', 'like', "%{$search}%")
                  ->orWhereHas('purchaseOrder', function ($q) use ($search) {
                      $q->where('po_number', 'like', "%{$search}%");
                  });
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $receipts = $query->latest()->paginate(20);

        return view('purchases.receipts.index', compact('receipts'));
    }

    public function show(Receipt $receipt): View
    {
        $this->authorize('view receipts');

        $receipt->load(['purchaseOrder.supplier', 'warehouse', 'items.product', 'items.location', 'lots.product']);

        return view('purchases.receipts.show', compact('receipt'));
    }

    public function receive(Request $request, Receipt $receipt): RedirectResponse
    {
        $this->authorize('receive receipts');

        $data = $request->validate([
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'expiry_dates' => ['nullable', 'array'],
            'expiry_dates.*' => ['nullable', 'date_format:Y-m-d'],
            'scan_mode' => ['nullable', 'boolean'],
            'scan_codes' => ['nullable', 'array'],
            'scan_codes.*' => ['nullable', 'string', 'max:255'],
        ]);

        if ($request->boolean('scan_mode')) {
            $receipt->loadMissing('items.product');
            app(\App\Modules\Warehouse\Services\BarcodeVerification::class)->verify($receipt->items, $data['scan_codes'] ?? [], $data['quantities']);
        }

        try {
            $this->receiptService->receive($receipt, $data['quantities'], $data['expiry_dates'] ?? []);

            return redirect()->route('purchases.receipts.show', $receipt)
                ->with('success', __('purchases.receipt_received_successfully'));
        } catch (\RuntimeException $e) {
            return redirect()->route('purchases.receipts.show', $receipt)
                ->with('error', $e->getMessage())->withInput();
        }
    }

}

