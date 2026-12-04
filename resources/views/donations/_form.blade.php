@php
    $idPrefix = $idPrefix ?? '';
    $donation = $donation ?? null;
    $selectedCustomer = old('customer_id', isset($donation) ? $donation->customer_id : '');
    $selectedProduct = old('product_id', isset($donation) ? $donation->product_id : '');
@endphp

<div>
    <x-input-label for="{{ $idPrefix }}customer_id" value="Kişi" />
    <select id="{{ $idPrefix }}customer_id" name="customer_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" required>
        <option value="">Seçin</option>
        @foreach ($customers as $customer)
            <option value="{{ $customer->id }}" @selected((string) $selectedCustomer === (string) $customer->id)>
                {{ $customer->name }}@if ($customer->phone) — {{ $customer->phone }}@endif
            </option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('customer_id')" class="mt-2" />
    <p class="mt-1 text-xs text-gray-500">Listede yoksa önce Müşteriler’den ekleyin.</p>
</div>

<div>
    <x-input-label for="{{ $idPrefix }}product_id" value="Ürün" />
    <select id="{{ $idPrefix }}product_id" name="product_id" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
        <option value="">Seçilmedi</option>
        @foreach ($products as $product)
            <option value="{{ $product->id }}" @selected((string) $selectedProduct === (string) $product->id)>{{ $product->name }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('product_id')" class="mt-2" />
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <x-input-label for="{{ $idPrefix }}quantity_kg" value="Miktar (kg)" />
        <x-text-input id="{{ $idPrefix }}quantity_kg" name="quantity_kg" type="number" step="0.01" min="0.01" class="mt-1 block w-full" :value="old('quantity_kg', $donation->quantity_kg ?? '')" required />
        <x-input-error :messages="$errors->get('quantity_kg')" class="mt-2" />
    </div>
    <div>
        <x-input-label for="{{ $idPrefix }}distributed_on" value="Tarih" />
        <x-text-input
            id="{{ $idPrefix }}distributed_on"
            name="distributed_on"
            type="date"
            class="mt-1 block w-full"
            :value="old('distributed_on', isset($donation) && $donation->distributed_on ? $donation->distributed_on->format('Y-m-d') : now()->format('Y-m-d'))"
            required
        />
        <x-input-error :messages="$errors->get('distributed_on')" class="mt-2" />
    </div>
</div>

<div>
    <x-input-label for="{{ $idPrefix }}notes" value="Not" />
    <textarea id="{{ $idPrefix }}notes" name="notes" rows="2" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('notes', $donation->notes ?? '') }}</textarea>
    <x-input-error :messages="$errors->get('notes')" class="mt-2" />
</div>
