@extends('layouts.app')

@section('title', 'Inventory')

@section('content')
    <div x-data="inventoryPage" x-cloak>
        <h1>Inventory management</h1>

        {{-- Inventory Statistics --}}
        <div class="grid grid-cols-3 gap-2 sm:gap-5">
            @foreach ([
                'total_products' => 'Total products',
                'available_low_stock_products' => 'Low stock',
                'out_of_stock_products' => 'Out of stock',
            ] as $key => $title)
                <section class="stat">
                    <svg
                        class="stat-icon"
                        aria-hidden="true"
                        viewBox="0 0 24 24"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linejoin="round"
                        stroke-linecap="round"
                    >
                        @if ($key === 'total_products')
                            <path d="M12 2 3 7v10l9 5 9-5V7L12 2ZM3 7l9 5 9-5M12 12v10M7.5 4.5l9 5" />
                        @elseif ($key === 'available_low_stock_products')
                            <path d="M10.3 4a2 2 0 0 1 3.4 0l8 14a2 2 0 0 1-1.7 3H4a2 2 0 0 1-1.7-3Z M12 9v5m0 3v.1" />
                        @else
                            <circle cx="12" cy="12" r="9.5" />
                            <path d="m9 9 6 6m0-6-6 6" />
                        @endif
                    </svg>

                    <div>
                        <small>{{ $title }}</small>
                        <strong x-text="list.meta.inventory?.{{ $key }} ?? '…'"></strong>
                    </div>
                </section>
            @endforeach
        </div>

        <section>
            {{-- Search and Filters --}}
            <div class="tabs flex flex-wrap items-center gap-2">
                <input
                    type="search"
                    placeholder="Search by name or code"
                    aria-label="Search inventory"
                    x-model="query"
                    @input.debounce.300ms="apply(filter)"
                >

                @foreach ([
                    '' => 'All',
                    'low' => 'Low stock',
                    'out' => 'Out of stock',
                ] as $key => $text)
                    <button
                        :aria-pressed="filter === '{{ $key }}'"
                        @click="apply('{{ $key }}')"
                    >
                        {{ $text }}
                    </button>
                @endforeach
            </div>

            <small class="my-4" x-show="list.meta.inventory">
                Low stock means more than zero and fewer than
                <span x-text="list.meta.inventory?.low_stock_threshold"></span> units.
            </small>

            {{-- Inventory Table --}}
            <div class="scroll" x-show="list.rows.length">
                <table>
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Code</th>
                            <th>Unit price</th>
                            <th>Tax</th>
                            <th>Stock</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <template x-for="p in list.rows" :key="p.id">
                            <tr>
                                <td>
                                    <b x-text="p.name"></b>
                                </td>
                                <td x-text="p.code"></td>
                                <td x-text="money(p.unit_price)"></td>
                                <td x-text="Number(p.tax_percentage) + '%'"></td>
                                <td x-text="p.stock_on_hand"></td>
                                <td>
                                    <span
                                        class="badge"
                                        :class="!p.stock_on_hand ? 'out' : p.is_low_stock ? 'low' : ''"
                                        x-text="!p.stock_on_hand ? 'Out of stock' : p.is_low_stock ? 'Low stock' : 'In stock'"
                                    ></span>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <x-pagination label="Inventory" />
        </section>
    </div>
@endsection