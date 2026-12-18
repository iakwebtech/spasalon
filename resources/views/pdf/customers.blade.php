<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Customers Report</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 6px; text-align: left; }
        th { background: #f3effa; }
    </style>
</head>
<body>
    <h2>Customers Directory Report ({{ now()->format('Y-m-d') }})</h2>
    <table>
        <thead>
            <tr><th>Code</th><th>Name</th><th>Mobile</th><th>Email</th><th>Points</th><th>Wallet</th></tr>
        </thead>
        <tbody>
            @foreach($customers as $c)
            <tr>
                <td>{{ $c->code }}</td>
                <td>{{ $c->name }}</td>
                <td>{{ $c->mobile }}</td>
                <td>{{ $c->email }}</td>
                <td>{{ $c->loyalty_points }}</td>
                <td>${{ number_format($c->wallet_balance, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
