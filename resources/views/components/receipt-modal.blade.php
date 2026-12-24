<dialog x-ref="receipt" aria-label="Sale receipt">
    <template x-if="receipt">
        <div>
            <div class="between">
                <h2>NEXUS · Sales receipt</h2>

                <button @click="$refs.receipt.close()">
                    Close
                </button>
            </div>

            <small x-text="receipt.order_number"></small>
            <p x-text="dateText(receipt.created_at)"></p>

            <b x-text="receipt.customer.name"></b>
            <small x-text="receipt.customer.email"></small>

            {{-- Order Items --}}
            <template x-for="item in receipt.items" :key="item.id">
                <div class="between rule">
                    <div>
                        <b x-text="item.product.name"></b>

                        <small
                            x-text="item.quantity + ' × ' + money(item.unit_price) + ' + tax ' + money(item.tax_amount)"
                        ></small>
                    </div>

                    <b x-text="money(item.line_total)"></b>
                </div>
            </template>

            {{-- Order Summary --}}
            <div class="between rule">
                Subtotal
                <b x-text="money(receipt.subtotal)"></b>
            </div>

            <div class="between">
                Tax
                <b x-text="money(receipt.tax_amount)"></b>
            </div>

            <div class="between">
                Grand total
                <strong x-text="money(receipt.grand_total)"></strong>
            </div>

            <div x-show="receipt.amount_received !== null">
                <div class="between">
                    Cash received
                    <b x-text="money(receipt.amount_received)"></b>
                </div>

                <div class="between">
                    Change
                    <b x-text="money(receipt.change_amount)"></b>
                </div>
            </div>

            <button
                class="primary w-full mt-4"
                @click="window.print()"
            >
                Print receipt
            </button>
        </div>
    </template>
</dialog>