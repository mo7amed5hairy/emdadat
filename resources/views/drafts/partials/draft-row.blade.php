@php
    $fields = $draft->payload['fields'] ?? [];
    $labels = [
        'supply_request_number' => 'رقم طلب الإمداد',
        'serial' => 'مسلسل الطلب',
        'hospital_id' => 'المستشفى',
        'department_id' => 'القسم',
        'financial_link' => 'الارتباط المالي',
        'financial_category' => 'نوع الارتباط المالي',
        'amount' => 'قيمة طلب الإمداد',
        'request_date' => 'تاريخ ورود الطلب',
        'fiscal_year' => 'العام المالي',
        'irtibat_number' => 'رقم طلب الارتباط',
        'irtibat_date' => 'تاريخ الارتباط',
        'delivery_amount' => 'قيمة إذن التسليم',
        'delivery_permit_number' => 'رقم إذن التسليم',
        'issue_date' => 'تاريخ إصدار الإذن',
        'company_id' => 'الشركة',
        'form_date' => 'تاريخ تحرير الاستمارة/الصرف',
        'status' => 'حالة الإذن',
        'fully_delivered' => 'تم التوريد بالكامل',
        'name' => 'الاسم',
        'username' => 'اسم المستخدم',
    ];
    $editable = in_array($draft->type, ['supply_request', 'delivery_permit'], true);
@endphp
<div class="px-5 py-4" data-draft-row="{{ $draft->uuid }}">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-md bg-primary/10 px-2 py-1 text-[11px] font-bold text-primary">{{ $draft->type_label }}</span>
                <span data-role="draft-revision" class="text-[11px] text-muted-foreground">المراجعة رقم {{ $draft->revision }}</span>
                @if (! $mine)
                    <span class="text-[11px] text-muted-foreground">المستخدم: {{ $draft->user?->name ?? '—' }}</span>
                @endif
            </div>
            <h3 data-role="draft-title" class="mt-2 truncate text-[14px] font-bold text-foreground" dir="auto">{{ $draft->title ?: $draft->makeTitle() }}</h3>
            <p class="mt-1 text-[11px] text-muted-foreground">آخر تعديل: {{ $draft->updated_at?->format('Y-m-d H:i') ?? '—' }}</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($editable)
                <button type="button" data-draft-editor="edit" data-uuid="{{ $draft->uuid }}" data-type="{{ $draft->type }}"
                    data-payload-url="{{ route('drafts.payload', $draft->uuid) }}"
                    data-update-url="{{ route('drafts.update', $draft->uuid) }}"
                    data-finalize-url="{{ route('drafts.finalize', $draft->uuid) }}"
                    data-discard-url="{{ route('drafts.discard', $draft->uuid) }}"
                    class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-primary/30 bg-primary/5 px-3 text-[12px] font-bold text-primary transition-colors hover:bg-primary/10">
                    <i data-lucide="pencil" class="h-4 w-4"></i> تعديل المسودة
                </button>
            @endif
            <button type="button" data-draft-action="finalize" data-uuid="{{ $draft->uuid }}" data-url="{{ route('drafts.finalize', $draft->uuid) }}"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-[12px] font-bold text-primary-foreground transition-opacity hover:opacity-90">
                <i data-lucide="database" class="h-4 w-4"></i> استعادة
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
                    'label' => $labels[$key] ?? $key,
                    'value' => is_bool($value) ? ($value ? 'نعم' : 'لا') : (is_scalar($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE)),
                ])
            @endforeach
        </div>
    @endif
</div>
