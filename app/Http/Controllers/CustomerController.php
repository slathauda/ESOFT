<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->get('search', '');

        $customers = Customer::with(['customerType', 'contacts', 'emails'])
            ->when($search, function ($query, $value) {
                $query->where('name', 'like', "%{$value}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('customers.index', compact('customers', 'search'));
    }

    public function create()
    {
        $customerTypes = CustomerType::orderBy('name')->get();
        return view('customers.create', compact('customerTypes'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name'                     => 'required|string|max:255',
            'customer_type_id'         => 'nullable|exists:customer_types,id',
            'address'                  => 'nullable|string',
            'default_overall_discount' => 'nullable|numeric|min:0|max:100',
            'default_item_discount'    => 'nullable|numeric|min:0|max:100',
            'contacts'                 => 'nullable|array',
            'contacts.*.contact_number' => 'nullable|string|max:50',
            'contacts.*.is_primary'    => 'nullable|in:0,1',
            'emails'                   => 'nullable|array',
            'emails.*.email'           => 'nullable|email|max:255',
            'emails.*.is_primary'      => 'nullable|in:0,1',
        ]);

        DB::transaction(function () use ($request) {
            $customer = Customer::create([
                'name'                     => $request->name,
                'customer_type_id'         => $request->customer_type_id,
                'address'                  => $request->address,
                'default_overall_discount' => $request->default_overall_discount ?? 0,
                'default_item_discount'    => $request->default_item_discount ?? 0,
            ]);

            foreach ($request->input('contacts', []) as $contact) {
                if (!empty($contact['contact_number'])) {
                    $customer->contacts()->create([
                        'contact_number' => $contact['contact_number'],
                        'is_primary'     => ($contact['is_primary'] ?? '0') === '1',
                    ]);
                }
            }

            foreach ($request->input('emails', []) as $email) {
                if (!empty($email['email'])) {
                    $customer->emails()->create([
                        'email'      => $email['email'],
                        'is_primary' => ($email['is_primary'] ?? '0') === '1',
                    ]);
                }
            }
        });

        return redirect()->route('customers.index')
            ->with('success', 'Customer created successfully.');
    }

    public function edit(Customer $customer)
    {
        $customer->load(['contacts', 'emails', 'customerType']);
        $customerTypes = CustomerType::orderBy('name')->get();
        return view('customers.edit', compact('customer', 'customerTypes'));
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'name'                     => 'required|string|max:255',
            'customer_type_id'         => 'nullable|exists:customer_types,id',
            'address'                  => 'nullable|string',
            'default_overall_discount' => 'nullable|numeric|min:0|max:100',
            'default_item_discount'    => 'nullable|numeric|min:0|max:100',
            'contacts'                 => 'nullable|array',
            'contacts.*.contact_number' => 'nullable|string|max:50',
            'contacts.*.is_primary'    => 'nullable|in:0,1',
            'emails'                   => 'nullable|array',
            'emails.*.email'           => 'nullable|email|max:255',
            'emails.*.is_primary'      => 'nullable|in:0,1',
        ]);

        DB::transaction(function () use ($request, $customer) {
            $customer->update([
                'name'                     => $request->name,
                'customer_type_id'         => $request->customer_type_id,
                'address'                  => $request->address,
                'default_overall_discount' => $request->default_overall_discount ?? 0,
                'default_item_discount'    => $request->default_item_discount ?? 0,
            ]);

            $customer->contacts()->delete();
            $customer->emails()->delete();

            foreach ($request->input('contacts', []) as $contact) {
                if (!empty($contact['contact_number'])) {
                    $customer->contacts()->create([
                        'contact_number' => $contact['contact_number'],
                        'is_primary'     => ($contact['is_primary'] ?? '0') === '1',
                    ]);
                }
            }

            foreach ($request->input('emails', []) as $email) {
                if (!empty($email['email'])) {
                    $customer->emails()->create([
                        'email'      => $email['email'],
                        'is_primary' => ($email['is_primary'] ?? '0') === '1',
                    ]);
                }
            }
        });

        return redirect()->route('customers.index')
            ->with('success', 'Customer updated successfully.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();

        return redirect()->route('customers.index')
            ->with('success', 'Customer deleted successfully.');
    }

    public function search(Request $request): JsonResponse
    {
        $q = trim($request->get('q', ''));

        $customers = Customer::with(['customerType', 'contacts', 'emails'])
            ->when(strlen($q) > 0, function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhereHas('contacts', fn ($c) => $c->where('contact_number', 'like', "%{$q}%"))
                        ->orWhereHas('emails', fn ($e) => $e->where('email', 'like', "%{$q}%"));
                });
            })
            ->orderBy('name')
            ->limit(10)
            ->get();

        return response()->json($customers->map(fn ($c) => [
            'id'                       => $c->id,
            'name'                     => $c->name,
            'address'                  => $c->address,
            'primary_contact'          => $c->primaryContactNumber(),
            'primary_email'            => $c->primaryEmail(),
            'default_overall_discount' => (float) $c->default_overall_discount,
            'default_item_discount'    => (float) $c->default_item_discount,
            'type_name'                => $c->customerType?->name,
        ]));
    }
}
