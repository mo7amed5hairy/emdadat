<section class="rounded-2xl border border-border bg-card p-5 shadow-card">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-[15px] font-bold text-foreground">تنظيف المسودات القديمة</h2>
            <p class="mt-0.5 text-[12px] text-muted-foreground">حذف المسودات المنتهية والأقدم من 30 يومًا.</p>
        </div>
        <button type="button" id="drafts-cleanup-btn"
            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-border bg-card px-3 text-[12px] font-bold text-foreground transition-colors hover:bg-accent">
            <i data-lucide="broom" class="h-4 w-4"></i> تنظيف الآن
        </button>
    </div>
    <p id="drafts-cleanup-result" class="mt-3 text-[12px] text-muted-foreground"></p>
</section>

@push('scripts')
    <script>
        document.getElementById('drafts-cleanup-btn')?.addEventListener('click', function () {
            const btn = this;
            if (window.emdadat) window.emdadat.setButtonLoading(btn, 'جارٍ التنفيذ...');
            else btn.disabled = true;
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            fetch('{{ route('drafts.cleanup') }}', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                const out = document.getElementById('drafts-cleanup-result');
                if (out) out.textContent = d.ok ? ('تم حذف ' + d.deleted + ' مسودة قديمة.') : (d.message || 'تعذر التنظيف.');
            })
            .catch(function () {
                const out = document.getElementById('drafts-cleanup-result');
                if (out) out.textContent = 'تعذر التنظيف، حاول مرة أخرى.';
            })
            .finally(function () {
                if (window.emdadat) window.emdadat.clearButtonLoading(btn);
                else btn.disabled = false;
            });
        });
    </script>
@endpush
