<section class="rounded-2xl border border-border bg-card p-5 shadow-card">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="text-[15px] font-bold text-foreground">النسخ الاحتياطي</h2>
            <p class="mt-0.5 text-[12px] text-muted-foreground">نسخة من ملفات المشروع وقاعدة البيانات في ملف ZIP واحد.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" id="backup-now-btn"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary px-3 text-[12px] font-bold text-primary-foreground transition-opacity hover:opacity-90">
                <i data-lucide="database-backup" class="h-4 w-4"></i> نسخة احتياطية الآن
            </button>
            <button type="button" id="backup-external-btn"
                class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-card px-3 text-[12px] font-bold text-foreground transition-colors hover:bg-accent">
                <i data-lucide="hard-drive-download" class="h-4 w-4"></i> نسخ إلى E:
            </button>
        </div>
    </div>

    <div id="backup-status-box" class="mt-4 rounded-lg border border-border bg-muted/30 px-4 py-3 text-[12px] text-muted-foreground">
        جارٍ تحميل حالة النسخ الاحتياطي...
    </div>
    <p id="backup-result" class="mt-3 text-[12px] font-semibold text-foreground"></p>
    <p class="mt-2 text-[11px] text-muted-foreground">النسخة تحتوي على ملف .env (به كلمات المرور)، خزّنها في مكان آمن. الاحتفاظ 14 يومًا.</p>
</section>

@push('scripts')
    <script>
        (function () {
            const statusBox = document.getElementById('backup-status-box');
            const result = document.getElementById('backup-result');
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            function show(text, isError) {
                if (!result) return;
                result.textContent = text;
                result.className = 'mt-3 text-[12px] font-semibold ' + (isError ? 'text-destructive' : 'text-emerald-600');
            }

            function loadStatus() {
                fetch('{{ route('backup.status') }}', {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                    credentials: 'same-origin',
                })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (!statusBox) return;
                    if (!d.ok) { statusBox.textContent = 'تعذر تحميل الحالة.'; return; }
                    const s = d.status;
                    if (!s.enabled) { statusBox.textContent = 'النسخ الاحتياطي معطّل من الإعدادات.'; return; }
                    if (!s.latest) { statusBox.textContent = 'لا توجد نسخة احتياطية بعد.'; return; }
                    statusBox.textContent = 'آخر نسخة: ' + s.latest.file + ' — ' + s.latest.size_label + ' — ' + s.latest.time + ' — العدد: ' + s.count;
                    if (s.last_error) show(s.last_error, true);
                })
                .catch(function () { if (statusBox) statusBox.textContent = 'تعذر تحميل الحالة.'; });
            }

            function post(url, btn) {
                if (!btn) return;
                btn.disabled = true;
                fetch(url, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                })
                .then(function (r) { return r.json().catch(function () { return {}; }).then(function (d) { return { ok: r.ok, d: d }; }); })
                .then(function (res) {
                    show(res.d.message || 'تعذر تنفيذ الطلب.', !res.d.ok || !res.ok);
                    if (res.d.ok) loadStatus();
                })
                .catch(function () { show('تعذر تنفيذ الطلب، حاول مرة أخرى.', true); })
                .finally(function () { btn.disabled = false; });
            }

            document.getElementById('backup-now-btn')?.addEventListener('click', function () { post('{{ route('backup.now') }}', this); });
            document.getElementById('backup-external-btn')?.addEventListener('click', function () { post('{{ route('backup.external') }}', this); });
            loadStatus();
        })();
    </script>
@endpush
