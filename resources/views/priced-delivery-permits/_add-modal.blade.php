@php $p = $idPrefix ?? ''; @endphp
<!-- ===== مودال إضافة إذن تسليم مسعّر (يدعم أكثر من إذن) ===== -->
<div id="{{ $p }}add-modal"
    class="fixed inset-0 z-50 items-start justify-center overflow-y-auto bg-foreground/45 p-4 backdrop-blur-sm"
    style="display:none" onclick="window.emdadat.closeOnBackdrop('{{ $p }}add-modal', event)">
    <div class="animate-zoom-in my-4 w-full max-w-6xl rounded-2xl border border-border bg-card shadow-card">
        <!-- Header -->
        <div class="flex items-center justify-between gap-4 rounded-t-2xl bg-brand px-5 py-4 text-primary-foreground">
            <div class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-primary-foreground/15">
                    <i data-lucide="file-plus" class="h-5 w-5"></i>
                </span>
                <div>
                    <h3 id="{{ $p }}modal-title" class="text-base font-bold">إضافة إذن تسليم مسعّر</h3>
                    <p id="{{ $p }}modal-subtitle" class="text-xs opacity-80">قم بإدخال بيانات إذن التسليم المسعّر
                        الجديد</p>
                </div>
            </div>
            <button type="button" onclick="window.emdadat.closeModal('{{ $p }}add-modal')"
                class="grid h-9 w-9 place-items-center rounded-lg bg-primary-foreground/15 transition-colors hover:bg-primary-foreground/25"
                aria-label="إغلاق">
                <i data-lucide="x" class="h-4 w-4"></i>
            </button>
        </div>

        <!-- Forms Container -->
        <div id="{{ $p }}forms-container" class="divide-y divide-border p-5 space-y-5">
            <!-- الفورمات تُضاف هنا ديناميكياً عبر JS -->
        </div>

        <!-- Footer: زر "إضافة إذن آخر" + زر "حفظ الكل" (يظهران حسب الحالة) -->
        <div
            class="flex flex-wrap items-center justify-between gap-3 rounded-b-2xl border-t border-border bg-muted/30 px-5 py-4">
            <button type="button" id="{{ $p }}add-another-btn"
                class="inline-flex items-center gap-2 rounded-lg border border-primary/40 bg-primary/5 px-4 py-2 text-[13px] font-bold text-primary transition-colors hover:bg-primary/10">
                <i data-lucide="plus-circle" class="h-4 w-4"></i>
                إضافة إذن آخر
            </button>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="window.emdadat.closeModal('{{ $p }}add-modal')"
                    class="h-10 rounded-lg border border-border bg-card px-5 text-[13px] font-bold text-muted-foreground transition-colors hover:bg-accent">
                    إلغاء
                </button>
                <!-- زر حفظ الكل — يظهر فقط عندما كل الفورمات بنفس رقم الإمداد -->
                <button type="button" id="{{ $p }}save-all-btn"
                    class="hidden inline-flex h-10 items-center gap-2 rounded-lg bg-brand px-5 text-[13px] font-bold text-primary-foreground shadow-soft transition-transform hover:-translate-y-0.5">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ الكل
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ===== Template: نسخة واحدة من الفورمة ===== -->
<template id="{{ $p }}permit-form-tpl">
    <div class="permit-form-block rounded-xl border border-border bg-card p-4 relative" data-index="">
        <!-- زر حذف هذه النسخة — يظهر فقط للنسخ الإضافية -->
        <button type="button"
            class="remove-form-btn absolute left-3 top-3 hidden grid h-7 w-7 place-items-center rounded-lg border border-destructive/30 bg-destructive/10 text-destructive transition-colors hover:bg-destructive/20"
            title="حذف هذا الإذن">
            <i data-lucide="x" class="h-3.5 w-3.5"></i>
        </button>

        <!-- ترقيم الإذن -->
        <p class="form-block-label mb-3 inline-block rounded-lg bg-muted/50 px-3 py-1.5 text-[12px] font-bold text-muted-foreground"></p>

        <form class="add-form-inner" novalidate>
            @csrf
            <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                <!-- الجانب الأيمن: خانات الإدخال -->
                <div class="min-w-0 flex-1 space-y-4">
                    <!-- المستخدم المالك -->
                    <div class="field-wrap-user space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">المستخدم المالك للإذن <span
                                class="text-destructive">*</span></label>
                        <div class="ss-user-slot"></div>
                        <p class="text-[11px] text-muted-foreground">اختر المستخدم الذي سيتبع له هذا الإذن ويُكمِل باقي
                            البيانات.</p>
                    </div>

                    <!-- رقم الإمداد -->
                    <div class="field-wrap space-y-1.5">
                        <label class="block text-[13px] font-semibold text-foreground/85">رقم الإمداد <span
                                class="text-destructive">*</span></label>
                        <div class="relative">
                            <i data-lucide="search"
                                class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                            <input
                                class="supply-no-input h-10 w-full rounded-lg border border-input bg-card ps-3 pe-9 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35"
                                name="supply_request_number" type="text" placeholder="اكتب رقم الإمداد للبحث..."
                                autocomplete="off" />
                        </div>
                        <p class="text-[11px] text-muted-foreground">اكتب رقم طلب الإمداد ثم اضغط Enter أو انقر خارج الحقل
                            لكي يُبحث عنه تلقائيًا.</p>
                    </div>

                    <!-- الصف الأول: قيمة الإذن / رقم الإذن / تاريخ الإصدار -->
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">قيمة إذن التسليم <span
                                    class="text-destructive">*</span></label>
                            <input name="delivery_amount" type="number" min="0" step="0.01" placeholder="مثال: 32000"
                                class="amount-input h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">رقم إذن التسليم <span
                                    class="text-destructive">*</span></label>
                            <input name="delivery_permit_number" type="text" placeholder="مثال: DN-2026-520"
                                class="note-no-input h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow placeholder:text-muted-foreground/70 focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">تاريخ إصدار الإذن <span
                                    class="text-destructive">*</span></label>
                            <input name="issue_date" type="date"
                                class="issue-date-input h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>
                    </div>

                    <!-- الصف الثاني: الشركة / تاريخ التحرير / حالة الإذن -->
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">اسم الشركة <span
                                    class="text-destructive">*</span></label>
                            <div class="ss-company-slot"></div>
                        </div>

                        <div class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">تاريخ تحرير
                                الاستمارة/الصرف</label>
                            <input name="form_date" type="date"
                                class="form-date-input h-10 w-full rounded-lg border border-input bg-card px-3 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35" />
                        </div>

                        <div class="field-wrap space-y-1.5">
                            <label class="block text-[13px] font-semibold text-foreground/85">حالة إذن التسليم المسعّر <span
                                    class="text-destructive">*</span></label>
                            <div class="relative">
                                <select name="status"
                                    class="status-select h-10 w-full appearance-none rounded-lg border border-input bg-card ps-3 pe-9 text-[13px] text-foreground outline-none transition-shadow focus:border-primary focus:ring-2 focus:ring-ring/35">
                                    <option value="">اختر...</option>
                                    <option value="تم الصرف">تم الصرف</option>
                                    <option value="لم يتم الصرف">لم يتم الصرف</option>
                                </select>
                                <i data-lucide="chevron-down"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground"></i>
                            </div>
                        </div>
                    </div>

                    <!-- تم التوريد بالكامل -->
                    <div class="pt-1">
                        <label class="inline-flex cursor-pointer items-center gap-2 select-none">
                            <input name="fully_delivered" type="checkbox" class="fully-delivered-chk h-4 w-4 accent-primary" />
                            <span class="text-[13px] font-semibold text-foreground/85">تم التوريد بالكامل</span>
                        </label>
                    </div>
                </div>

                <!-- الجانب الأيسر: بوكس بيانات طلب الإمداد -->
                <div class="supply-info-box hidden min-w-0 flex-1 self-stretch rounded-xl border border-gold/40 bg-gold/10 p-4">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="grid h-7 w-7 place-items-center rounded-lg bg-gold/20 text-gold-foreground">
                            <i data-lucide="package-search" class="h-4 w-4"></i>
                        </span>
                        <p class="text-[13px] font-bold text-gold-foreground">بيانات طلب الإمداد</p>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">نوع الطلب</label>
                            <input type="text" readonly
                                class="sr-type h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">رقم الإمداد</label>
                            <input type="text" readonly
                                class="sr-number h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">المستشفى</label>
                            <input type="text" readonly
                                class="sr-hospital h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">القسم</label>
                            <input type="text" readonly
                                class="sr-department h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">الجهة المالية</label>
                            <input type="text" readonly
                                class="sr-link h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">الفئة المالية</label>
                            <input type="text" readonly
                                class="sr-category h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">قيمة الطلب</label>
                            <input type="text" readonly
                                class="sr-amount h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-bold text-primary focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">تاريخ الطلب</label>
                            <input type="text" readonly
                                class="sr-date h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-semibold text-foreground/90 focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">عدد أذونات التسعير
                                لنفس طلب الإمداد</label>
                            <input type="text" readonly
                                class="sr-permits-count h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-bold text-success focus:outline-none" />
                        </div>
                        <div class="space-y-1">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">المبلغ المورد</label>
                            <input type="text" readonly
                                class="sr-delivered h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-bold text-success focus:outline-none" />
                        </div>
                        <div class="space-y-1 sm:col-span-2">
                            <label class="block text-[11px] font-semibold text-gold-foreground/80">المتبقى</label>
                            <input type="text" readonly
                                class="sr-remaining h-9 w-full cursor-default rounded-lg border border-gold/30 bg-white/80 px-2.5 text-[12px] font-bold text-success focus:outline-none" />
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer داخل كل فورمة: زر حفظ مستقل (مخفي دائماً - يُستخدم برمجياً) -->
            <div class="form-footer mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-border pt-3" style="display:none">
                <button type="submit"
                    class="save-own-btn inline-flex h-10 items-center gap-2 rounded-lg bg-brand px-5 text-[13px] font-bold text-primary-foreground shadow-soft transition-transform hover:-translate-y-0.5"
                    style="display: none !important;">
                    <i data-lucide="save" class="h-4 w-4"></i>
                    حفظ الإذن
                </button>
            </div>
        </form>
    </div>
</template>