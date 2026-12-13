<?php

namespace App\Modules\Partners\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Partners\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class CustomerController extends Controller
{

    public function index(Request $request): View
    {
        $this->authorize('view customers');

        $query = Customer::query();

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('legal_name', 'like', "%{$search}%")
                  ->orWhere('tax_id', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $customers = $query->paginate(20);

        return view('partners.customers.index', compact('customers'));
    }

    public function create(): View
    {
        $this->authorize('create customers');

        return view('partners.customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create customers');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'shipping_address' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);


        // Generate unique code
        $code = 'CUS-' . str_pad(Customer::max('id') + 1, 6, '0', STR_PAD_LEFT);
        $validated['code'] = $code;

        Customer::create($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer created successfully.');
    }

    public function show(Customer $customer): View
    {
        $this->authorize('view customers');

        return view('partners.customers.show', compact('customer'));
    }

    public function edit(Customer $customer): View
    {
        $this->authorize('edit customers');

        return view('partners.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $this->authorize('edit customers');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'legal_name' => 'nullable|string|max:255',
            'tax_id' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'shipping_address' => 'nullable|string',
            'status' => 'required|in:active,inactive',
        ]);


        $customer->update($validated);

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        $this->authorize('delete customers');

        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }
}

