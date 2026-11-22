/*
 * المسودات التلقائية — إضافة لا تؤثر على منطق الفورمات الحالي.
 * 1) كتابة فورية في localStorage  2) مزامنة مع السيرفر كل ~1 ثانية
 * 3) إغلاق نهائي بعد الحفظ الحقيقي + حارس يمنع إعادة الإنشاء.
 */
(function () {
    const cfg = window.emdadatDrafts || window.PsychDraftConfig;
    if (!cfg || !cfg.userId || !cfg.routes) return;

    const NS = 'emdadat_drafts:v1:u' + cfg.userId + ':';
    const INDEX_KEY = NS + '__index';
    const DEBOUNCE_MS = 1000;
    const MAX_BACKOFF_MS = 30000;
    const INITIAL_BACKOFF_MS = 1500;

    const TYPES_BY_FORM_ID = {
        'add-form': 'supply_request',
        'company-form': 'company',
        'hospital-form': 'hospital',
        'department-form': 'department',
        'link-form': 'financial_link',
        'type-form': 'financial_link_type',
        'user-form': 'user',
        'add-form-inner': 'delivery_permit',
    };

    const TYPE_URL_PREFIX = {
        supply_request: '/supply-requests',
        delivery_permit: '/priced-delivery-permits',
        company: '/companies',
        hospital: '/hospitals',
        department: '/departments',
        financial_link: '/financial-links',
        financial_link_type: '/financial-links/types',
        user: '/users',
    };

    const SELECT_FIELD_MAP = {
        'ss-hospital': 'hospital_id',
        'ss-department': 'department_id',
        'ss-financial-link': 'financial_link',
        'ss-financial-category': 'financial_category',
        'ss-user': 'assigned_to',
        'ss-company-slot': 'company_id',
        'ss-user-slot': 'assigned_to',
    };

    const timers = new Map();
    const backoff = new Map();
    const syncing = new Set();
    let lastActiveUuid = null;
    let booted = false;

    /* ---------- localStorage ---------- */
    function readIndex() {
        try {
            const raw = localStorage.getItem(INDEX_KEY);
            const list = raw ? JSON.parse(raw) : [];
            return Array.isArray(list) ? list : [];
        } catch (e) {
            return [];
        }
    }

    function writeIndex(list) {
        try {
            localStorage.setItem(INDEX_KEY, JSON.stringify(list));
        } catch (e) { /* الحصة ممتلئة — تجاهل */ }
    }

    function readRecord(uuid) {
        try {
            const raw = localStorage.getItem(NS + uuid);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function writeRecord(record) {
        try {
            localStorage.setItem(NS + record.uuid, JSON.stringify(record));
        } catch (e) { /* تجاهل */ }
    }

    function removeLocal(uuid) {
        try { localStorage.removeItem(NS + uuid); } catch (e) { /* تجاهل */ }
        writeIndex(readIndex().filter((r) => r.uuid !== uuid));
        backoff.delete(uuid);
        if (lastActiveUuid === uuid) lastActiveUuid = null;
    }

    function uuidv4() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = (Math.random() * 16) | 0;
            const v = c === 'x' ? r : (r & 0x3) | 0x8;
            return v.toString(16);
        });
    }

    /* ---------- تحديد الفورم ---------- */
    function formKey(form) {
        if (form.id) return 'id:' + form.id;
        const block = form.closest('.permit-form-block');
        if (block && block.dataset.index !== undefined) {
            return 'permit:' + block.dataset.index;
        }
        return 'form:' + (form.className || '').trim().replace(/\s+/g, '-');
    }

    function typeOfForm(form) {
        if (form.id && TYPES_BY_FORM_ID[form.id]) return TYPES_BY_FORM_ID[form.id];
        if (form.classList.contains('add-form-inner')) return 'delivery_permit';
        return null;
    }

    function formOf(target) {
        if (!target || !target.closest) return null;
        const form = target.closest('form');
        if (!form) return null;
        return typeOfForm(form) ? form : null;
    }

    function ensureRecord(form) {
        const key = formKey(form);
        const list = readIndex();
        let record = list.find((r) => r.key === key && r.url === location.pathname);
        if (record && !readRecord(record.uuid)) {
            record = null;
        }
        if (!record) {
            record = {
                uuid: uuidv4(),
                key,
                url: location.pathname,
                type: typeOfForm(form),
                revision: 0,
                syncedOnce: false,
                lastEdit: 0,
            };
            list.push(record);
            writeIndex(list);
            writeRecord(Object.assign({}, record, { payload: null }));
        }
        return record;
    }

    /* ---------- جمع البيانات ---------- */
    function collect(form) {
        const fields = {};
        const selects = {};

        form.querySelectorAll('input[name], select[name], textarea[name]').forEach((el) => {
            const name = el.name;
            if (!name || name === '_token' || name === '_method') return;
            const type = (el.type || '').toLowerCase();
            if (['password', 'file', 'submit', 'button', 'reset', 'hidden'].includes(type)) return;
            if (type === 'checkbox') fields[name] = el.checked ? 1 : 0;
            else if (type === 'radio') { if (el.checked) fields[name] = el.value; }
            else fields[name] = el.value;
        });

        form.querySelectorAll('[data-value]').forEach((el) => {
            let key = el.id || '';
            if (!key) {
                if (el.classList.contains('ss-company-slot')) key = 'ss-company-slot';
                else if (el.classList.contains('ss-user-slot')) key = 'ss-user-slot';
            }
            if (!key || !SELECT_FIELD_MAP[key]) return;
            if (selects[key] !== undefined) return;
            selects[key] = el.getAttribute('data-value') || '';
        });

        return {
            formId: form.id || 'add-form-inner',
            url: location.pathname,
            fields,
            selects,
            savedAt: new Date().toISOString(),
        };
    }

    function isEmptyPayload(payload) {
        return Object.keys(payload.fields || {}).every((k) => {
            const v = payload.fields[k];
            return v === '' || v === null || v === undefined;
        }) && Object.keys(payload.selects || {}).every((k) => !payload.selects[k]);
    }

    /* ---------- المزامنة ---------- */
    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function status(text) {
        let badge = document.getElementById('draft-status-badge');
        if (!badge) {
            badge = document.createElement('div');
            badge.id = 'draft-status-badge';
            badge.className = 'fixed bottom-5 right-5 z-[80] rounded-lg border border-border bg-card px-3 py-2 text-[12px] font-semibold text-muted-foreground shadow-card';
            document.body.appendChild(badge);
        }
        badge.textContent = text;
        badge.style.display = '';
        clearTimeout(badge._t);
        badge._t = setTimeout(() => { badge.style.display = 'none'; }, 2600);
    }

    async function sync(record) {
        if (syncing.has(record.uuid)) return;
        const fresh = readRecord(record.uuid);
        if (!fresh || !fresh.payload) return;
        if (!navigator.onLine) return;

        syncing.add(record.uuid);
        try {
            const res = await fetch(cfg.routes.sync, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken(),
                },
                body: JSON.stringify({
                    uuid: fresh.uuid,
                    type: fresh.type,
                    payload: fresh.payload,
                    revision: fresh.revision,
                }),
            });

            if (res.status === 419) {
                throw new Error('انتهت صلاحية الصفحة، حدّث الصفحة وحاول مرة أخرى.');
            }
            if (!res.ok) {
                throw new Error('تعذر حفظ المسودة، ستتم إعادة المحاولة تلقائيًا.');
            }

            const data = await res.json();
            if (!data.ok) {
                throw new Error(data.message || 'تعذر حفظ المسودة، ستتم إعادة المحاولة تلقائيًا.');
            }

            const current = readRecord(record.uuid);
            if (!current) return;

            if (data.closed) {
                removeLocal(record.uuid);
                status('تم حفظ هذه البيانات بالفعل.');
                return;
            }

            current.syncedOnce = true;
            if (typeof data.revision === 'number' && data.revision >= current.revision) {
                current.revision = data.revision;
            }
            writeRecord(current);
            const list = readIndex();
            const idx = list.findIndex((r) => r.uuid === record.uuid);
            if (idx >= 0) {
                list[idx].revision = current.revision;
                list[idx].syncedOnce = true;
                writeIndex(list);
            }
            backoff.set(record.uuid, INITIAL_BACKOFF_MS);
        } catch (e) {
            const next = Math.min(MAX_BACKOFF_MS, (backoff.get(record.uuid) || INITIAL_BACKOFF_MS) * 2);
            backoff.set(record.uuid, next);
            clearTimeout(timers.get('retry:' + record.uuid));
            timers.set('retry:' + record.uuid, setTimeout(() => sync(record), next));
        } finally {
            syncing.delete(record.uuid);
        }
    }

    function capture(form) {
        if (!booted) return;
        const record = ensureRecord(form);
        const payload = collect(form);
        if (isEmptyPayload(payload)) return;

        const current = readRecord(record.uuid) || Object.assign({}, record, { payload: null });
        current.payload = payload;
        current.revision = (current.revision || 0) + 1;
        current.lastEdit = Date.now();
        writeRecord(current);

        const list = readIndex();
        const idx = list.findIndex((r) => r.uuid === record.uuid);
        if (idx >= 0) {
            list[idx].revision = current.revision;
            list[idx].lastEdit = current.lastEdit;
            list[idx].type = current.type;
            writeIndex(list);
        }

        lastActiveUuid = record.uuid;
        clearTimeout(timers.get(record.uuid));
        timers.set(record.uuid, setTimeout(() => sync(record), DEBOUNCE_MS));
    }

    function closeAfterRealSave(uuid) {
        if (!uuid) return;
        const record = readRecord(uuid);
        removeLocal(uuid);
        if (record) status('تم الحفظ، وأُزيلت المسودة التلقائية.');
    }

    /* ---------- اعتراض fetch لإضافة معرّف المسودة وإغلاقها ---------- */
    function pickDraftForSaveUrl(url) {
        let path = '';
        try { path = new URL(url, location.origin).pathname; } catch (e) { path = String(url); }
        if (/\/drafts(?:\/|$)/.test(path) || /quick-add|lookup|\/export/.test(path)) return null;

        const list = readIndex();
        const candidates = list
            .map((r) => ({ r, rec: readRecord(r.uuid) }))
            .filter((x) => {
                if (!x.rec || !x.rec.payload) return false;
                const prefix = TYPE_URL_PREFIX[x.rec.type];
                if (!prefix) return false;
                if (x.rec.url !== location.pathname && !path.startsWith(prefix)) return false;
                return path === prefix || path.startsWith(prefix + '/');
            })
            .sort((a, b) => (b.r.lastEdit || 0) - (a.r.lastEdit || 0));

        return candidates.length ? candidates[0].r : null;
    }

    const nativeFetch = window.fetch.bind(window);
    window.fetch = function (input, init) {
        const url = typeof input === 'string' ? input : (input && input.url) || '';
        const method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
        const mutating = ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method);
        let draft = mutating ? pickDraftForSaveUrl(url) : null;

        if (draft && init) {
            if (init.headers instanceof Headers) {
                init.headers.set('X-Draft-UUID', draft.uuid);
            } else {
                init.headers = Object.assign({}, init.headers || {}, { 'X-Draft-UUID': draft.uuid });
            }
        }

        return nativeFetch(input, init).then((res) => {
            if (mutating && draft && res && res.ok && !/\/drafts(?:\/|$)/.test(url)) {
                closeAfterRealSave(draft.uuid);
            }
            return res;
        });
    };

    /* ---------- الاستعادة من صفحة المسودات ---------- */
    function fillSelect(container, value) {
        if (!container) return;
        container.setAttribute('data-value', value || '');
        const label = container.querySelector('.ss-value');
        if (label) {
            const option = container.querySelector('.ss-opt[data-val="' + String(value).replace(/"/g, '') + '"]');
            label.textContent = option ? option.textContent.trim() : (value || 'ابحث واختر...');
            label.classList.toggle('text-muted-foreground/70', !value);
        }
        container.dispatchEvent(new Event('change', { bubbles: true }));
    }

    async function restoreDraft(uuid) {
        try {
            const res = await fetch(cfg.routes.payload.replace(':uuid', encodeURIComponent(uuid)), {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                credentials: 'same-origin',
            });
            if (!res.ok) throw new Error('المسودة غير موجودة.');
            const data = await res.json();
            if (!data.ok) throw new Error(data.message || 'تعذر تحميل المسودة.');

            const payload = data.draft.payload || {};
            const formId = payload.formId;
            const form = (formId && document.getElementById(formId))
                || document.querySelector('form.add-form-inner')
                || document.querySelector('form.p-5');
            if (!form) throw new Error('تعذر العثور على الفورم المناسب لاستعادة المسودة.');

            Object.entries(payload.fields || {}).forEach(([name, value]) => {
                const el = form.querySelector('[name="' + CSS.escape(name) + '"]');
                if (!el) return;
                if (el.type === 'checkbox') el.checked = !!value;
                else if (el.type === 'radio') el.checked = String(el.value) === String(value);
                else el.value = value == null ? '' : value;
                el.dispatchEvent(new Event('change', { bubbles: true }));
            });

            Object.entries(payload.selects || {}).forEach(([key, value]) => {
                let container = key.startsWith('ss-') ? document.getElementById(key) : null;
                if (!container && key === 'ss-company-slot') container = form.querySelector('.ss-company-slot');
                if (!container && key === 'ss-user-slot') container = form.querySelector('.ss-user-slot');
                if (container) fillSelect(container, value);
            });

            form.scrollIntoView({ behavior: 'smooth', block: 'center' });
            status('تم تحميل المسودة، راجع البيانات ثم احفظها.');
        } catch (e) {
            status(e.message || 'تعذر استعادة المسودة.');
        }
    }

    /* ---------- التوفيق عند التحميل ---------- */
    async function reconcile() {
        try {
            const res = await fetch(cfg.routes.mine, {
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                credentials: 'same-origin',
            });
            if (!res.ok) return;
            const data = await res.json();
            if (!data.ok || !Array.isArray(data.drafts)) return;

            const server = new Map(data.drafts.map((d) => [d.uuid, d]));
            const list = readIndex();

            for (const item of list) {
                const rec = readRecord(item.uuid);
                const remote = server.get(item.uuid);
                if (remote && rec) {
                    const max = Math.max(Number(rec.revision || 0), Number(remote.revision || 0));
                    rec.revision = max;
                    rec.syncedOnce = true;
                    writeRecord(rec);
                    if (rec.payload && !isEmptyPayload(rec.payload)) {
                        clearTimeout(timers.get(rec.uuid));
                        timers.set(rec.uuid, setTimeout(() => sync(rec), 300));
                    }
                } else if (!remote && rec && rec.syncedOnce) {
                    removeLocal(rec.uuid);
                } else if (!remote && rec && rec.payload) {
                    clearTimeout(timers.get(rec.uuid));
                    timers.set(rec.uuid, setTimeout(() => sync(rec), 300));
                }
            }

            if (data.drafts.length && location.pathname === '/drafts') {
                status('لديك ' + data.drafts.length + ' مسودة محفوظة.');
            }
        } catch (e) { /* لا يؤثر على الصفحة */ }
    }

    /* ---------- التهيئة ---------- */
    function boot() {
        if (booted) return;
        booted = true;

        document.addEventListener('input', (e) => {
            const form = formOf(e.target);
            if (form) capture(form);
        });
        document.addEventListener('change', (e) => {
            const form = formOf(e.target);
            if (form) capture(form);
        });

        const observer = new MutationObserver((records) => {
            const forms = new Set();
            records.forEach((m) => {
                const el = m.target;
                if (el && el.closest) {
                    const form = formOf(el);
                    if (form) forms.add(form);
                }
            });
            forms.forEach(capture);
        });
        observer.observe(document.body, {
            subtree: true,
            attributes: true,
            attributeFilter: ['data-value'],
            childList: true,
        });

        window.addEventListener('online', () => {
            status('عاد الاتصال، جارٍ مزامنة المسودات.');
            readIndex().forEach((r) => {
                const rec = readRecord(r.uuid);
                if (rec && rec.payload) sync(rec);
            });
        });

        window.addEventListener('pagehide', () => {
            readIndex().forEach((r) => {
                const rec = readRecord(r.uuid);
                if (rec && rec.payload) sync(rec);
            });
        });

        const params = new URLSearchParams(location.search);
        const restoreUuid = params.get('draft');
        if (restoreUuid) {
            setTimeout(() => restoreDraft(restoreUuid), 350);
        }

        reconcile();
    }

    window.emdadatDraftsAPI = {
        restore: restoreDraft,
        list: () => readIndex().map((r) => readRecord(r.uuid)).filter(Boolean),
        discard: (uuid) => { removeLocal(uuid); },
    };
    window.PsychDraftConfig = cfg;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
