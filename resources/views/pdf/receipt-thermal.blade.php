<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; margin: 4px; color: #111; }
        .center { text-align: center; }
        .line { border-top: 1px dashed #333; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; }
        .right { text-align: right; }
    </style>
</head>
<body>
    <div class="center">
        <strong>{{ $invoice->branch->name ?? 'Lumiere Spa & Salon' }}</strong><br>
        {{ $invoice->branch->phone ?? '' }}<br>
        {{ $invoice->invoice_number }} | {{ $invoice->invoice_date->format('Y-m-d H:i') }}
    </div>
    <div class="line"></div>
    <div>Customer: {{ $invoice->customer->name ?? 'Walk-in' }}</div>
    <div class="line"></div>
    <table>
        @foreach($invoice->items as $item)
        <tr>
            <td>{{ $item->name }} x{{ $item->quantity }}</td>
            <td class="right">${{ number_format($item->total_price, 2) }}</td>
        </tr>
        @endforeach
    </table>
    <div class="line"></div>
    <table>
        <tr><td>Subtotal</td><td class="right">${{ number_format($invoice->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="right">-${{ number_format($invoice->discount_amount + $invoice->coupon_discount, 2) }}</td></tr>
        <tr><td>Tax</td><td class="right">${{ number_format($invoice->tax_amount, 2) }}</td></tr>
        <tr><td><strong>TOTAL</strong></td><td class="right"><strong>${{ number_format($invoice->total_amount, 2) }}</strong></td></tr>
        <tr><td>Paid</td><td class="right">${{ number_format($invoice->paid_amount, 2) }}</td></tr>
        <tr><td>Due</td><td class="right">${{ number_format($invoice->due_amount, 2) }}</td></tr>
    </table>
    <div class="line"></div>
    <div class="center">Thank you for visiting!</div>
</body>
</html>
