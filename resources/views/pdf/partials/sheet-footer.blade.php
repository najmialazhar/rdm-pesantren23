@php
    $footerLabel = trim((string) ($label ?? ''));
@endphp
<div class="sheet-footer">
    <span>{{ $footerLabel }}</span>
    <span>Halaman {{ $page }}</span>
</div>
