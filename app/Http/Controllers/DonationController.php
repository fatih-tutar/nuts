<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Donation;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationController extends Controller
{
    public function index(Request $request): View
    {
        $years = Donation::query()
            ->orderByDesc('distributed_on')
            ->get(['distributed_on'])
            ->map(fn (Donation $donation) => (int) $donation->distributed_on->year)
            ->unique()
            ->values();

        $year = $request->query('year');
        if ($year === null || $year === '') {
            $year = $years->first() ?? (int) now()->year;
        } else {
            $year = (int) $year;
        }

        $donations = Donation::query()
            ->with(['customer', 'product'])
            ->whereYear('distributed_on', $year)
            ->latest('distributed_on')
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        $yearTotalKg = (float) Donation::query()
            ->whereYear('distributed_on', $year)
            ->sum('quantity_kg');

        $editing = $this->resolveEditing($request);
        $showCreateModal = $request->boolean('create') || old('_modal') === 'create-donation';
        $showEditModal = $editing !== null || old('_modal') === 'edit-donation';

        return view('donations.index', [
            'donations' => $donations,
            'years' => $years->isEmpty() ? collect([(int) now()->year]) : $years,
            'selectedYear' => $year,
            'yearTotalKg' => round($yearTotalKg, 2),
            'customers' => Customer::query()->orderBy('name')->get(),
            'products' => Product::query()->orderBy('sort_order')->orderBy('name')->get(),
            'editing' => $editing,
            'showCreateModal' => $showCreateModal,
            'showEditModal' => $showEditModal,
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('donations.index', ['create' => 1]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $donation = Donation::query()->create($data);

        return redirect()
            ->route('donations.index', ['year' => $donation->distributed_on->year])
            ->with('status', 'Öşür kaydı eklendi.');
    }

    public function edit(Donation $donation): RedirectResponse
    {
        return redirect()->route('donations.index', [
            'edit' => $donation->id,
            'year' => $donation->distributed_on->year,
        ]);
    }

    public function update(Request $request, Donation $donation): RedirectResponse
    {
        $data = $this->validated($request);
        $donation->update($data);

        return redirect()
            ->route('donations.index', ['year' => $donation->distributed_on->year])
            ->with('status', 'Öşür kaydı güncellendi.');
    }

    public function destroy(Request $request, Donation $donation): RedirectResponse
    {
        $year = $donation->distributed_on->year;
        $donation->delete();

        return redirect()
            ->route('donations.index', array_filter([
                'year' => $request->input('_return_year', $year),
            ]))
            ->with('status', 'Öşür kaydı silindi.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'product_id' => ['nullable', 'exists:products,id'],
            'quantity_kg' => ['required', 'numeric', 'min:0.01'],
            'distributed_on' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        if (($data['product_id'] ?? null) === '') {
            $data['product_id'] = null;
        }

        return $data;
    }

    private function resolveEditing(Request $request): ?Donation
    {
        $id = $request->query('edit') ?: (old('_modal') === 'edit-donation' ? old('_edit_id') : null);

        return $id ? Donation::query()->with(['customer', 'product'])->find($id) : null;
    }
}
