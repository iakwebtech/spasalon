<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        .header { display: flex; justify-content: space-between; border-bottom: 2px solid #6f42c1; padding-bottom: 12px; margin-bottom: 18px; }
        .title { font-size: 20px; font-weight: bold; color: #6f42c1; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f8f5fc; }
        .text-right { text-align: right; }
        .totals { width: 45%; margin-left: auto; margin-top: 16px; }
    </style>
</head>
<body>
    <div class="header">
        <div>
            <div class="title">{{ $invoice->branch->name ?? 'Lumiere Spa & Salon' }}</div>
            <div>{{ $invoice->branch->address ?? '' }} | {{ $invoice->branch->phone ?? '' }}</div>
        </div>
        <div class="text-right">
            <strong>INVOICE #{{ $invoice->invoice_number }}</strong><br>
            Date: {{ $invoice->invoice_date->format('Y-m-d H:i') }}<br>
            Status: {{ strtoupper($invoice->status) }}
        </div>
    </div>

    <p><strong>Customer:</strong> {{ $invoice->customer->name ?? 'Walk-in Customer' }} {{ $invoice->customer?->mobile ? '('.$invoice->customer->mobile.')' : '' }}</p>

    <table>
        <thead>
            <tr><th>Item</th><th>Qty</th><th class="text-right">Unit Price</th><th class="text-right">Tax</th><th class="text-right">Total</th></tr>
        </thead>
        <tbody>
            @foreach($invoice->items as $item)
            <tr>
                <td>{{ $item->name }}</td>
                <td>{{ $item->quantity }}</td>
                <td class="text-right">${{ number_format($item->unit_price, 2) }}</td>
                <td class="text-right">${{ number_format($item->tax_amount, 2) }}</td>
                <td class="text-right">${{ number_format($item->total_price, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="text-right">${{ number_format($invoice->subtotal, 2) }}</td></tr>
        <tr><td>Discount</td><td class="text-right">-${{ number_format($invoice->discount_amount + $invoice->coupon_discount, 2) }}</td></tr>
        <tr><td>Tax</td><td class="text-right">${{ number_format($invoice->tax_amount, 2) }}</td></tr>
        <tr><td>Service Charge + Tip</td><td class="text-right">${{ number_format($invoice->service_charge + $invoice->tip_amount, 2) }}</td></tr>
        <tr><th>Grand Total</th><th class="text-right">${{ number_format($invoice->total_amount, 2) }}</th></tr>
        <tr><td>Paid</td><td class="text-right">${{ number_format($invoice->paid_amount, 2) }}</td></tr>
        <tr><td>Due</td><td class="text-right">${{ number_format($invoice->due_amount, 2) }}</td></tr>
    </table>
</body>
</html>
