@extends('layouts.app')

@section('title', 'Create new order')

@section('content')
    <div x-data="checkout" x-cloak>
        <h1>Create new order</h1>

        <p class="notice" role="status" x-show="notice" x-text="notice"></p>

        <fieldset :disabled="saving" class="checkout-grid">
            <div>
                {{-- Customer Details --}}
                <section>
                    <h2>Customer details</h2>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <label>
                            Email address
                            <input
                                type="email"
                                required
                                x-ref="email"
                                maxlength="255"
                                placeholder="customer@example.com"
                                x-model="email"
                                @input="email = $event.target.value; identify()"
                            >
                        </label>

                        <label>
                            Customer name
                            <input
                                x-model="name"
                                maxlength="255"
                                :readonly="state !== 'new'"
                                placeholder="Full name"
                            >
                        </label>
                    </div>

                    <div class="mt-3" aria-live="polite">
                        <small x-show="state === 'checking'">
                            Checking email…
                        </small>

                        <span class="badge" x-show="state === 'found'">
                            ✓ Existing customer
                        </span>

                        <small x-show="state === 'new'">
                            New customer. Enter their name to continue.
                        </small>

                        <small x-show="state === 'idle' && email">
                            Enter a valid email address.
                        </small>

                        <button x-show="state === 'failed'" @click="identify()">
                            Lookup failed · Retry
                        </button>
                    </div>
                </section>

                {{-- Order Items --}}
                <section>
                    <div class="between">
                        <h2>Order items (<span x-text="cart.length"></span>)</h2>

                        <button
                            class="link"
                            x-show="cart.length"
                            @click="cart = []"
                        >
                            Clear items
                        </button>
                    </div>

                    <p class="empty" x-show="!cart.length">
                        Select a product below to start the bill.
                    </p>

                    <template x-for="p in cart" :key="p.id">
                        <div class="item rule">
                            <div>
                                <b x-text="p.name"></b>

                                <small
                                    x-text="money(p.unit_price) + ' each · ' + Number(p.tax_percentage) + '% tax'"
                                ></small>
                            </div>

                            <div class="step flex items-center">
                                <button
                                    :aria-label="'Decrease ' + p.name"
                                    @click="change(p, p.quantity - 1)"
                                    :disabled="p.quantity <= 1"
                                >
                                    −
                                </button>

                                <input
                                    type="number"
                                    min="1"
                                    :max="limit(p)"
                                    :aria-label="'Quantity for ' + p.name"
                                    :value="p.quantity"
                                    @change="
                                        change(p, $event.target.value);
                                        $event.target.value = p.quantity
                                    "
                                >

                                <button
                                    :aria-label="'Increase ' + p.name"
                                    @click="change(p, p.quantity + 1)"
                                    :disabled="p.quantity >= limit(p)"
                                >
                                    +
                                </button>
                            </div>

                            <b x-text="lineTotal(p)"></b>

                            <button
                                class="link"
                                :aria-label="'Remove ' + p.name"
                                @click="cart = cart.filter(x => x.id !== p.id)"
                            >
                                ×
                            </button>
                        </div>
                    </template>

                    {{-- Product Search and Selection --}}
                    <div class="rule">
                        <label>
                            Find products
                            <input
                                type="search"
                                placeholder="Product name or code"
                                x-model="search"
                                @input.debounce.300ms="find()"
                            >
                        </label>
                    </div>

                    <template x-for="p in list.rows" :key="p.id">
                        <div class="between product">
                            <div>
                                <b x-text="p.name"></b>
                                <small x-text="p.code + ' · ' + p.stock_on_hand + ' available'"></small>
                            </div>

                            <b class="ml-auto" x-text="money(p.unit_price)"></b>

                            <button
                                @click="add(p)"
                                :disabled="!available(p)"
                                x-text="!p.stock_on_hand ? 'Sold out' : available(p) ? '+ Add' : 'Limit'"
                            ></button>
                        </div>
                    </template>

                    <x-pagination label="Product picker" />
                </section>
            </div>

            <aside>
                {{-- Payment Summary --}}
                <section>
                    <h2>Payment summary</h2>

                    <div class="between">
                        Subtotal
                        <b x-text="format(totals.base)"></b>
                    </div>

                    <div class="between">
                        Tax
                        <b x-text="format(totals.tax)"></b>
                    </div>

                    <div class="between rule">
                        Grand total
                        <strong x-text="format(totals.total)"></strong>
                    </div>

                    <label class="mt-5">
                        Cash received (₹)
                        <input
                            type="text"
                            inputmode="decimal"
                            placeholder="0.00"
                            x-model="cash"
                        >
                    </label>

                    <small x-show="cash && !validCash">
                        Enter a valid amount with up to two decimal places.
                    </small>

                    <div class="between" :class="changeDue < 0n ? 'due' : 'good'">
                        <span x-text="changeDue < 0n ? 'Amount due' : 'Change to return'"></span>
                        <b x-text="format(changeDue < 0n ? -changeDue : changeDue)"></b>
                    </div>

                    <button
                        class="primary w-full"
                        :disabled="!canPay"
                        @click="save()"
                        x-text="saving ? 'Saving…' : 'Generate bill'"
                    ></button>

                    <p class="error" role="alert" x-show="error" x-text="error"></p>

                    <a
                        class="link"
                        x-show="uncertain"
                        target="_blank"
                        rel="noopener"
                        href="{{ route('orders.history') }}"
                    >
                        Check order history ↗
                    </a>
                </section>

                {{-- Low Stock Alerts --}}
                <section>
                    <div class="between">
                        <h2>Low stock</h2>

                        <a
                            class="link"
                            href="{{ route('inventory.index', ['filter' => 'low']) }}"
                        >
                            Inventory →
                        </a>
                    </div>

                    <template x-for="p in alerts.rows" :key="p.id">
                        <div class="between">
                            <span x-text="p.name"></span>

                            <span
                                class="badge"
                                :class="p.stock_on_hand ? 'low' : 'out'"
                                x-text="p.stock_on_hand ? p.stock_on_hand + ' left' : 'Sold out'"
                            ></span>
                        </div>
                    </template>

                    <x-pagination source="alerts" label="Low stock" />
                </section>
            </aside>
        </fieldset>

        <x-receipt-modal />
    </div>
@endsection