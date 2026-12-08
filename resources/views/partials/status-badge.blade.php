@php
    $styles = [
        'expired' => ['Expired', '#fee2e2', '#991b1b'],
        'expiring' => ['Expiring soon', '#fef3c7', '#92400e'],
        'low' => ['Low stock', '#ffedd5', '#9a3412'],
        'ok' => ['OK', '#dcfce7', '#166534'],
        'draft' => ['Draft', '#eef2ff', '#3730a3'],
        'approved' => ['Approved', '#dbeafe', '#1e40af'],
        'received' => ['Received', '#dcfce7', '#166534'],
    ];

    // Status values are lowercase; purchase-order values arrive capitalised
    $key = $status ?? ($item->status ?? '');
    $key = strtolower((string) $key);

    // Never throw on an unknown value — fall back to showing it plainly
    [$label, $background, $colour] = $styles[$key]
        ?? [ucfirst((string) $key) ?: '—', '#f1f3f5', '#495057'];
@endphp

<span class="badge rounded-pill" style="background:{{ $background }};color:{{ $colour }};">{{ $label }}</span>
