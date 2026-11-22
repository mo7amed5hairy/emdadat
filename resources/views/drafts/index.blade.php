@extends('layouts.app')

@section('title', $user->isSystemAdmin() ? 'المسودات والصيانة' : 'مسوداتي')
@section('page-title', $user->isSystemAdmin() ? 'المسودات والصيانة' : 'مسوداتي')
@section('page-subtitle', $user->isSystemAdmin() ? 'استعادة ما كتبته قبل انقطاع الكهرباء أو closure المتصفح' : 'مسوداتك المحفوظة تلقائيًا قبل أي حفظ نهائي')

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
                <span class="rounded-lg bg-muted px-3 py-1.5 text-[12px] font-bold text-muted-foreground">{{ $mine->count() }}</span>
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
                <div class="border-b border-border px-5 py-4">
                    <h2 class="text-[15px] font-bold text-foreground">مسودات المستخدمين الآخرين</h2>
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
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-draft-action]');
            if (!btn) return;
            const uuid = btn.dataset.uuid;
            const action = btn.dataset.draftAction;
            const url = btn.dataset.url;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (action === 'restore') {
                if (window.emdadatDraftsAPI) window.emdadatDraftsAPI.restore(uuid);
                setTimeout(function () {
                    window.location.href = btn.dataset.target + '?draft=' + encodeURIComponent(uuid);
                }, 250);
                return;
            }

            if (action === 'discard' || action === 'finalize') {
                if (!window.confirm(action === 'discard' ? 'هل تريد حذف هذه المسودة نهائيًا؟' : 'هل تريد تحويل المسودة إلى سجل حقيقي؟')) return;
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
                        window.alert(res.d.message || 'تعذر تنفيذ الطلب.');
                    }
                })
                .catch(function () { window.alert('تعذر تنفيذ الطلب، حاول مرة أخرى.'); });
            }
        });
    </script>
@endpush
