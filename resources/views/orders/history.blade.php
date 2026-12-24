@extends('layouts.app')

@section('title', 'Order history')

@section('content')
    <div x-data="historyPage" x-cloak>
        <h1>Order history</h1>

        {{-- Customer Search --}}
        <section>
            <form class="flex gap-3 items-end" @submit.prevent="search()">
                <label class="grow min-w-0">
                    Customer email
                    <input
                        type="email"
                        required
                        maxlength="255"
                        x-model="email"
                        placeholder="customer@example.com"
                    >
                </label>

                <button class="primary" :disabled="fetching">
                    Search
                </button>
            </form>
        </section>

        {{-- Order History --}}
        <section x-show="searched">
            <h2
                x-show="list.meta.customer"
                x-text="list.meta.customer?.name + ' · ' + list.total + ' orders'"
            ></h2>

            <p class="error" x-show="detailError" x-text="detailError"></p>

            <div class="scroll" x-show="list.rows.length">
                <table>
                    <thead>
                        <tr>
                            <th>Order number</th>
                            <th>Placed on</th>
                            <th>Units</th>
                            <th>Total</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>

                    <tbody>
                        <template x-for="o in list.rows" :key="o.id">
                            <tr>
                                <td x-text="o.order_number"></td>
                                <td x-text="dateText(o.created_at)"></td>
                                <td x-text="o.items.reduce((n, item) => n + item.quantity, 0)"></td>
                                <td x-text="money(o.grand_total)"></td>
                                <td>
                                    <button
                                        class="link"
                                        :disabled="fetching"
                                        @click="view(o.id)"
                                    >
                                        View →
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <x-pagination label="Order history" />
        </section>

        <x-receipt-modal />
    </div>
@endsection