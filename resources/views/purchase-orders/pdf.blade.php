<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $order->po_number }}</title>
    <style>
        /* Plain inline CSS: this page may later be rendered by a PDF engine that cannot load Vite */
        * { box-sizing: border-box; }
        body { font-family: Helvetica, Arial, sans-serif; color: #111; margin: 36px; font-size: 13px; }
        .toolbar { float: right; }
        .toolbar button { font: inherit; padding: 8px 16px; border: 1px solid #111; background: #111; color: #fff; border-radius: 6px; cursor: pointer; }
        h1 { font-size: 22px; margin: 0; }
        .muted { color: #555; }
        .row { width: 100%; }
        .row td { vertical-align: top; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 24px; }
        table.items th, table.items td { border-bottom: 1px solid #ccc; padding: 8px 6px; text-align: left; }
        table.items th { font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #555; }
        .num { text-align: right; }
        .totals { margin-top: 12px; text-align: right; font-weight: bold; }
        .notes { margin-top: 24px; }
        .signatures { margin-top: 56px; width: 100%; }
        .signatures td { width: 50%; padding-top: 36px; border-top: 1px solid #999; font-size: 12px; }
        .signatures td + td { padding-left: 40px; }
        .watermark {
            position: fixed; top: 40%; left: 0; right: 0; text-align: center;
            font-size: 110px; font-weight: bold; color: rgba(0, 0, 0, .07);
            transform: rotate(-24deg); letter-spacing: .1em; pointer-events: none;
        }
        @media print {
            .toolbar { display: none; }
            body { margin: 12mm; }
        }
    </style>
</head>
<body>

@if ($order->isDraft())
    <div class="watermark">DRAFT</div>
@endif

<div class="toolbar">
    <button onclick="window.print()">Print / Save as PDF</button>
</div>

<h1>KedaiStock</h1>
<div class="muted">Purchase order · {{ $order->po_number }} · {{ $order->created_at->format('d M Y') }}</div>
<div class="muted">Status: {{ $order->status }}</div>

<table class="row" style="margin-top:24px">
    <tr>
        <td style="width:50%">
            <strong>Supplier</strong><br>
            {{ $order->supplier->name }}<br>
            @if ($order->supplier->contact_name) {{ $order->supplier->contact_name }}<br> @endif
            @if ($order->supplier->phone) {{ $order->supplier->phone }}<br> @endif
            @if ($order->supplier->email) {{ $order->supplier->email }} @endif
        </td>
        <td style="width:50%">
            <strong>Deliver to</strong><br>
            KedaiStock — Café<br>
            Demo café, Malaysia
        </td>
    </tr>
</table>

<table class="items">
    <thead>
        <tr>
            <th>#</th>
            <th>Item</th>
            <th>Unit</th>
            <th class="num">Quantity ordered</th>
            @if ($order->status === 'Received')
                <th class="num">Quantity received</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ($order->lines as $index => $line)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $line->item?->name ?? 'Deleted item' }}</td>
                <td>{{ $line->item?->unit ?? '—' }}</td>
                <td class="num">{{ (float) $line->quantity_ordered }}</td>
                @if ($order->status === 'Received')
                    <td class="num">{{ $line->quantity_received === null ? '—' : (float) $line->quantity_received }}</td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>

<div class="totals">{{ $order->lines->count() }} line(s)</div>

@if ($order->notes)
    <div class="notes">
        <strong>Notes</strong><br>
        {{ $order->notes }}
    </div>
@endif

<table class="signatures">
    <tr>
        <td>Prepared by: {{ $order->creator?->name ?? '—' }}</td>
        <td>Approved by: {{ $order->approver?->name ?? '—' }}</td>
    </tr>
</table>

</body>
</html>
