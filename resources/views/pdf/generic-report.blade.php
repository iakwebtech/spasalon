<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
        th { background: #f3effa; }
    </style>
</head>
<body>
    <h2>{{ $title }} ({{ now()->format('Y-m-d H:i') }})</h2>
    @if(count($rows) > 0)
    <table>
        <thead>
            <tr>
                @foreach(array_keys($rows[0]) as $col)
                    <th>{{ ucfirst(str_replace('_', ' ', $col)) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($rows as $row)
            <tr>
                @foreach($row as $val)
                    <td>{{ is_array($val) ? ($val['name'] ?? json_encode($val)) : $val }}</td>
                @endforeach
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>No records found for this period.</p>
    @endif
</body>
</html>
