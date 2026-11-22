@php
    $label = $label ?? $key;
    $value = $value ?? '';
@endphp
<div class="rounded-lg border border-border bg-muted/30 px-3 py-2">
    <p class="text-[11px] font-semibold text-muted-foreground">{{ $label }}</p>
    <p class="mt-0.5 truncate text-[13px] font-medium text-foreground" dir="auto">{{ $value === '' || $value === null ? '—' : $value }}</p>
</div>
