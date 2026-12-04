<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4 flex-wrap">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Siparişler</h2>
            <button
                type="button"
                x-data=""
                x-on:click="$dispatch('open-modal', 'create-order')"
                class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700"
            >
                Yeni sipariş
            </button>
        </div>
    </x-slot>

    <div class="py-4 sm:py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-3 sm:space-y-4">
            @if (session('status'))
                <div class="bg-green-50 text-green-800 px-4 py-3 rounded-md text-sm">{{ session('status') }}</div>
            @endif

            @php
                $activeStatus = (string) ($filters['status'] ?? '');
                $seasonQuery = ['season_id' => $filters['season_id'] ?? ''];
            @endphp

            <div class="space-y-3">
                <form method="GET" class="flex items-center gap-3 max-w-xl">
                    @if ($activeStatus !== '')
                        <input type="hidden" name="status" value="{{ $activeStatus }}">
                    @endif
                    <x-input-label for="filter_season_id" value="Sezon" class="!mb-0 shrink-0" />
                    <select id="filter_season_id" name="season_id" onchange="this.form.submit()" class="block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm text-sm">
                        <option value="">Tümü</option>
                        @foreach ($seasons as $season)
                            <option value="{{ $season->id }}" @selected((string) ($filters['season_id'] ?? '') === (string) $season->id)>{{ $season->displayName() }}</option>
                        @endforeach
                    </select>
                </form>

                <div class="grid grid-cols-[0.75fr_1fr_1.45fr_1.1fr] border-b border-gray-200" role="tablist" aria-label="Sipariş durumu">
                    <a
                        href="{{ route('orders.index', $seasonQuery) }}"
                        role="tab"
                        aria-selected="{{ $activeStatus === '' ? 'true' : 'false' }}"
                        class="min-w-0 -mb-px px-0.5 py-2.5 text-center text-[10px] sm:text-xs font-semibold whitespace-nowrap border-b-2 transition {{ $activeStatus === '' ? 'border-gray-900 text-gray-900 bg-gray-50' : 'border-transparent text-gray-500 hover:text-gray-800 hover:border-gray-300' }}"
                    >
                        Tümü
                    </a>
                    @foreach (\App\Enums\OrderStatus::cases() as $statusCase)
                        <a
                            href="{{ route('orders.index', array_merge($seasonQuery, ['status' => $statusCase->value])) }}"
                            role="tab"
                            aria-selected="{{ $activeStatus === $statusCase->value ? 'true' : 'false' }}"
                            class="min-w-0 -mb-px px-0.5 py-2.5 text-center text-[10px] sm:text-xs font-semibold whitespace-nowrap border-b-2 transition {{ $statusCase->tabClasses($activeStatus === $statusCase->value) }}"
                        >
                            {{ $statusCase->shortLabel() }}
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="w-10 px-1 sm:px-2 py-3"></th>
                            <th class="px-3 sm:px-4 py-3 text-left font-medium text-gray-500">Müşteri</th>
                            <th class="hidden md:table-cell px-4 py-3 text-left font-medium text-gray-500">Sezon</th>
                            <th class="px-2 sm:px-4 py-3 text-right font-medium text-gray-500">Kg</th>
                            <th class="px-2 sm:px-4 py-3 text-right font-medium text-gray-500">Tutar ₺</th>
                            <th class="hidden md:table-cell px-4 py-3 text-left font-medium text-gray-500">Durum</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($orders as $order)
                            <tr>
                                <td class="px-1 sm:px-2 py-3">
                                    <x-row-menu>
                                        @if ($order->customer?->phone)
                                            <x-row-menu-link :href="'tel:'.preg_replace('/\s+/', '', $order->customer->phone)">
                                                Ara
                                            </x-row-menu-link>
                                        @endif
                                        @if ($order->status !== \App\Enums\OrderStatus::AwaitingPayment && $order->status !== \App\Enums\OrderStatus::Paid)
                                            <form action="{{ route('orders.update-status', $order) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ \App\Enums\OrderStatus::AwaitingPayment->value }}">
                                                <input type="hidden" name="_return_status" value="{{ $activeStatus }}">
                                                <input type="hidden" name="_return_season_id" value="{{ $filters['season_id'] ?? '' }}">
                                                <x-row-menu-button>Teslim edildi</x-row-menu-button>
                                            </form>
                                        @endif
                                        @if ($order->status !== \App\Enums\OrderStatus::Paid)
                                            <form action="{{ route('orders.update-status', $order) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="status" value="{{ \App\Enums\OrderStatus::Paid->value }}">
                                                <input type="hidden" name="_return_status" value="{{ $activeStatus }}">
                                                <input type="hidden" name="_return_season_id" value="{{ $filters['season_id'] ?? '' }}">
                                                <x-row-menu-button>Ödeme alındı</x-row-menu-button>
                                            </form>
                                        @endif
                                        <x-row-menu-link :href="route('orders.index', array_filter(['edit' => $order->id, 'season_id' => $filters['season_id'] ?? $order->season_id, 'status' => $activeStatus !== '' ? $activeStatus : null]))">
                                            Düzenle
                                        </x-row-menu-link>
                                        <form action="{{ route('orders.destroy', $order) }}" method="POST" onsubmit="return confirm('Silmek istediğinize emin misiniz?')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="_return_status" value="{{ $activeStatus }}">
                                            <input type="hidden" name="_return_season_id" value="{{ $filters['season_id'] ?? '' }}">
                                            <x-row-menu-button variant="danger">Sil</x-row-menu-button>
                                        </form>
                                    </x-row-menu>
                                </td>
                                <td class="px-3 sm:px-4 py-3 text-gray-900 font-medium">
                                    @if ($order->customer)
                                        <a href="{{ route('customers.show', $order->customer) }}" class="hover:underline break-words">{{ $order->customer->name }}</a>
                                    @endif
                                </td>
                                <td class="hidden md:table-cell px-4 py-3 text-gray-600 whitespace-nowrap">{{ $order->season?->displayName() }}</td>
                                <td class="px-2 sm:px-4 py-3 text-right text-gray-700 whitespace-nowrap">{{ number_format((float) $order->quantity_kg, 2, ',', '.') }}</td>
                                <td class="px-2 sm:px-4 py-3 text-right text-gray-700 whitespace-nowrap">{{ number_format($order->revenueTry(), 2, ',', '.') }}</td>
                                <td class="hidden md:table-cell px-4 py-3">
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium {{ $order->status->badgeClasses() }}">
                                        {{ $order->status->shortLabel() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500">Sipariş bulunamadı.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($orders->total() > 0)
                        <tfoot class="bg-gray-50 border-t border-gray-200">
                            <tr>
                                <td colspan="2" class="md:hidden px-3 py-3 text-xs text-gray-500">
                                    Toplam {{ number_format($orders->total(), 0, ',', '.') }} kişi
                                </td>
                                <td colspan="3" class="hidden md:table-cell px-3 sm:px-4 py-3 text-xs text-gray-500">
                                    Toplam {{ number_format($orders->total(), 0, ',', '.') }} kişi
                                </td>
                                <td class="px-2 sm:px-4 py-3 text-right text-sm font-semibold text-gray-900 whitespace-nowrap tabular-nums">
                                    {{ number_format($totalKg, 2, ',', '.') }}
                                </td>
                                <td class="px-2 sm:px-4 py-3 text-right text-sm font-semibold text-gray-900 whitespace-nowrap tabular-nums">
                                    {{ number_format($totalRevenueTry, 2, ',', '.') }}
                                </td>
                                <td class="hidden md:table-cell px-4 py-3"></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>

            <div>{{ $orders->links() }}</div>
        </div>
    </div>

    <x-form-modal name="create-order" title="Yeni sipariş" :show="$showCreateModal" maxWidth="2xl">
        <form method="POST" action="{{ route('orders.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="_modal" value="create-order">
            <input type="hidden" name="_return_status" value="{{ $activeStatus }}">
            <input type="hidden" name="_return_season_id" value="{{ $filters['season_id'] ?? '' }}">
            @include('orders._form', [
                'idPrefix' => 'create_',
                'order' => null,
                'customers' => $customers,
                'seasons' => $seasons,
                'statuses' => $statuses,
                'selectedCustomerId' => $selectedCustomerId,
                'selectedSeasonId' => $selectedSeasonId,
            ])
            <div class="flex gap-3 pt-2">
                <x-primary-button>Kaydet</x-primary-button>
                <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 hover:underline">İptal</button>
            </div>
        </form>
    </x-form-modal>

    @if ($editing)
        <x-form-modal name="edit-order" title="Sipariş düzenle" :show="$showEditModal" maxWidth="2xl">
            <form method="POST" action="{{ route('orders.update', $editing) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <input type="hidden" name="_modal" value="edit-order">
                <input type="hidden" name="_edit_id" value="{{ $editing->id }}">
                <input type="hidden" name="_return_status" value="{{ $activeStatus }}">
                <input type="hidden" name="_return_season_id" value="{{ $filters['season_id'] ?? '' }}">
                @include('orders._form', [
                    'idPrefix' => 'edit_',
                    'order' => $editing,
                    'customers' => $customers,
                    'seasons' => $seasons,
                    'statuses' => $statuses,
                ])
                <div class="flex gap-3 pt-2">
                    <x-primary-button>Güncelle</x-primary-button>
                    <button type="button" x-on:click="$dispatch('close')" class="inline-flex items-center px-4 py-2 text-sm text-gray-600 hover:underline">İptal</button>
                </div>
            </form>
        </x-form-modal>
    @endif
</x-app-layout>
