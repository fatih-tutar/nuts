<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Öşür</h2>
            <button
                type="button"
                x-data=""
                x-on:click="$dispatch('open-modal', 'create-donation')"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
            >
                Yeni öşür
            </button>
        </div>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3 sm:space-y-4">
            @if (session('status'))
                <div class="bg-green-50 text-green-800 px-4 py-3 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            <form method="GET" class="flex items-center gap-3 max-w-xs">
                <x-input-label for="filter_year" value="Yıl" class="!mb-0 shrink-0" />
                <select id="filter_year" name="year" onchange="this.form.submit()" class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                    @foreach ($years as $yearOption)
                        <option value="{{ $yearOption }}" @selected((int) $selectedYear === (int) $yearOption)>{{ $yearOption }}</option>
                    @endforeach
                </select>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="w-10 px-1 sm:px-2 py-3"></th>
                            <th class="px-3 sm:px-4 py-3 text-left font-medium text-gray-500">Kişi</th>
                            <th class="hidden md:table-cell px-4 py-3 text-left font-medium text-gray-500">Ürün</th>
                            <th class="px-2 sm:px-4 py-3 text-right font-medium text-gray-500">Kg</th>
                            <th class="px-2 sm:px-4 py-3 text-left font-medium text-gray-500">Tarih</th>
                            <th class="hidden md:table-cell px-4 py-3 text-left font-medium text-gray-500">Not</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($donations as $donation)
                            <tr>
                                <td class="px-1 sm:px-2 py-3">
                                    <x-row-menu>
                                        <x-row-menu-link :href="route('donations.index', ['edit' => $donation->id, 'year' => $selectedYear])">
                                            Düzenle
                                        </x-row-menu-link>
                                        <form action="{{ route('donations.destroy', $donation) }}" method="POST" onsubmit="return confirm('Silmek istediğinize emin misiniz?')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="_return_year" value="{{ $selectedYear }}">
                                            <x-row-menu-button variant="danger">Sil</x-row-menu-button>
                                        </form>
                                    </x-row-menu>
                                </td>
                                <td class="px-3 sm:px-4 py-3 text-gray-900 font-medium">
                                    @if ($donation->customer)
                                        <a href="{{ route('customers.show', $donation->customer) }}" class="hover:underline break-words">{{ $donation->customer->name }}</a>
                                    @endif
                                </td>
                                <td class="hidden md:table-cell px-4 py-3 text-gray-600">{{ $donation->product?->name ?: '—' }}</td>
                                <td class="px-2 sm:px-4 py-3 text-right text-gray-700 whitespace-nowrap tabular-nums">{{ number_format((float) $donation->quantity_kg, 2, ',', '.') }}</td>
                                <td class="px-2 sm:px-4 py-3 text-gray-700 whitespace-nowrap">{{ $donation->distributed_on?->format('d.m.Y') }}</td>
                                <td class="hidden md:table-cell px-4 py-3 text-gray-600 max-w-xs truncate" title="{{ $donation->notes }}">{{ $donation->notes ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Bu yıl için öşür kaydı yok.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($donations->total() > 0)
                        <tfoot class="bg-gray-50 border-t border-gray-200">
                            <tr>
                                <td colspan="2" class="md:hidden px-3 py-3 text-xs text-gray-500">
                                    Toplam {{ number_format($donations->total(), 0, ',', '.') }} kayıt
                                </td>
                                <td colspan="3" class="hidden md:table-cell px-3 sm:px-4 py-3 text-xs text-gray-500">
                                    Toplam {{ number_format($donations->total(), 0, ',', '.') }} kayıt
                                </td>
                                <td class="px-2 sm:px-4 py-3 text-right text-sm font-semibold text-gray-900 whitespace-nowrap tabular-nums">
                                    {{ number_format($yearTotalKg, 2, ',', '.') }}
                                </td>
                                <td class="px-2 sm:px-4 py-3"></td>
                                <td class="hidden md:table-cell px-4 py-3"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <div>{{ $donations->links() }}</div>
        </div>
    </div>

    <x-form-modal name="create-donation" title="Yeni öşür" :show="$showCreateModal" maxWidth="2xl">
        <form method="POST" action="{{ route('donations.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal" value="create-donation">
            @include('donations._form', [
                'idPrefix' => 'create_',
                'donation' => null,
                'customers' => $customers,
                'products' => $products,
            ])
            <div class="flex gap-3 pt-2">
                <x-primary-button>Kaydet</x-primary-button>
                <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 hover:underline">İptal</button>
            </div>
        </form>
    </x-form-modal>

    @if ($editing)
        <x-form-modal name="edit-donation" title="Öşür düzenle" :show="$showEditModal" maxWidth="2xl">
            <form method="POST" action="{{ route('donations.update', $editing) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit-donation">
                <input type="hidden" name="_edit_id" value="{{ $editing->id }}">
                @include('donations._form', [
                    'idPrefix' => 'edit_',
                    'donation' => $editing,
                    'customers' => $customers,
                    'products' => $products,
                ])
                <div class="flex gap-3 pt-2">
                    <x-primary-button>Güncelle</x-primary-button>
                    <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 hover:underline">İptal</button>
                </div>
            </form>
        </x-form-modal>
    @endif
</x-app-layout>
