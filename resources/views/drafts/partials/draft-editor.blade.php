@php $editorConfig = $config; @endphp

<!-- ===== محرّر المسودة: نفس فورمات الإدخال الحية ===== -->
<div id="draft-editor-modal"
    class="fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-foreground/45 p-4 backdrop-blur-sm"
    style="display:none" onclick="window.emdadat.closeOnBackdrop('draft-editor-modal', event)">
    <div class="animate-zoom-in my-8 w-full max-w-3xl rounded-2xl border border-border bg-card shadow-card">
        <div class="flex items-center justify-between gap-4 rounded-t-2xl bg-brand px-5 py-4 text-primary-foreground">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-foreground/15">
                    <i data-lucide="pencil" class="h-5 w-5"></i>
                </span>
                <div>
                    <h3 class="text-base font-bold">تعديل المسودة</h3>
                    <p id="draft-editor-subtitle" class="text-xs opacity-80">عدّل البيانات ثم احفظها أو استعدها.</p>
                </div>
            </div>
            <button type="button" onclick="window.emdadat.closeModal('draft-editor-modal')"
                class="grid h-9 w-9 place-items-center rounded-lg bg-primary-foreground/15 transition-colors hover:bg-primary-foreground/25"
                aria-label="إغلاق">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <div class="p-5">
            {{-- فورمة طلب الإمداد --}}
            <form id="draft-supply-form" class="space-y-4" style="display:none">
                @csrf
                <div class="grid gap-4 md:grid-cols-3">
                    <div id="de-user-wrap" class="field-wrap space-y-1.5 md:col-span-3">
                        <label class="block text-[13px] font-semibold text-foreground/85">المستخدم المالك للطلب (صاحب الطلب)</label>
                        <div id="de-user"></div>
                        <p class="text-[11px] text-muted-foreground">اختر المستخدم الذي سيتبع له هذا الطلب ويُكمِل باقي البيانات.</p>
                    </div>

                    <div id="de-field-supply_request_number" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">رقم طلب الإمداد</label>
                        <input id="de-f-request-no" name="supply_request_number" type="text" placeholder="مثال: SR-2026-1024"
                            class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                    </div>

                    <div id="de-field-serial" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">مسلسل الطلب</label>
                        <input id="de-f-serial" name="serial" type="text" placeholder="إدخال اختياري"
                            class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                    </div>

                    <div id="de-field-hospital_id" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">المستشفى</label>
                        <div id="de-ss-hospital"></div>
                    </div>

                    <div id="de-field-department_id" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">القسم</label>
                        <div id="de-ss-department"></div>
                    </div>

                    <div id="de-field-financial_link" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">الارتباط المالي</label>
                        <div id="de-ss-financial-link"></div>
                    </div>

                    <div id="de-field-financial_category" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">نوع الارتباط المالي <span class="text-[11px] text-muted-foreground">(اختر الارتباط المالي أولاً)</span></label>
                        <div id="de-ss-financial-category"></div>
                    </div>

                    <div id="de-field-amount" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">قيمة طلب الإمداد</label>
                        <input id="de-f-amount" name="amount" type="number" min="0" step="0.01" placeholder="مثال: 45000"
                            class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                    </div>

                    <div id="de-field-request_date" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">تاريخ ورود الطلب</label>
                        <input id="de-f-date" name="request_date" type="date"
                            class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35" />
                    </div>

                    <div id="de-field-fiscal_year" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">العام المالي</label>
                        <div class="relative">
                            <select id="de-f-fiscal-year" name="fiscal_year"
                                class="h-10 w-full appearance-none rounded-lg border border-input bg-card ps-3 pe-9 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35">
                                <option value="">اختر العام المالي...</option>
                                @for ($start = 2020; $start <= 2040; $start++)
                                    <option value="{{ $start }}-{{ $start + 1 }}">{{ $start }}-{{ $start + 1 }}</option>
                                @endfor
                            </select>
                            <i data-lucide="chevron-down" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                        </div>
                    </div>

                    <div id="de-field-irtibat_number" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">رقم طلب الارتباط</label>
                        <input id="de-f-irtibat-number" name="irtibat_number" type="text" placeholder="إدخال اختياري"
                            class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                    </div>

                    <div id="de-field-irtibat_date" class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">تاريخ الارتباط</label>
                        <input id="de-f-irtibat-date" name="irtibat_date" type="date"
                            class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35" />
                    </div>
                </div>
            </form>

            {{-- فورمة إذن التسعير --}}
            <form id="draft-permit-form" class="space-y-4" style="display:none">
                @csrf
                <div class="rounded-xl border border-border bg-card p-4">
                    <div class="grid gap-4 md:grid-cols-2">
                        <div id="de-permit-user-wrap" class="field-wrap-user space-y-1.5 md:col-span-2">
                            <label class="block text-[13px] font-semibold text-foreground/85">المستخدم المالك للإذن</label>
                            <div class="de-user-slot"></div>
                            <p class="text-[11px] text-muted-foreground">اختر المستخدم الذي سيتبع له هذا الإذن ويُكمِل باقي البيانات.</p>
                        </div>

                        <div id="de-permit-field-supply_request_number" class="field-wrap space-y-1.5 md:col-span-2">
                            <label class="block text-[13px] font-semibold text-foreground/85">رقم الإمداد</label>
                            <div class="relative">
                                <i data-lucide="search" class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                                <input id="de-permit-supply-no" name="supply_request_number" type="text"
                                    placeholder="اكتب رقم الإمداد للبحث..." autocomplete="off"
                                    class="de-supply-no-input h-10 w-full rounded-lg border border-input bg-card ps-3 pe-9 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                            </div>
                            <p class="text-[11px] text-muted-foreground">اكتب رقم طلب الإمداد ثم اضغط Enter أو انقر خارج الحقل ليُبحث عنه تلقائيًا.</p>
                        </div>

                        <div id="de-permit-info-box" class="de-supply-info-box hidden rounded-xl border border-gold/40 bg-gold/10 p-4 md:col-span-2">
                            <div class="mb-3 flex items-center gap-2">
                                <span class="grid h-7 w-7 place-items-center rounded-lg bg-gold/20 text-gold-foreground">
                                    <i data-lucide="package-search" class="h-4 w-4"></i>
                                </span>
                                <p class="text-[13px] font-bold text-gold-foreground">بيانات طلب الإمداد</p>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                @foreach ([['sr-type', 'نوع الطلب'], ['sr-number', 'رقم الإمداد'], ['sr-hospital', 'المستشفى'], ['sr-department', 'القسم'], ['sr-link', 'الجهة المالية'], ['sr-category', 'الفئة المالية'], ['sr-amount', 'قيمة الطلب'], ['sr-date', 'تاريخ الطلب'], ['sr-permits-count', 'عدد أذونات التسعير'], ['sr-delivered', 'المبلغ المورد'], ['sr-remaining', 'المتبقى']] as [$infoClass, $infoLabel])
                                    <div class="space-y-1">
                                        <label class="block text-[11px] font-semibold text-gold-foreground/80">{{ $infoLabel }}</label>
                                        <input type="text" readonly
                                            class="{{ $infoClass }} h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div id="de-permit-field-delivery_amount" class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">قيمة إذن التسليم</label>
                            <input id="de-permit-amount" name="delivery_amount" type="number" min="0" step="0.01" placeholder="مثال: 32000"
                                class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div id="de-permit-field-delivery_permit_number" class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">رقم إذن التسليم</label>
                            <input id="de-permit-no" name="delivery_permit_number" type="text" placeholder="مثال: DN-2026-520"
                                class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div id="de-permit-field-issue_date" class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">تاريخ إصدار الإذن</label>
                            <input id="de-permit-issue-date" name="issue_date" type="date"
                                class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div id="de-permit-field-company_id" class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">اسم الشركة</label>
                            <div class="de-company-slot"></div>
                        </div>

                        <div id="de-permit-field-form_date" class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">تاريخ تحرير الاستمارة/الصرف</label>
                            <input id="de-permit-form-date" name="form_date" type="date"
                                class="h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div id="de-permit-field-status" class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">حالة إذن التسليم المسعّر</label>
                            <div class="relative">
                                <select id="de-permit-status" name="status"
                                    class="h-10 w-full appearance-none rounded-lg border border-input bg-card ps-3 pe-9 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35">
                                    <option value="">اختر...</option>
                                    <option value="تم الصرف">تم الصرف</option>
                                    <option value="لم يتم الصرف">لم يتم الصرف</option>
                                </select>
                                <i data-lucide="chevron-down" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                            </div>
                        </div>
                    </div>

                    <div id="de-permit-field-fully_delivered" class="mt-4 border-t border-border pt-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 select-none">
                            <input id="de-permit-fully-delivered" name="fully_delivered" type="checkbox" class="h-4 w-4 accent-primary" />
                            <span class="text-[13px] font-semibold text-foreground/85">تم التوريد بالكامل</span>
                        </label>
                    </div>
                </div>
            </form>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 rounded-b-2xl border-t border-border bg-muted/30 px-5 py-4">
            <button type="button" onclick="window.emdadat.closeModal('draft-editor-modal')"
                class="h-10 rounded-lg border border-border bg-card px-5 text-[13px] font-bold text-muted-foreground transition-colors hover:bg-accent">إلغاء</button>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="draft-editor-delete" data-draft-action="discard" data-loading-text="جارٍ الحذف..."
                    class="inline-flex h-10 items-center gap-1.5 rounded-lg border border-destructive/30 px-4 text-[13px] font-bold text-destructive transition-colors hover:bg-destructive/10">
                    <i data-lucide="trash-2" class="h-4 w-4"></i> حذف المسودة
                </button>
                <button type="button" id="draft-editor-save" data-loading-text="جارٍ حفظ المسودة..."
                    class="inline-flex h-10 items-center gap-2 rounded-lg border border-primary/40 bg-primary/5 px-4 text-[13px] font-bold text-primary transition-colors hover:bg-primary/10">
                    <i data-lucide="save" class="h-4 w-4"></i> حفظ المسودة
                </button>
                <button type="button" id="draft-editor-save-finalize" data-loading-text="جارٍ الحفظ والاستعادة..."
                    class="inline-flex h-10 items-center gap-2 rounded-lg bg-brand px-4 text-[13px] font-bold text-primary-foreground shadow-soft transition-transform hover:-translate-y-0.5">
                    <i data-lucide="database" class="h-4 w-4"></i> حفظ واستعادة
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    window.emdadatDraftEditor = {!! json_encode($editorConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!};
</script>

@push('scripts')
    <script>
        (function () {
            const D = window.emdadatDraftEditor;
            if (!D) return;

            function boot() {
                const E = window.emdadat;
                if (!E || !window.lucide) {
                    setTimeout(boot, 60);
                    return;
                }

                const byId = (id) => document.getElementById(id);
                const one = (sel) => document.querySelector(sel);

                let current = null;
                let refs = {};
                let lookupToken = 0;

                const supplyFieldIds = {
                    supply_request_number: 'de-f-request-no',
                    serial: 'de-f-serial',
                    hospital_id: 'de-ss-hospital',
                    department_id: 'de-ss-department',
                    financial_link: 'de-ss-financial-link',
                    financial_category: 'de-ss-financial-category',
                    amount: 'de-f-amount',
                    request_date: 'de-f-date',
                    fiscal_year: 'de-f-fiscal-year',
                    irtibat_number: 'de-f-irtibat-number',
                    irtibat_date: 'de-f-irtibat-date',
                };

                const permitFieldIds = {
                    delivery_amount: 'de-permit-amount',
                    supply_request_number: 'de-permit-supply-no',
                    delivery_permit_number: 'de-permit-no',
                    issue_date: 'de-permit-issue-date',
                    company_id: '.de-company-slot',
                    form_date: 'de-permit-form-date',
                    status: 'de-permit-status',
                    fully_delivered: 'de-permit-fully-delivered',
                };

                function setValue(id, value) {
                    const el = byId(id);
                    if (el) el.value = value == null ? '' : value;
                }

                function clearErrors() {
                    E.clearFieldErrors(byId('draft-supply-form'));
                    E.clearFieldErrors(byId('draft-permit-form'));
                }

                function applyErrors(errors) {
                    clearErrors();
                    const map = current && current.type === 'delivery_permit' ? permitFieldIds : supplyFieldIds;
                    Object.keys(errors || {}).forEach((field) => {
                        const target = map[field];
                        if (!target) return;
                        const el = target.charAt(0) === '.' ? one(target) : byId(target);
                        if (!el) return;
                        const list = errors[field];
                        E.showFieldError(el, Array.isArray(list) ? list[0] : list);
                    });
                }

                function applySupplyPermissions() {
                    const pf = D.permittedFields;
                    const userWrap = byId('de-user-wrap');
                    if (userWrap) userWrap.style.display = pf === null ? 'none' : '';
                    if (!pf) return;
                    const allowed = new Set(pf);
                    Object.keys(supplyFieldIds).forEach((field) => {
                        const wrap = byId('de-field-' + field);
                        if (wrap) wrap.style.display = allowed.has(field) ? '' : 'none';
                    });
                }

                function applyPermitPermissions() {
                    const pf = D.permitPermittedFields;
                    const userWrap = byId('de-permit-user-wrap');
                    if (userWrap) userWrap.style.display = pf === null ? 'none' : '';
                    if (!pf) return;
                    const allowed = new Set(pf);
                    Object.keys(permitFieldIds).forEach((field) => {
                        const wrap = byId('de-permit-field-' + field);
                        if (wrap) wrap.style.display = allowed.has(field) ? '' : 'none';
                    });
                }

                function rebuildDepartment(value) {
                    const hospitalId = byId('de-ss-hospital')?.dataset.value || '';
                    const options = D.departmentsSource[hospitalId] || [];
                    refs.department = E.createSearchableSelect(byId('de-ss-department'), options, {
                        placeholder: hospitalId ? 'اختر القسم...' : 'اختر المستشفى أولاً...',
                        value: value || '',
                    });
                }

                function rebuildCategory(value) {
                    const linkId = byId('de-ss-financial-link')?.dataset.value || '';
                    const link = D.financialLinks.find((l) => String(l.value) === String(linkId));
                    const options = link ? (link.types || []) : [];
                    refs.category = E.createSearchableSelect(byId('de-ss-financial-category'), options, {
                        placeholder: options.length ? 'اختر نوع الارتباط المالي...' : 'اختر الارتباط المالي أولاً...',
                        value: value || '',
                    });
                }

                function linkIdByName(name) {
                    const link = D.financialLinks.find((l) => l.label === name);
                    return link ? String(link.value) : '';
                }

                function linkLabelById(id) {
                    const link = D.financialLinks.find((l) => String(l.value) === String(id));
                    return link ? link.label : '';
                }

                function renderSupply(payload) {
                    const fields = payload.fields || {};
                    const selects = payload.selects || {};

                    setValue('de-f-request-no', fields.supply_request_number);
                    setValue('de-f-serial', fields.serial);
                    setValue('de-f-amount', fields.amount);
                    setValue('de-f-date', fields.request_date);
                    setValue('de-f-fiscal-year', fields.fiscal_year);
                    setValue('de-f-irtibat-number', fields.irtibat_number);
                    setValue('de-f-irtibat-date', fields.irtibat_date);

                    const userValue = selects['ss-user'] || fields.assigned_to || D.currentUserId;
                    refs.user = E.createSearchableSelect(byId('de-user'), D.users, {
                        placeholder: 'ابحث واختر المستخدم...',
                        value: userValue ? String(userValue) : '',
                    });

                    const hospitalId = selects['ss-hospital'] || fields.hospital_id || '';
                    refs.hospital = E.createSearchableSelect(byId('de-ss-hospital'), D.hospitals, {
                        placeholder: 'اختر المستشفى...',
                        value: hospitalId ? String(hospitalId) : '',
                        onSelect: () => rebuildDepartment(''),
                    });
                    rebuildDepartment(selects['ss-department'] || fields.department_id || '');

                    const linkId = selects['ss-financial-link'] || linkIdByName(fields.financial_link);
                    refs.link = E.createSearchableSelect(byId('de-ss-financial-link'), D.financialLinks, {
                        placeholder: 'ابحث واختر الارتباط المالي...',
                        value: linkId ? String(linkId) : '',
                        onSelect: () => rebuildCategory(''),
                    });
                    rebuildCategory(fields.financial_category || selects['ss-financial-category'] || '');

                    applySupplyPermissions();
                }

                function hideSupplyBox() {
                    const box = byId('de-permit-info-box');
                    if (!box) return;
                    box.classList.add('hidden');
                    box.querySelectorAll('input').forEach((el) => { el.value = ''; });
                }

                function fillSupplyBox(data) {
                    const box = byId('de-permit-info-box');
                    if (!box) return;
                    const pairs = [
                        ['.sr-type', data.request_type],
                        ['.sr-number', data.supply_request_number],
                        ['.sr-hospital', data.hospital],
                        ['.sr-department', data.department],
                        ['.sr-link', data.financial_link],
                        ['.sr-category', data.financial_category],
                        ['.sr-amount', E.formatMoney(data.amount)],
                        ['.sr-date', data.request_date],
                        ['.sr-permits-count', data.permits_count != null ? Number(data.permits_count).toLocaleString('en-US') : '—'],
                        ['.sr-delivered', E.formatMoney(data.delivered_amount)],
                        ['.sr-remaining', E.formatMoney(data.remaining)],
                    ];
                    pairs.forEach(([sel, value]) => {
                        const el = box.querySelector(sel);
                        if (el) el.value = value == null ? '—' : value;
                    });
                    box.classList.remove('hidden');
                }

                async function lookupSupply(number, silent) {
                    const token = ++lookupToken;
                    try {
                        const res = await E.request(D.lookupUrl + '?' + new URLSearchParams({ number: number }));
                        if (token !== lookupToken) return;
                        if (res.data && res.data.found) {
                            fillSupplyBox(res.data.data || {});
                            window.lucide.createIcons();
                            return;
                        }
                        hideSupplyBox();
                        if (!silent) {
                            const text = (res.data && res.data.message) || 'طلب الإمداد بهذا الرقم غير موجود أو غير صحيح.';
                            if (window.Swal) {
                                Swal.fire({ icon: 'error', title: 'غير موجود', text, confirmButtonText: 'حسنًا', confirmButtonColor: '#b45309' });
                            } else {
                                E.toast(text, 'error');
                            }
                        }
                    } catch (err) {
                        if (!silent && !/Session expired/.test(err.message || '')) E.toast(err.message || 'تعذر البحث عن طلب الإمداد.', 'error');
                    }
                }

                function renderPermit(payload) {
                    const fields = payload.fields || {};
                    const selects = payload.selects || {};
                    const supplyInput = byId('de-permit-supply-no');

                    setValue('de-permit-supply-no', fields.supply_request_number);
                    setValue('de-permit-amount', fields.delivery_amount);
                    setValue('de-permit-no', fields.delivery_permit_number);
                    setValue('de-permit-issue-date', fields.issue_date);
                    setValue('de-permit-form-date', fields.form_date);
                    setValue('de-permit-status', fields.status);
                    const chk = byId('de-permit-fully-delivered');
                    if (chk) chk.checked = !!fields.fully_delivered && String(fields.fully_delivered) !== '0';

                    hideSupplyBox();
                    if (supplyInput) {
                        supplyInput.dataset.lastLookedUp = '';
                        if (supplyInput.value.trim()) {
                            supplyInput.dataset.lastLookedUp = supplyInput.value.trim();
                            lookupSupply(supplyInput.value.trim(), true);
                        }
                    }

                    refs.permitCompany = E.createSearchableSelect(one('#draft-permit-form .de-company-slot'), D.companies, {
                        placeholder: 'ابحث واختر الشركة...',
                        value: selects['ss-company-slot'] || fields.company_id || '',
                    });
                    refs.permitUser = E.createSearchableSelect(one('#draft-permit-form .de-user-slot'), D.users, {
                        placeholder: 'ابحث واختر المستخدم...',
                        value: selects['ss-user-slot'] || fields.assigned_to || D.currentUserId,
                    });

                    applyPermitPermissions();
                }

                function collectSupply() {
                    return {
                        fields: {
                            supply_request_number: byId('de-f-request-no').value.trim(),
                            serial: byId('de-f-serial').value.trim(),
                            amount: byId('de-f-amount').value,
                            request_date: byId('de-f-date').value,
                            fiscal_year: byId('de-f-fiscal-year').value,
                            irtibat_number: byId('de-f-irtibat-number').value.trim(),
                            irtibat_date: byId('de-f-irtibat-date').value,
                            financial_link: linkLabelById(byId('de-ss-financial-link')?.dataset.value || ''),
                        },
                        selects: {
                            'ss-user': byId('de-user')?.dataset.value || '',
                            'ss-hospital': byId('de-ss-hospital')?.dataset.value || '',
                            'ss-department': byId('de-ss-department')?.dataset.value || '',
                            'ss-financial-link': byId('de-ss-financial-link')?.dataset.value || '',
                            'ss-financial-category': byId('de-ss-financial-category')?.dataset.value || '',
                        },
                    };
                }

                function collectPermit() {
                    return {
                        fields: {
                            delivery_amount: byId('de-permit-amount').value,
                            supply_request_number: byId('de-permit-supply-no').value.trim(),
                            delivery_permit_number: byId('de-permit-no').value.trim(),
                            issue_date: byId('de-permit-issue-date').value,
                            form_date: byId('de-permit-form-date').value,
                            status: byId('de-permit-status').value,
                            fully_delivered: byId('de-permit-fully-delivered').checked ? 1 : 0,
                        },
                        selects: {
                            'ss-user-slot': one('#draft-permit-form .de-user-slot')?.dataset.value || '',
                            'ss-company-slot': one('#draft-permit-form .de-company-slot')?.dataset.value || '',
                        },
                    };
                }

                function updateRowTitle() {
                    if (!current) return;
                    const row = document.querySelector('[data-draft-row="' + CSS.escape(current.uuid) + '"]');
                    if (!row) return;
                    const collected = current.type === 'delivery_permit' ? collectPermit() : collectSupply();
                    const f = collected.fields;
                    const title = current.type === 'delivery_permit'
                        ? (f.delivery_permit_number ? 'إذن التسليم: ' + f.delivery_permit_number : 'إذن تسليم مسعّر')
                        : (f.supply_request_number ? 'طلب الإمداد: ' + f.supply_request_number : 'طلب إمداد');
                    const titleEl = row.querySelector('[data-role="draft-title"]');
                    if (titleEl) titleEl.textContent = title;
                    const revisionEl = row.querySelector('[data-role="draft-revision"]');
                    if (revisionEl) revisionEl.textContent = 'المراجعة رقم ' + current.revision;
                }

                async function saveDraft(btn, finalizeAfter) {
                    if (!current || !btn || btn.dataset.loading === '1') return;
                    clearErrors();
                    E.setButtonLoading(btn, finalizeAfter ? 'جارٍ الحفظ والاستعادة...' : 'جارٍ حفظ المسودة...');

                    try {
                        const collected = current.type === 'delivery_permit' ? collectPermit() : collectSupply();
                        const res = await E.request(current.updateUrl, {
                            method: 'PUT',
                            body: {
                                fields: collected.fields,
                                selects: collected.selects,
                                revision: current.revision,
                                formId: current.payload.formId,
                                url: current.payload.url,
                            },
                        });

                        if (res.ok === false) {
                            applyErrors(res.errors);
                            E.toast(res.message || 'تعذر حفظ التعديلات.', 'error');
                            return;
                        }

                        current.revision = res.data.draft.revision;
                        current.payload = res.data.draft.payload || Object.assign({}, current.payload, collected);
                        updateRowTitle();

                        if (!finalizeAfter) {
                            E.toast(res.data.message || 'تم حفظ التعديلات على المسودة.', 'success');
                            return;
                        }

                        const fin = await E.request(current.finalizeUrl, { method: 'POST' });
                        if (fin.ok === false) {
                            applyErrors(fin.errors);
                            E.toast(fin.message || 'تعذرت الاستعادة، راجع البيانات وحاول مرة أخرى.', 'error');
                            return;
                        }

                        E.toast(fin.data.message || 'تمت الاستعادة وتخزين البيانات في قاعدة البيانات.', 'success');
                        if (window.emdadatDraftsAPI) window.emdadatDraftsAPI.discard(current.uuid);
                        E.closeModal('draft-editor-modal');
                        setTimeout(() => window.location.reload(), 500);
                    } catch (err) {
                        if (!/Session expired/.test(err.message || '')) {
                            E.toast(err.message || 'تعذر حفظ المسودة، حاول مرة أخرى.', 'error');
                        }
                    } finally {
                        E.clearButtonLoading(btn);
                    }
                }

                document.addEventListener('click', async (e) => {
                    const editBtn = e.target.closest('[data-draft-editor="edit"]');
                    if (!editBtn || editBtn.dataset.loading === '1') return;

                    E.setButtonLoading(editBtn, 'جارٍ تحميل المسودة...');
                    try {
                        const res = await E.request(editBtn.dataset.payloadUrl);
                        const draft = res.data.draft;
                        current = {
                            uuid: draft.uuid,
                            type: draft.type,
                            revision: Number(draft.revision),
                            payload: draft.payload || {},
                            updateUrl: editBtn.dataset.updateUrl,
                            finalizeUrl: editBtn.dataset.finalizeUrl,
                            discardUrl: editBtn.dataset.discardUrl,
                        };

                        const deleteBtn = byId('draft-editor-delete');
                        if (deleteBtn) {
                            deleteBtn.dataset.uuid = current.uuid;
                            deleteBtn.dataset.url = current.discardUrl;
                        }

                        const isSupply = current.type === 'supply_request';
                        byId('draft-supply-form').style.display = isSupply ? '' : 'none';
                        byId('draft-permit-form').style.display = isSupply ? 'none' : '';
                        byId('draft-editor-subtitle').textContent = isSupply
                            ? 'عدّل بيانات طلب الإمداد، ثم احفظ المسودة أو استعدها.'
                            : 'عدّل بيانات إذن التسعير، ثم احفظ المسودة أو استعدها.';

                        clearErrors();
                        if (isSupply) renderSupply(current.payload);
                        else renderPermit(current.payload);

                        window.lucide.createIcons();
                        E.openModal('draft-editor-modal');
                    } catch (err) {
                        if (!/Session expired/.test(err.message || '')) {
                            E.toast(err.message || 'تعذر تحميل المسودة.', 'error');
                        }
                    } finally {
                        E.clearButtonLoading(editBtn);
                    }
                });

                byId('draft-editor-save').addEventListener('click', function () {
                    saveDraft(this, false);
                });
                byId('draft-editor-save-finalize').addEventListener('click', function () {
                    saveDraft(this, true);
                });

                const supplyInput = byId('de-permit-supply-no');
                supplyInput.addEventListener('input', () => {
                    if (!supplyInput.value.trim()) hideSupplyBox();
                });
                supplyInput.addEventListener('blur', () => {
                    const value = supplyInput.value.trim();
                    if (!value) {
                        hideSupplyBox();
                        supplyInput.dataset.lastLookedUp = '';
                        return;
                    }
                    if (value === supplyInput.dataset.lastLookedUp) return;
                    supplyInput.dataset.lastLookedUp = value;
                    lookupSupply(value, false);
                });
                supplyInput.addEventListener('keydown', (ev) => {
                    if (ev.key !== 'Enter') return;
                    ev.preventDefault();
                    supplyInput.dispatchEvent(new Event('blur'));
                });

                window.lucide.createIcons();
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', boot);
            } else {
                boot();
            }
        })();
    </script>
@endpush
