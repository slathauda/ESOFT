<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Bank;

class BankController extends Controller
{
    public function index()
    {
        $banks = Bank::withCount('supplierPayments')->orderBy('name')->paginate(15)->withQueryString();
        return view('banks.index', compact('banks'));
    }

    public function create()
    {
        return view('banks.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:banks,name',
        ]);

        Bank::create(['name' => $request->name]);

        return redirect()->route('banks.index')->with('success', 'Bank added successfully.');
    }

    public function edit(Bank $bank)
    {
        return view('banks.edit', compact('bank'));
    }

    public function update(Request $request, Bank $bank)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:banks,name,' . $bank->id,
        ]);

        $bank->update(['name' => $request->name]);

        return redirect()->route('banks.index')->with('success', 'Bank updated successfully.');
    }

    public function destroy(Bank $bank)
    {
        if ($bank->supplierPayments()->exists()) {
            return back()->withErrors(['name' => 'Cannot delete this bank — it is referenced by existing payments.']);
        }

        $bank->delete();

        return redirect()->route('banks.index')->with('success', 'Bank deleted.');
    }
}
