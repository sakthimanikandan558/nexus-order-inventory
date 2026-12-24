<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Order confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; color: #172033">
    <h1 style="font-size: 24px">Thank you for your order!</h1>

    <p>Hello {{ $order->customer->name }},</p>

    <p>
        Your order <strong>{{ $order->order_number }}</strong>
        has been created successfully.
    </p>

    {{-- Order Items --}}
    <table
        cellpadding="8"
        cellspacing="0"
        border="1"
        style="border-collapse: collapse"
    >
        <thead>
            <tr>
                <th>Product</th>
                <th>Quantity</th>
                <th>Line total (INR)</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product->name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ $item->line_total }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    {{-- Order Summary --}}
    <p>Subtotal: INR {{ $order->subtotal }}</p>
    <p>Tax: INR {{ $order->tax_amount }}</p>

    <p>
        <strong>Grand total: INR {{ $order->grand_total }}</strong>
    </p>

    <p>
        Thank you,<br>
        NEXUS
    </p>
</body>
</html>