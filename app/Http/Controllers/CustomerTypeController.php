<?php

namespace App\Http\Controllers;

use App\Models\CustomerType;
use Illuminate\Http\Request;

class CustomerTypeController extends Controller
{
    public function index()
    {
        $customerTypes = CustomerType::orderBy('name')->paginate(15)->withQueryString();
        return view('customer-types.index', compact('customerTypes'));
    }

    public function create()
    {
        return view('customer-types.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:customer_types,name',
        ]);

        CustomerType::create(['name' => $request->name]);

        return redirect()->route('customer-types.index')
            ->with('success', 'Customer type created successfully.');
    }

    public function edit(CustomerType $customerType)
    {
        return view('customer-types.edit', compact('customerType'));
    }

    public function update(Request $request, CustomerType $customerType)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:customer_types,name,' . $customerType->id,
        ]);

        $customerType->update(['name' => $request->name]);

        return redirect()->route('customer-types.index')
            ->with('success', 'Customer type updated successfully.');
    }

    public function destroy(CustomerType $customerType)
    {
        $customerType->delete();

        return redirect()->route('customer-types.index')
            ->with('success', 'Customer type deleted successfully.');
    }
}
