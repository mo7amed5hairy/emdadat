@extends('layouts.app')

@section('title', 'أذون تسليم مسعّر')
@section('description', 'جدول متابعة أذون التسليم المسعّرة مع إضافة إذن تسليم جديد.')

@section('page-title', 'أذون تسليم مسعّر')
@section('page-subtitle', 'متابعة وتسجيل أذون التسليم المسعّرة الصادرة للشركات')

@section('content')
    @php
        $companiesJson = $companies->map(fn($c) => ['value' => $c->id, 'label' => $c->name]);
        $usersJson = $users->map(fn($u) => ['value' => $u->id, 'label' => $u->name]);
        $total = \App\Models\PricedDeliveryPermit::count();
        $totalAmount = \App\Models\PricedDeliveryPermit::sum('delivery_amount');
        $done = \App\Models\PricedDeliveryPermit::where('status', 'تم الصرف')->count();
        $pending = \App\Models\PricedDeliveryPermit::where('status', '!=', 'تم الصرف')->count();
    @endphp

    <!-- بطاقات الإحصائيات -->
    <div class="mb-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="flex items-center gap-3 rounded-xl border border-border bg-card p-4 shadow-soft">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand/10 text-primary">
                <i data-lucide="receipt" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-[11px] font-semibold text-muted-foreground">إجمالي الأذون</p>
                <p id="stat-total" class="text-lg font-extrabold text-foreground">{{ number_format($total) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl border border-border bg-card p-4 shadow-soft">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-gold/15 text-gold-foreground">
                <i data-lucide="hand-coins" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-[11px] font-semibold text-muted-foreground">إجمالي قيم الأذون</p>
                <p id="stat-total-amount" class="text-lg font-extrabold text-foreground">
                    {{ number_format($totalAmount, 2) }} ج.م</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl border border-border bg-card p-4 shadow-soft">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-success/15 text-success">
                <i data-lucide="badge-check" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-[11px] font-semibold text-muted-foreground">أذون تم صرفها</p>
                <p id="stat-done" class="text-lg font-extrabold text-foreground">{{ number_format($done) }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl border border-border bg-card p-4 shadow-soft">
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-gold/20 text-gold-foreground">
                <i data-lucide="clock" class="h-5 w-5"></i>
            </span>
            <div>
                <p class="text-[11px] font-semibold text-muted-foreground">أذون لم يتم صرفها</p>
                <p id="stat-pending" class="text-lg font-extrabold text-foreground">{{ number_format($pending) }}</p>
            </div>
        </div>
    </div>

    <!-- رأس الجدول وزر الإضافة -->
    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-sm font-bold text-foreground">سجل أذون التسليم المسعّرة</h2>
        <button type="button" id="add-btn"
            class="inline-flex h-9 items-center gap-2 rounded-lg bg-brand px-4 text-[13px] font-bold text-primary-foreground shadow-soft transition-transform hover:-translate-y-0.5">
            <i data-lucide="file-plus" class="h-4 w-4"></i>
            إضافة إذن تسليم مسعّر
        </button>
    </div>

    <!-- الجدول -->
    <div id="notes-table"></div>

    <!-- ===== مودال إضافة إذن تسليم مسعّر ===== -->
    @include('priced-delivery-permits._add-modal', ['idPrefix' => ''])

    <script>
        window.emdadat_data = {
            companies: {!! $companiesJson->toJson() !!},
            users: {!! $usersJson->toJson() !!},
            currentUserId: {{ auth()->id() ?? 'null' }},
            loadUrl: "{{ route('priced-delivery-permits.index') }}",
            storeUrl: "{{ route('priced-delivery-permits.store') }}",
            updateUrl: "{{ route('priced-delivery-permits.update', ':id') }}",
            lookupUrl: "{{ route('supply-requests.lookup') }}",
            companiesQuickAddUrl: "{{ route('companies.quick-add') }}",
            permittedFields: {!! json_encode($permittedFields) !!},
        };
    </script>
@endsection

@push('scripts')
    <script>
        (function () {
            const D = window.emdadat_data;
            if (!D) return;
            const boot = function () {
                const E = window.emdadat;
                if (!E) return;

                /* ====== متغيرات عامة ====== */
                let currentTable = null;
                let editing = null;   // معرّف الإذن عند التعديل
                let formCount = 0;    // عداد الفورمات المضافة

                /* ====== الجدول ====== */
                function statusBadge(status) {
                    const done = status === "تم الصرف";
                    return `<span class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-[12px] font-semibold ${done ? "bg-success/15 text-success" : "bg-gold/20 text-gold-foreground"}">${E.icon("badge-check", "h-3.5 w-3.5")}${status}</span>`;
                }

                function updateStats() {
                    const el = {
                        total: document.getElementById("stat-total"),
                        amount: document.getElementById("stat-total-amount"),
                        done: document.getElementById("stat-done"),
                        pending: document.getElementById("stat-pending"),
                    };
                    if (!el.total) return;
                    const payload = currentTable && currentTable._lastPayload;
                    if (payload) {
                        el.total.textContent = Number(payload.total).toLocaleString('en-US');
                        el.amount.textContent = E.formatMoney(payload.grandTotal);
                        el.done.textContent = Number(payload.doneCount).toLocaleString('en-US');
                        el.pending.textContent = Number(payload.pendingCount).toLocaleString('en-US');
                    }
                }

                const columns = [
                    { key: "noteNo", header: "رقم إذن التسليم" },
                    { key: "supplyNo", header: "رقم الإمداد" },
                    { key: "amount", header: "قيمة إذن التسليم", render: (r) => `<span class="font-semibold text-primary">${E.formatMoney(r.amount)}</span>` },
                    { key: "issueDate", header: "تاريخ إصدار الإذن" },
                    { key: "company", header: "اسم الشركة" },
                    { key: "formDate", header: "تاريخ تحرير الاستمارة/الصرف" },
                    { key: "status", header: "حالة الإذن", render: (r) => statusBadge(r.status) },
                    { key: "fullyDelivered", header: "حالة التوريد", render: (r) => r.fullyDelivered ? '<span class="rounded-md bg-success/15 px-2 py-1 text-[12px] font-semibold text-success">تم بالكامل</span>' : '<span class="text-muted-foreground/50">—</span>' },
                    { key: "addedBy", header: "أُضيف بواسطة", render: (r) => `<span class="text-muted-foreground">${r.addedBy}</span>` },
                    { key: "actions", header: "الإجراءات", width: "140px", render: (r) => r.actions },
                ];

                function renderTable() {
                    currentTable = E.renderServerTable(document.getElementById("notes-table"), columns, {
                        loadUrl: D.loadUrl,
                        exportName: "أذونات الصرف المسعرة",
                        searchable: true,
                        onLoaded: (payload) => {
                            currentTable._lastPayload = payload;
                            updateStats();
                            window.lucide.createIcons();
                        },
                    });
                }

                function getRow(id) {
                    const payload = currentTable && currentTable._lastPayload;
                    return payload ? payload.rows.find((r) => String(r.id) === String(id)) : null;
                }

                /* ====== مودال العرض ====== */
                function showViewModal(row) {
                    const rows = [
                        ["رقم إذن التسليم", row.noteNo],
                        ["رقم الإمداد", row.supplyNo],
                        ["قيمة إذن التسليم", E.formatMoney(row.amount)],
                        ["تاريخ إصدار الإذن", row.issueDate],
                        ["اسم الشركة", row.company],
                        ["تاريخ تحرير الاستمارة/الصرف", row.formDate],
                        ["حالة الإذن", row.status],
                        ["حالة التوريد", row.fullyDelivered ? "تم بالكامل" : "—"],
                        ["أُضيف بواسطة", row.addedBy],
                    ];
                    const html = rows.map(([k, v]) =>
                        `<div style="display:flex;justify-content:space-between;gap:12px;padding:7px 10px;border-radius:8px;background:#f1f5f9;text-align:right"><span style="color:#64748b;font-size:13px;font-weight:600">${k}</span><span style="color:#0f172a;font-size:13px;font-weight:700">${v ?? "—"}</span></div>`
                    ).join("");
                    Swal.fire({
                        title: "بيانات إذن التسليم المسعّر",
                        html: `<div dir="rtl" style="display:grid;gap:6px">${html}</div>`,
                        width: 480,
                        confirmButtonText: "إغلاق",
                        confirmButtonColor: "#0f766e",
                    });
                }

                /* ====== مودال التعديل — يستخدم الفورمة الأولى ====== */
                function setEditModalMode(isEdit) {
                    document.getElementById("modal-title").textContent = isEdit ? "تعديل إذن تسليم مسعّر" : "إضافة إذن تسليم مسعّر";
                    document.getElementById("modal-subtitle").textContent = isEdit ? "قم بتحديث بيانات إذن التسليم" : "قم بإدخال بيانات إذن التسليم المسعّر الجديد";
                    // زر إضافة إذن آخر يُخفى أثناء التعديل
                    document.getElementById("add-another-btn").style.display = isEdit ? "none" : "";
                    window.lucide.createIcons();
                }

                /* ====== أحداث الجدول (عرض / تعديل) ====== */
                document.addEventListener("click", (e) => {
                    const viewBtn = e.target.closest("#notes-table [data-view]");
                    if (viewBtn) {
                        const row = getRow(viewBtn.getAttribute("data-view"));
                        if (row) showViewModal(row);
                        return;
                    }
                    const editBtn = e.target.closest("#notes-table [data-edit]");
                    if (!editBtn) return;
                    const row = getRow(editBtn.getAttribute("data-edit"));
                    if (!row) return;

                    editing = row.id;
                    openModal_edit(row);
                });

                /* ====== فتح المودال في وضع الإضافة ====== */
                document.getElementById("add-btn").addEventListener("click", () => {
                    editing = null;
                    resetModal();
                    setEditModalMode(false);
                    addFormBlock(); // أضف أول فورمة
                    refreshSaveButtons();
                    E.openModal("add-modal");
                });

                /* ====== فتح المودال في وضع التعديل ====== */
                function openModal_edit(row) {
                    resetModal();
                    setEditModalMode(true);
                    const block = addFormBlock();
                    const inst = block._permitInst;
                    // ملء البيانات
                    inst.supplyInput.value = row.supplyNo || "";
                    inst.lastLookedUp = row.supplyNo || "";
                    block.querySelector(".note-no-input").value = row.noteNo || "";
                    block.querySelector(".issue-date-input").value = row.issueDate || "";
                    block.querySelector(".form-date-input").value = row.formDate || "";
                    block.querySelector(".status-select").value = row.status || "";
                    block.querySelector(".fully-delivered-chk").checked = !!row.fullyDelivered;
                    block.querySelector(".amount-input").value = row.amount != null ? Number(row.amount) : "";
                    inst.companySelectRef = E.createSearchableSelect(block.querySelector(".ss-company-slot"), D.companies, {
                        placeholder: "ابحث واختر الشركة...",
                        value: String(row.companyId || ""),
                    });
                    inst.userSelectRef = E.createSearchableSelect(block.querySelector(".ss-user-slot"), D.users, {
                        placeholder: "ابحث واختر المستخدم...",
                        value: String(row.assignedToId || ""),
                    });
                    // اخفِ زر الحذف (وحيدة)
                    block.querySelector(".remove-form-btn").classList.add("hidden");
                    applyPermissionsToBlock(block);
                    // في وضع التعديل، استخدم زر حفظ الكل مع نص "حفظ التعديلات"
                    const saveAllBtn = document.getElementById("save-all-btn");
                    saveAllBtn.classList.remove("hidden");
                    saveAllBtn.innerHTML = '<i data-lucide="save" class="h-4 w-4"></i> حفظ التعديلات';
                    refreshSaveButtons();
                    window.lucide.createIcons();
                    E.openModal("add-modal");
                }

                /* ====== إعادة تعيين المودال ====== */
                function resetModal() {
                    formCount = 0;
                    const container = document.getElementById("forms-container");
                    container.innerHTML = "";
                    document.getElementById("save-all-btn").classList.add("hidden");
                }

                /* ====== منطق الصلاحيات لكل block ====== */
                function applyPermissionsToBlock(block) {
                    const pf = D.permittedFields;
                    // إخفاء حقل المستخدم لمن لديه صلاحيات كاملة
                    const userWrap = block.querySelector(".field-wrap-user");
                    if (userWrap) userWrap.style.display = pf === null ? "none" : "";
                    if (!pf) return;
                    const allowed = new Set(pf);
                    const fieldMap = {
                        delivery_amount: ".amount-input",
                        supply_request_number: ".supply-no-input",
                        delivery_permit_number: ".note-no-input",
                        issue_date: ".issue-date-input",
                        company_id: ".ss-company-slot",
                        form_date: ".form-date-input",
                        status: ".status-select",
                        fully_delivered: ".fully-delivered-chk",
                    };
                    Object.entries(fieldMap).forEach(([field, sel]) => {
                        const el = block.querySelector(sel);
                        if (!el) return;
                        const wrap = el.closest(".field-wrap");
                        if (wrap) wrap.style.display = allowed.has(field) ? "" : "none";
                    });
                }

                /* ====== إضافة block فورمة جديدة ====== */
                function addFormBlock(prefillData) {
                    const tpl = document.getElementById("permit-form-tpl");
                    const clone = tpl.content.cloneNode(true);
                    const block = clone.querySelector(".permit-form-block");
                    const idx = formCount++;
                    block.dataset.index = idx;

                    // ترقيم
                    const label = block.querySelector(".form-block-label");
                    label.textContent = idx === 0 ? "الإذن الأول" : `الإذن ${idx + 1}`;

                    // زر الحذف — يظهر فقط للنسخ الإضافية
                    const removeBtn = block.querySelector(".remove-form-btn");
                    if (idx > 0) {
                        removeBtn.classList.remove("hidden");
                        removeBtn.addEventListener("click", () => {
                            block.remove();
                            relabelBlocks();
                            refreshSaveButtons();
                        });
                    }

                    // منطق البحث عن رقم الإمداد
                    const supplyInput = block.querySelector(".supply-no-input");
                    const infoBox = block.querySelector(".supply-info-box");
                    let lastLookedUp = "";

                    const inst = { supplyInput, infoBox, lastLookedUp: "", companySelectRef: null, userSelectRef: null, supplyData: null };
                    block._permitInst = inst;

                    function hideBox() {
                        infoBox.classList.add("hidden");
                        [".sr-type", ".sr-number", ".sr-hospital", ".sr-department", ".sr-link", ".sr-category", ".sr-amount", ".sr-date", ".sr-permits-count", ".sr-delivered", ".sr-remaining"]
                            .forEach(s => { const el = infoBox.querySelector(s); if (el) el.value = ""; });
                        const rem = infoBox.querySelector(".sr-remaining");
                        if (rem) { rem.classList.remove("text-destructive"); rem.classList.add("text-success"); }
                        inst.supplyData = null;
                    }

                    function fillBox(d) {
                        inst.supplyData = d;
                        [[".sr-type", "request_type"], [".sr-number", "supply_request_number"], [".sr-hospital", "hospital"],
                        [".sr-department", "department"], [".sr-link", "financial_link"], [".sr-category", "financial_category"]]
                            .forEach(([s, k]) => { const el = infoBox.querySelector(s); if (el) el.value = d[k] || "—"; });
                        const amtEl = infoBox.querySelector(".sr-amount"); if (amtEl) amtEl.value = E.formatMoney(d.amount);
                        const dtEl = infoBox.querySelector(".sr-date"); if (dtEl) dtEl.value = d.request_date || "—";
                        const cntEl = infoBox.querySelector(".sr-permits-count"); if (cntEl) cntEl.value = d.permits_count != null ? Number(d.permits_count).toLocaleString('en-US') : "—";
                        const dlvEl = infoBox.querySelector(".sr-delivered"); if (dlvEl) dlvEl.value = E.formatMoney(d.delivered_amount);
                        const remEl = infoBox.querySelector(".sr-remaining");
                        if (remEl) {
                            remEl.value = E.formatMoney(d.remaining);
                            const v = Math.round((Number(d.remaining) || 0) * 100) / 100;
                            remEl.classList.toggle("text-success", v > 0);
                            remEl.classList.toggle("text-destructive", v <= 0);
                        }
                        infoBox.classList.remove("hidden");
                        refreshSaveButtons();
                    }

                    async function doLookup(number) {
                        try {
                            const res = await fetch(D.lookupUrl + "?" + new URLSearchParams({ number }), {
                                headers: { "Accept": "application/json", "X-Requested-With": "XMLHttpRequest" },
                            });
                            if (!res.ok) throw new Error("lookup failed");
                            const payload = await res.json();
                            if (payload.found) {
                                fillBox(payload.data);
                                window.lucide.createIcons();
                            } else {
                                hideBox();
                                Swal.fire({ icon: "error", title: "غير موجود", text: payload.message || "طلب الإمداد بهذا الرقم غير موجود أو غير صحيح.", confirmButtonText: "حسنًا", confirmButtonColor: "#b45309" });
                            }
                        } catch (err) { /* تجاهل */ }
                    }

                    function triggerLookup() {
                        const val = supplyInput.value.trim();
                        if (!val) { hideBox(); inst.lastLookedUp = ""; refreshSaveButtons(); return; }
                        if (val === inst.lastLookedUp) return;
                        inst.lastLookedUp = val;
                        doLookup(val);
                    }

                    supplyInput.addEventListener("input", () => {
                        const val = supplyInput.value.trim();
                        if (!val) { hideBox(); refreshSaveButtons(); }
                        else if (val !== inst.lastLookedUp) { hideBox(); refreshSaveButtons(); }
                    });
                    supplyInput.addEventListener("blur", triggerLookup);
                    supplyInput.addEventListener("keydown", (e) => { if (e.key === "Enter") { e.preventDefault(); triggerLookup(); } });

                    // الشركة والمستخدم
                    inst.companySelectRef = E.createSearchableSelect(block.querySelector(".ss-company-slot"), D.companies, { placeholder: "ابحث واختر الشركة..." });
                    inst.userSelectRef = E.createSearchableSelect(block.querySelector(".ss-user-slot"), D.users, {
                        placeholder: "ابحث واختر المستخدم...",
                        value: D.currentUserId ? String(D.currentUserId) : "",
                    });

                    // الصلاحيات
                    applyPermissionsToBlock(block);

                    // حفظ مستقل (زر خاص بالفورمة)
                    const saveOwnBtn = block.querySelector(".save-own-btn");
                    const innerForm = block.querySelector(".add-form-inner");
                    innerForm.addEventListener("submit", async (e) => {
                        e.preventDefault();
                        await submitBlock(block, saveOwnBtn);
                    });

                    // Pre-fill إذا تم تمرير بيانات (clone)
                    if (prefillData) {
                        supplyInput.value = prefillData.supply_request_number || "";
                        inst.lastLookedUp = supplyInput.value;
                        fillBox(prefillData);
                    }

                    document.getElementById("forms-container").appendChild(block);
                    window.lucide.createIcons();
                    return block;
                }

                /* ====== إعادة ترقيم الـ blocks بعد الحذف ====== */
                function relabelBlocks() {
                    const labels = ["الإذن الأول", "الإذن الثاني", "الإذن الثالث", "الإذن الرابع", "الإذن الخامس"];
                    document.querySelectorAll(".permit-form-block").forEach((b, i) => {
                        const lbl = b.querySelector(".form-block-label");
                        if (lbl) lbl.textContent = labels[i] ?? `الإذن ${i + 1}`;
                        b.dataset.index = i;
                        const removeBtn = b.querySelector(".remove-form-btn");
                        if (removeBtn) removeBtn.classList.toggle("hidden", i === 0);
                    });
                    formCount = document.querySelectorAll(".permit-form-block").length;
                }

                /* ====== منطق أزرار الحفظ (مستقل / موحد) ====== */
                function refreshSaveButtons() {
                    const blocks = [...document.querySelectorAll(".permit-form-block")];
                    if (!blocks.length) return;

                    // أخفِ دائماً أزرار الحفظ الفردية
                    blocks.forEach(b => b.querySelector(".save-own-btn")?.classList.add("hidden"));

                    // أظهر زر حفظ الكل دائماً
                    const saveAllBtn = document.getElementById("save-all-btn");
                    saveAllBtn.classList.remove("hidden");

                    // تغيير النص بناءً على عدد الفورمات (إلا إذا كنا في وضع التعديل)
                    if (!editing) {
                        if (blocks.length === 1) {
                            saveAllBtn.innerHTML = '<i data-lucide="save" class="h-4 w-4"></i> حفظ';
                        } else {
                            saveAllBtn.innerHTML = '<i data-lucide="save" class="h-4 w-4"></i> حفظ الكل';
                        }
                    }

                    window.lucide.createIcons();
                }

                /* ====== إرسال فورمة واحدة ====== */
                async function submitBlock(block, btn) {
                    const inst = block._permitInst;
                    const data = {
                        assigned_to: block.querySelector(".ss-user-slot")?.dataset.value || "",
                        delivery_amount: block.querySelector(".amount-input")?.value || "",
                        supply_request_number: inst.supplyInput?.value.trim() || "",
                        delivery_permit_number: block.querySelector(".note-no-input")?.value.trim() || "",
                        issue_date: block.querySelector(".issue-date-input")?.value || "",
                        company_id: block.querySelector(".ss-company-slot")?.dataset.value || "",
                        form_date: block.querySelector(".form-date-input")?.value || "",
                        status: block.querySelector(".status-select")?.value || "",
                        fully_delivered: block.querySelector(".fully-delivered-chk")?.checked ? 1 : 0,
                    };

                    btn.disabled = true;
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<span class="spinner"></span> جارٍ الحفظ...';

                    try {
                        const url = editing ? D.updateUrl.replace(":id", editing) : D.storeUrl;
                        const method = editing ? "PUT" : "POST";
                        const res = await E.request(url, { method, body: data });
                        if (res.ok === false) {
                            E.toast(res.message || "من فضلك أكمل الحقول المطلوبة.", "error");
                            return false;
                        }
                        return true;
                    } catch (err) {
                        if (!/Session expired/.test(err.message)) E.toast(err.message || "تعذر الحفظ", "error");
                        return false;
                    } finally {
                        btn.disabled = false;
                        btn.innerHTML = originalHtml;
                        window.lucide.createIcons();
                    }
                }

                /* ====== زر حفظ الكل ====== */
                document.getElementById("save-all-btn").addEventListener("click", async () => {
                    const blocks = [...document.querySelectorAll(".permit-form-block")];
                    const saveAllBtn = document.getElementById("save-all-btn");
                    saveAllBtn.disabled = true;
                    const originalHtml = saveAllBtn.innerHTML;
                    saveAllBtn.innerHTML = '<span class="spinner"></span> جارٍ الحفظ...';

                    let allOk = true;
                    for (const block of blocks) {
                        const ok = await submitBlock(block, saveAllBtn);
                        if (!ok) { allOk = false; break; }
                    }

                    saveAllBtn.disabled = false;
                    saveAllBtn.innerHTML = originalHtml;
                    window.lucide.createIcons();

                    if (allOk) {
                        E.toast(`تمت إضافة ${blocks.length} إذن تسليم بنجاح`, "success");
                        E.closeModal("add-modal");
                        renderTable();
                    }
                });

                /* ====== زر إضافة إذن آخر ====== */
                document.getElementById("add-another-btn").addEventListener("click", () => {
                    // جلب بيانات أول فورمة للـ prefill
                    const firstBlock = document.querySelector(".permit-form-block");
                    const prefill = firstBlock?._permitInst?.supplyData ?? null;
                    addFormBlock(prefill);
                    refreshSaveButtons();
                    // scroll لآخر فورمة
                    const last = document.querySelector(".permit-form-block:last-child");
                    if (last) last.scrollIntoView({ behavior: "smooth", block: "start" });
                });

                /* ====== أحداث الحذف من الجدول ====== */
                E.initDeleteHandlers(() => currentTable);
                renderTable();

                /* ====== إضافة سريعة للشركة — تعمل على أول slot ====== */
                E.attachQuickAdd(".ss-company-slot", () => {
                    const firstBlock = document.querySelector(".permit-form-block");
                    return firstBlock?._permitInst?.companySelectRef;
                }, {
                    url: D.companiesQuickAddUrl,
                    label: "الشركة",
                    addLabel: "إضافة شركة جديدة",
                    placeholder: "مثال: شركة الدواء الحديثة",
                });
            };
            document.addEventListener('DOMContentLoaded', boot);
        })();
    </script>
@endpush