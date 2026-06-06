@extends('layouts.app')

@section('content')
<div class="max-w-2xl mx-auto" x-data="customerForm({{ json_encode([
    'contacts' => $customer->contacts->map(fn($c) => [
        'contact_number' => $c->contact_number,
        'is_primary' => (bool) $c->is_primary,
    ])->values()->toArray(),
    'emails' => $customer->emails->map(fn($e) => [
        'email' => $e->email,
        'is_primary' => (bool) $e->is_primary,
    ])->values()->toArray(),
]) }})">
    <div class="mb-6 flex items-center">
        <a href="{{ route('customers.index') }}" class="text-gray-500 hover:text-gray-700 mr-3">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
        </a>
        <h1 class="text-xl sm:text-2xl font-bold text-gray-800 tracking-tight">Edit Customer</h1>
    </div>

    @if ($errors->any())
        <div class="mb-4 bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded">
            <ul class="list-disc pl-5 text-sm">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 md:p-8">
        <form action="{{ route('customers.update', $customer) }}" method="POST">
            @csrf
            @method('PUT')

            {{-- Basic Info --}}
            <div class="mb-5">
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Customer Name *</label>
                <input type="text" name="name" id="name" required
                       class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('name') border-red-500 @enderror"
                       value="{{ old('name', $customer->name) }}"
                       placeholder="Full name or company name">
                @error('name') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="customer_type_id" class="block text-sm font-medium text-gray-700 mb-1">Customer Type</label>
                <select name="customer_type_id" id="customer_type_id"
                        class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('customer_type_id') border-red-500 @enderror">
                    <option value="">— None —</option>
                    @foreach($customerTypes as $type)
                        <option value="{{ $type->id }}" {{ old('customer_type_id', $customer->customer_type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }}</option>
                    @endforeach
                </select>
                @error('customer_type_id') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="mb-5">
                <label for="address" class="block text-sm font-medium text-gray-700 mb-1">Address</label>
                <textarea name="address" id="address" rows="2"
                          class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('address') border-red-500 @enderror"
                          placeholder="Street, city, postal code…">{{ old('address', $customer->address) }}</textarea>
                @error('address') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            {{-- Default Discounts --}}
            <div class="mb-6 grid grid-cols-2 gap-4">
                <div>
                    <label for="default_overall_discount" class="block text-sm font-medium text-gray-700 mb-1">Default Overall Discount (%)</label>
                    <input type="number" name="default_overall_discount" id="default_overall_discount"
                           step="0.01" min="0" max="100"
                           class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('default_overall_discount') border-red-500 @enderror"
                           value="{{ old('default_overall_discount', $customer->default_overall_discount) }}"
                           placeholder="0">
                    @error('default_overall_discount') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="default_item_discount" class="block text-sm font-medium text-gray-700 mb-1">Default Item Discount (%)</label>
                    <input type="number" name="default_item_discount" id="default_item_discount"
                           step="0.01" min="0" max="100"
                           class="w-full rounded-lg border-gray-300 border p-3 focus:ring-blue-500 focus:border-blue-500 @error('default_item_discount') border-red-500 @enderror"
                           value="{{ old('default_item_discount', $customer->default_item_discount) }}"
                           placeholder="0">
                    @error('default_item_discount') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Contact Numbers --}}
            <div class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-gray-700">Contact Numbers</label>
                    <button type="button" @click="addContact()" class="text-blue-600 text-sm font-medium hover:underline">+ Add Contact</button>
                </div>
                <template x-for="(contact, idx) in contacts" :key="idx">
                    <div class="flex items-center gap-2 mb-2">
                        <input type="text"
                               :name="`contacts[${idx}][contact_number]`"
                               x-model="contact.contact_number"
                               placeholder="+94 7X XXX XXXX"
                               class="flex-1 rounded-lg border-gray-300 border p-2.5 focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <input type="hidden"
                               :name="`contacts[${idx}][is_primary]`"
                               :value="contact.is_primary ? '1' : '0'">
                        <label class="flex items-center gap-1 text-sm text-gray-600 whitespace-nowrap cursor-pointer">
                            <input type="radio"
                                   name="_primary_contact_radio"
                                   :checked="contact.is_primary"
                                   @change="setPrimaryContact(idx)"
                                   class="text-blue-600">
                            Primary
                        </label>
                        <button type="button" @click="removeContact(idx)"
                                x-show="contacts.length > 1"
                                class="text-red-500 hover:text-red-700 text-sm px-2 py-1 rounded hover:bg-red-50 whitespace-nowrap">
                            Remove
                        </button>
                    </div>
                </template>
            </div>

            {{-- Emails --}}
            <div class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-sm font-medium text-gray-700">Email Addresses</label>
                    <button type="button" @click="addEmail()" class="text-blue-600 text-sm font-medium hover:underline">+ Add Email</button>
                </div>
                <template x-for="(email, idx) in emails" :key="idx">
                    <div class="flex items-center gap-2 mb-2">
                        <input type="email"
                               :name="`emails[${idx}][email]`"
                               x-model="email.email"
                               placeholder="email@example.com"
                               class="flex-1 rounded-lg border-gray-300 border p-2.5 focus:ring-blue-500 focus:border-blue-500 text-sm">
                        <input type="hidden"
                               :name="`emails[${idx}][is_primary]`"
                               :value="email.is_primary ? '1' : '0'">
                        <label class="flex items-center gap-1 text-sm text-gray-600 whitespace-nowrap cursor-pointer">
                            <input type="radio"
                                   name="_primary_email_radio"
                                   :checked="email.is_primary"
                                   @change="setPrimaryEmail(idx)"
                                   class="text-blue-600">
                            Primary
                        </label>
                        <button type="button" @click="removeEmail(idx)"
                                x-show="emails.length > 1"
                                class="text-red-500 hover:text-red-700 text-sm px-2 py-1 rounded hover:bg-red-50 whitespace-nowrap">
                            Remove
                        </button>
                    </div>
                </template>
            </div>

            <div class="pt-4 flex items-center justify-end space-x-3 border-t border-gray-100">
                <a href="{{ route('customers.index') }}" class="px-5 py-3 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">Cancel</a>
                <button type="submit" class="px-5 py-3 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700 focus:ring-4 focus:ring-blue-300">Update Customer</button>
            </div>
        </form>
    </div>
</div>

<script>
function customerForm(initialData = {}) {
    return {
        contacts: initialData.contacts && initialData.contacts.length > 0
            ? initialData.contacts
            : [{ contact_number: '', is_primary: true }],
        emails: initialData.emails && initialData.emails.length > 0
            ? initialData.emails
            : [{ email: '', is_primary: true }],

        addContact() {
            this.contacts.push({ contact_number: '', is_primary: false });
        },
        removeContact(idx) {
            this.contacts.splice(idx, 1);
            if (this.contacts.length > 0 && !this.contacts.some(c => c.is_primary)) {
                this.contacts[0].is_primary = true;
            }
        },
        setPrimaryContact(idx) {
            this.contacts.forEach((c, i) => c.is_primary = (i === idx));
        },

        addEmail() {
            this.emails.push({ email: '', is_primary: false });
        },
        removeEmail(idx) {
            this.emails.splice(idx, 1);
            if (this.emails.length > 0 && !this.emails.some(e => e.is_primary)) {
                this.emails[0].is_primary = true;
            }
        },
        setPrimaryEmail(idx) {
            this.emails.forEach((e, i) => e.is_primary = (i === idx));
        },
    };
}
</script>
@endsection
