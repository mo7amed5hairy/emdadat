@extends('layouts.app')

@section('title', $user->isSystemAdmin() ? 'المسودات والصيانة' : 'مسوداتي')
@section('page-title', $user->isSystemAdmin() ? 'المسودات والصيانة' : 'مسوداتي')
@section('page-subtitle', $user->isSystemAdmin() ? 'استعادة ما كتبته قبل انقطاع الكهرباء أو إغلاق المتصفح' : 'مسوداتك المحفوظة تلقائيًا قبل أي حفظ نهائي')

@section('content')
    <div class="space-y-6">
        @if (session('success'))
            <div class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-[13px] font-semibold text-emerald-600">
                {{ session('success') }}
            </div>
        @endif
        @if (session('error'))
            <div class="rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-[13px] font-semibold text-destructive">
                {{ session('error') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
            <div class="flex items-center justify-between border-b border-border px-5 py-4">
                <div>
                    <h2 class="text-[15px] font-bold text-foreground">مسوداتي</h2>
                    <p class="mt-0.5 text-[12px] text-muted-foreground">تظهر هنا البيانات التي لم تُحفظ بعد.</p>
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    <span class="rounded-lg bg-muted px-3 py-1.5 text-[12px] font-bold text-muted-foreground">{{ $mine->count() }}</span>
                    @if ($mine->isNotEmpty())
                        <button type="button" data-bulk-action="finalize-all" data-scope="mine" data-url="{{ route('drafts.finalize-all') }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-[12px] font-bold text-primary-foreground transition-opacity hover:opacity-90">
                            <i data-lucide="database" class="h-4 w-4"></i> استعادة الكل
                        </button>
                        <button type="button" data-bulk-action="discard-all" data-scope="mine" data-url="{{ route('drafts.discard-all') }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-destructive/30 px-3 text-[12px] font-bold text-destructive transition-colors hover:bg-destructive/10">
                            <i data-lucide="trash-2" class="h-4 w-4"></i> حذف الكل
                        </button>
                    @endif
                </div>
            </div>

            @if ($mine->isEmpty())
                <div class="px-5 py-12 text-center">
                    <i data-lucide="file-check-2" class="mx-auto h-10 w-10 text-muted-foreground/50"></i>
                    <p class="mt-3 text-[13px] font-semibold text-muted-foreground">لا توجد مسودات معلّقة.</p>
                </div>
            @else
                <div class="divide-y divide-border">
                    @foreach ($mine as $draft)
                        @include('drafts.partials.draft-row', ['draft' => $draft, 'mine' => true])
                    @endforeach
                </div>
            @endif
        </section>

        @if ($user->isSystemAdmin() && $others->isNotEmpty())
            <section class="overflow-hidden rounded-2xl border border-border bg-card shadow-card">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 class="text-[15px] font-bold text-foreground">مسودات المستخدمين الآخرين</h2>
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <span class="rounded-lg bg-muted px-3 py-1.5 text-[12px] font-bold text-muted-foreground">{{ $others->count() }}</span>
                        <button type="button" data-bulk-action="finalize-all" data-scope="others" data-url="{{ route('drafts.finalize-all') }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-[12px] font-bold text-primary-foreground transition-opacity hover:opacity-90">
                            <i data-lucide="database" class="h-4 w-4"></i> استعادة الكل
                        </button>
                        <button type="button" data-bulk-action="discard-all" data-scope="others" data-url="{{ route('drafts.discard-all') }}"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-destructive/30 px-3 text-[12px] font-bold text-destructive transition-colors hover:bg-destructive/10">
                            <i data-lucide="trash-2" class="h-4 w-4"></i> حذف الكل
                        </button>
                    </div>
                </div>
                <div class="divide-y divide-border">
                    @foreach ($others as $draft)
                        @include('drafts.partials.draft-row', ['draft' => $draft, 'mine' => false])
                    @endforeach
                </div>
            </section>
        @endif

        @if ($user->isSystemAdmin())
            @include('drafts.partials.maintenance-card')
            @include('drafts.partials.backup-card')
        @endif

        @include('drafts.partials.draft-editor', ['config' => $editor])
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('click', function (e) {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            const bulk = e.target.closest('[data-bulk-action]');
            if (bulk) {
                const action = bulk.dataset.bulkAction;
                const scope = bulk.dataset.scope;
                const label = scope === 'others' ? 'مسودات المستخدمين الآخرين' : 'مسوداتك';
                const question = action === 'discard-all'
                    ? 'هل تريد حذف كل ' + label + ' نهائيًا؟'
                    : 'هل تريد استعادة كل ' + label + ' وتخزينها في قاعدة البيانات؟';

                if (!window.confirm(question)) return;
                if (window.emdadat) {
                    window.emdadat.setButtonLoading(bulk, action === 'discard-all' ? 'جارٍ الحذف...' : 'جارٍ الاستعادة...');
                } else {
                    bulk.disabled = true;
                }

                fetch(bulk.dataset.url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ scope: scope }),
                })
                .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, d: d }; }); })
                .then(function (res) {
                    if (res.d.ok) {
                        (res.d.uuids || []).forEach(function (uuid) {
                            if (window.emdadatDraftsAPI) window.emdadatDraftsAPI.discard(uuid);
                        });
                        if (res.d.failed > 0) window.alert(res.d.message || 'بعض المسودات لم تُستعاد.');
                        window.location.reload();
                    } else {
                        bulk.disabled = false;
                        if (window.emdadat) window.emdadat.clearButtonLoading(bulk);
                        window.alert(res.d.message || 'تعذر تنفيذ الطلب.');
                    }
                })
                .catch(function () {
                    bulk.disabled = false;
                    if (window.emdadat) window.emdadat.clearButtonLoading(bulk);
                    window.alert('تعذر تنفيذ الطلب، حاول مرة أخرى.');
                });
                return;
            }

            const btn = e.target.closest('[data-draft-action]');
            if (!btn) return;
            const uuid = btn.dataset.uuid;
            const action = btn.dataset.draftAction;
            const url = btn.dataset.url;
            const isDelete = action === 'discard';

            if (isDelete || action === 'finalize') {
                const question = isDelete
                    ? 'هل تريد حذف هذه المسودة نهائيًا؟'
                    : 'هل تريد استعادة هذه المسودة وتخزينها في قاعدة البيانات؟';
                if (!window.confirm(question)) return;
                if (window.emdadat) {
                    window.emdadat.setButtonLoading(btn, isDelete ? 'جارٍ الحذف...' : 'جارٍ الاستعادة...');
                }

                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                })
                .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, d: d }; }); })
                .then(function (res) {
                    if (res.d.ok) {
                        if (window.emdadatDraftsAPI) window.emdadatDraftsAPI.discard(uuid);
                        window.location.reload();
                    } else {
                        if (window.emdadat) window.emdadat.clearButtonLoading(btn);
                        window.alert(res.d.message || 'تعذر تنفيذ الطلب.');
                    }
                })
                .catch(function () {
                    if (window.emdadat) window.emdadat.clearButtonLoading(btn);
                    window.alert('تعذر تنفيذ الطلب، حاول مرة أخرى.');
                });
            }
        });
    </script>
@endpush
