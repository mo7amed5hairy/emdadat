@php
    $targets = [
        'supply_request' => route('supply-requests.index'),
        'delivery_permit' => route('priced-delivery-permits.index'),
        'company' => route('companies.index'),
        'hospital' => route('hospitals.index'),
        'department' => route('hospitals.index'),
        'financial_link' => route('financial-links.index'),
        'financial_link_type' => route('financial-link-types.index'),
        'user' => route('users.index'),
    ];
    $target = $targets[$draft->type] ?? route('drafts.index');
    $fields = $draft->payload['fields'] ?? [];
@endphp
<div class="px-5 py-4" data-draft-row="{{ $draft->uuid }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-md bg-primary/10 px-2 py-1 text-[11px] font-bold text-primary">{{ $draft->type_label }}</span>
                <span class="text-[11px] text-muted-foreground">المراجعة رقم {{ $draft->revision }}</span>
                @if (! $mine)
                    <span class="text-[11px] text-muted-foreground">المستخدم: {{ $draft->user?->name ?? '—' }}</span>
                @endif
            </div>
            <h3 class="mt-2 truncate text-[14px] font-bold text-foreground" dir="auto">{{ $draft->title ?: $draft->makeTitle() }}</h3>
            <p class="mt-1 text-[11px] text-muted-foreground">آخر تعديل: {{ $draft->updated_at?->format('Y-m-d H:i') ?? '—' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" data-draft-action="restore" data-uuid="{{ $draft->uuid }}" data-target="{{ $target }}"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-[12px] font-bold text-primary-foreground transition-opacity hover:opacity-90">
                <i data-lucide="rotate-ccw" class="h-4 w-4"></i> استعادة
            </button>
            <button type="button" data-draft-action="finalize" data-uuid="{{ $draft->uuid }}" data-url="{{ route('drafts.finalize', $draft->uuid) }}"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-card px-3 text-[12px] font-bold text-foreground transition-colors hover:bg-accent">
                <i data-lucide="database" class="h-4 w-4"></i> تحويل لسجل
            </button>
            <button type="button" data-draft-action="discard" data-uuid="{{ $draft->uuid }}" data-url="{{ route('drafts.discard', $draft->uuid) }}"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-destructive/30 px-3 text-[12px] font-bold text-destructive transition-colors hover:bg-destructive/10">
                <i data-lucide="trash-2" class="h-4 w-4"></i> حذف
            </button>
        </div>
    </div>

    @if (! empty($fields))
        <div class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (array_slice($fields, 0, 6, true) as $key => $value)
                @include('drafts.partials.field', [
                    'key' => $key,
                    'label' => $key,
                    'value' => is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE),
                ])
            @endforeach
        </div>
    @endif
</div>
