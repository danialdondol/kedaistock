@php
    $styles = [
        'expired' => ['Expired', '#fee2e2', '#991b1b'],
        'expiring' => ['Expiring soon', '#fef3c7', '#92400e'],
        'low' => ['Low stock', '#ffedd5', '#9a3412'],
        'ok' => ['OK', '#dcfce7', '#166534'],
    ];
    [$label, $background, $colour] = $styles[$item->status] ?? $styles['ok'];
@endphp

<span class="badge rounded-pill" style="background:{{ $background }};color:{{ $colour }};">{{ $label }}</span>
