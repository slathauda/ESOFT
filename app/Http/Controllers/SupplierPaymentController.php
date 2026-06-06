<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Supplier;
use App\Models\Bank;
use App\Models\SupplierPayable;
use App\Models\SupplierPayment;
use Illuminate\Support\Facades\DB;

class SupplierPaymentController extends Controller
{
    public function index(Request $request)
    {
        $supplierId = $request->get('supplier_id');

        $query = SupplierPayment::with(['supplier', 'bank'])
            ->orderBy('payment_date', 'desc')
            ->orderBy('id', 'desc');

        if ($supplierId) {
            $query->where('supplier_id', $supplierId);
        }

        $payments = $query->paginate(15)->withQueryString();

        // Per-supplier outstanding or global totals
        $totalPayables  = SupplierPayable::when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))->sum('amount');
        $totalPaid      = SupplierPayment::when($supplierId, fn ($q) => $q->where('supplier_id', $supplierId))->sum('amount');
        $outstanding    = $totalPayables - $totalPaid;

        $suppliers = Supplier::orderBy('name')->get();
        $selectedSupplier = $supplierId ? Supplier::find($supplierId) : null;

        return view('supplier-payments.index', compact(
            'payments',
            'suppliers',
            'selectedSupplier',
            'totalPayables',
            'totalPaid',
            'outstanding',
            'supplierId'
        ));
    }

    public function create(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $banks     = Bank::orderBy('name')->get();

        // Pre-select supplier if passed via query string
        $selectedSupplierId = $request->get('supplier_id');

        // Outstanding for selected supplier (for UI hint)
        $outstanding = null;
        if ($selectedSupplierId) {
            $payables = SupplierPayable::where('supplier_id', $selectedSupplierId)->sum('amount');
            $paid     = SupplierPayment::where('supplier_id', $selectedSupplierId)->sum('amount');
            $outstanding = $payables - $paid;
        }

        return view('supplier-payments.create', compact('suppliers', 'banks', 'selectedSupplierId', 'outstanding'));
    }

    public function store(Request $request)
    {
        $rules = [
            'supplier_id'    => 'required|exists:suppliers,id',
            'amount'         => 'required|numeric|min:0.01',
            'payment_date'   => 'required|date',
            'payment_method' => 'required|in:cash,card,bank_transfer,cheque',
            'note'           => 'nullable|string|max:1000',
        ];

        if ($request->payment_method === 'cheque') {
            $rules['bank_id']            = 'required|exists:banks,id';
            $rules['cheque_number']      = 'required|string|max:100';
            $rules['cheque_issued_date'] = 'required|date';
            $rules['cheque_date']        = 'required|date';
        }

        $validated = $request->validate($rules);

        // Null out cheque fields if not a cheque payment
        if ($request->payment_method !== 'cheque') {
            $validated['bank_id']            = null;
            $validated['cheque_number']      = null;
            $validated['cheque_issued_date'] = null;
            $validated['cheque_date']        = null;
        }

        SupplierPayment::create($validated);

        return redirect()
            ->route('supplier-payments.index', ['supplier_id' => $validated['supplier_id']])
            ->with('success', 'Payment recorded successfully.');
    }

    public function destroy(SupplierPayment $supplierPayment)
    {
        $supplierId = $supplierPayment->supplier_id;
        $supplierPayment->delete();

        return redirect()
            ->route('supplier-payments.index', ['supplier_id' => $supplierId])
            ->with('success', 'Payment deleted.');
    }
}
