<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Department;
use App\Models\Draft;
use App\Models\FinancialLink;
use App\Models\Hospital;
use App\Models\User;
use App\Services\DraftFinalizer;
use App\Support\DraftClosure;
use App\Support\DraftErrorTranslator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class DraftController extends Controller
{
    private const MAX_PAYLOAD_BYTES = 65536;

    public function index(): View
    {
        $user = auth()->user();
        $mine = Draft::query()
            ->forUser((int) $user->id)
            ->pending()
            ->latest('updated_at')
            ->get();

        $others = $user->isSystemAdmin()
            ? Draft::query()->pending()->where('user_id', '!=', $user->id)->latest('updated_at')->get()
            : collect();

        $hospitals = Hospital::orderBy('name')->with('departments')->get();

        /*
         * بيانات القوائم المطلوبة لفتح المسودة داخل نفس فورمة الإدخال الحية.
         * تُمرَّر للواجهة فقط ولا تغيّر صفحات طلبات الإمداد / أذون التسعير.
         */
        $editor = [
            'hospitals' => $hospitals->map(fn (Hospital $h) => ['value' => $h->id, 'label' => $h->name])->values()->all(),
            'departmentsSource' => $hospitals->mapWithKeys(fn (Hospital $h) => [
                (string) $h->id => $h->departments->map(fn (Department $d) => ['value' => $d->id, 'label' => $d->name])->values()->all(),
            ])->all(),
            'users' => User::where('is_admin', false)->orderBy('name')->get()
                ->map(fn (User $u) => ['value' => $u->id, 'label' => $u->name])->values()->all(),
            'companies' => Company::visibleTo($user)->orderBy('name')->get()
                ->map(fn (Company $c) => ['value' => $c->id, 'label' => $c->name])->values()->all(),
            'financialLinks' => FinancialLink::with('types')->orderBy('name')->get()
                ->map(fn (FinancialLink $l) => [
                    'value' => $l->id,
                    'label' => $l->name,
                    'types' => $l->types->pluck('name')->all(),
                ])->values()->all(),
            'lookupUrl' => route('supply-requests.lookup'),
            'currentUserId' => (int) $user->id,
            'permittedFields' => $user->permittedInputFields('supply_requests'),
            'permitPermittedFields' => $user->permittedInputFields('priced_delivery_permits'),
        ];

        return view('drafts.index', compact('mine', 'others', 'user', 'editor'));
    }

    public function mine(): JsonResponse
    {
        $drafts = Draft::query()
            ->forUser((int) auth()->id())
            ->pending()
            ->latest('updated_at')
            ->get()
            ->map(fn (Draft $draft) => $this->toArray($draft));

        return response()->json(['ok' => true, 'drafts' => $drafts]);
    }

    public function payload(Request $request, string $draft): JsonResponse
    {
        $model = $this->findOwned($draft);

        if (! $model) {
            return response()->json(['ok' => false, 'message' => 'المسودة غير موجودة.'], 404);
        }

        return response()->json([
            'ok' => true,
            'draft' => [
                'uuid' => $model->uuid,
                'type' => $model->type,
                'revision' => $model->revision,
                'payload' => $model->payload,
            ],
        ]);
    }

    public function sync(Request $request): JsonResponse
    {
        $data = $request->only(['uuid', 'type', 'payload', 'revision']);

        $errors = DraftErrorTranslator::validate($data, [
            'uuid' => ['required', 'string', 'uuid'],
            'type' => ['required', 'string', 'in:' . implode(',', array_keys(Draft::TYPES))],
            'revision' => ['required', 'integer', 'min:1', 'max:1000000'],
            'payload' => ['required', 'array'],
            'payload.fields' => ['sometimes', 'array'],
            'payload.selects' => ['sometimes', 'array'],
        ]);

        if ($errors) {
            return response()->json([
                'ok' => false,
                'message' => DraftErrorTranslator::first($errors),
                'errors' => $errors,
            ], 422);
        }

        $payload = $data['payload'];
        $encoded = json_encode($payload);
        if ($encoded === false || strlen($encoded) > self::MAX_PAYLOAD_BYTES) {
            return response()->json([
                'ok' => false,
                'message' => 'حجم المسودة كبير جدًا، قسّم البيانات وحاول مرة أخرى.',
            ], 422);
        }

        $userId = (int) auth()->id();
        $uuid = (string) $data['uuid'];

        if (DraftClosure::isClosed($userId, $uuid)) {
            return response()->json(['ok' => true, 'closed' => true, 'message' => 'تم حفظ هذه البيانات بالفعل.']);
        }

        $existing = Draft::query()->where('uuid', $uuid)->first();

        if ($existing && (int) $existing->user_id !== $userId) {
            return response()->json([
                'ok' => false,
                'message' => 'معرّف المسودة غير صالح.',
                'errors' => ['uuid' => ['معرّف المسودة غير صالح.']],
            ], 422);
        }

        if ($existing && $existing->status !== Draft::STATUS_PENDING) {
            DraftClosure::close($userId, $uuid, $existing->status);

            return response()->json(['ok' => true, 'closed' => true, 'message' => 'تم إنهاء هذه المسودة مسبقًا.']);
        }

        $revision = (int) $data['revision'];

        if ($existing) {
            if ($revision <= (int) $existing->revision) {
                return response()->json([
                    'ok' => true,
                    'stale' => true,
                    'revision' => (int) $existing->revision,
                ]);
            }

            $existing->update([
                'type' => $data['type'],
                'payload' => $payload,
                'revision' => $revision,
            ]);
            $draft = $existing;
        } else {
            $draft = Draft::create([
                'uuid' => $uuid,
                'user_id' => $userId,
                'type' => $data['type'],
                'payload' => $payload,
                'revision' => $revision,
                'status' => Draft::STATUS_PENDING,
            ]);
        }

        $draft->update(['title' => $draft->makeTitle()]);

        return response()->json([
            'ok' => true,
            'closed' => false,
            'revision' => (int) $draft->revision,
            'draft' => $this->toArray($draft),
        ]);
    }

    public function finalize(Request $request, string $draft, DraftFinalizer $finalizer): JsonResponse
    {
        $model = $this->findOwned($draft);

        if (! $model) {
            return response()->json(['ok' => false, 'message' => 'المسودة غير موجودة.'], 404);
        }

        $result = $finalizer->finalize($model);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }

    public function finalizeAll(Request $request, DraftFinalizer $finalizer): JsonResponse
    {
        $drafts = $this->scopedPending($this->scopeFromRequest($request))->get();

        $restored = [];
        $failed = [];

        foreach ($drafts as $draft) {
            $result = $finalizer->finalize($draft);
            if ($result['ok']) {
                $restored[] = $draft->uuid;
            } else {
                $failed[] = ['uuid' => $draft->uuid, 'message' => $result['message']];
            }
        }

        $message = count($restored)
            ? 'تمت استعادة ' . count($restored) . ' مسودة وتخزينها في قاعدة البيانات.'
            : 'لا توجد مسودات تمت استعادتها.';
        if ($failed !== []) {
            $message .= ' تعذرت استعادة ' . count($failed) . ' مسودة.';
        }

        return response()->json([
            'ok' => true,
            'restored' => count($restored),
            'failed' => count($failed),
            'uuids' => $restored,
            'errors' => $failed,
            'message' => $message,
        ]);
    }

    public function discardAll(Request $request): JsonResponse
    {
        $drafts = $this->scopedPending($this->scopeFromRequest($request))->get();
        $uuids = $drafts->pluck('uuid')->all();

        DB::transaction(function () use ($drafts) {
            foreach ($drafts as $draft) {
                DraftClosure::close((int) $draft->user_id, $draft->uuid, 'discarded');
                $draft->delete();
            }
        });

        return response()->json([
            'ok' => true,
            'deleted' => count($uuids),
            'uuids' => $uuids,
            'message' => count($uuids)
                ? 'تم حذف ' . count($uuids) . ' مسودة نهائيًا من قاعدة البيانات.'
                : 'لا توجد مسودات لحذفها.',
        ]);
    }

    public function discard(Request $request, string $draft): JsonResponse
    {
        $model = $this->findOwned($draft);

        if (! $model) {
            return response()->json(['ok' => false, 'message' => 'المسودة غير موجودة.'], 404);
        }

        $userId = (int) $model->user_id;
        $uuid = $model->uuid;

        DB::transaction(function () use ($model, $userId, $uuid) {
            $model->delete();
            DraftClosure::close($userId, $uuid, 'discarded');
        });

        return response()->json(['ok' => true, 'message' => 'تم حذف المسودة نهائيًا من قاعدة البيانات.']);
    }

    public function finalizeActive(Request $request): JsonResponse
    {
        $uuids = $request->input('uuids', []);
        if (! is_array($uuids)) {
            $uuids = [];
        }

        $count = 0;
        foreach (array_unique(array_filter($uuids, 'is_string')) as $uuid) {
            if (! \Illuminate\Support\Str::isUuid($uuid)) {
                continue;
            }
            $draft = Draft::query()
                ->forUser((int) auth()->id())
                ->where('uuid', $uuid)
                ->pending()
                ->first();

            if (! $draft) {
                continue;
            }

            DB::transaction(function () use ($draft, $uuid) {
                $draft->delete();
                DraftClosure::close((int) $draft->user_id, $uuid, 'saved');
            });
            $count++;
        }

        return response()->json(['ok' => true, 'closed' => $count]);
    }

    public function update(Request $request, string $draft): JsonResponse
    {
        $model = $this->findOwned($draft);

        if (! $model) {
            return response()->json(['ok' => false, 'message' => 'المسودة غير موجودة.'], 404);
        }

        $errors = DraftErrorTranslator::validate($request->only(['title', 'fields', 'selects', 'revision', 'formId', 'url']), [
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'fields' => ['sometimes', 'array'],
            'selects' => ['sometimes', 'array'],
            'revision' => ['required', 'integer', 'min:1', 'max:1000000'],
            'formId' => ['sometimes', 'nullable', 'string', 'max:100'],
            'url' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        if ($errors) {
            return response()->json([
                'ok' => false,
                'message' => DraftErrorTranslator::first($errors),
                'errors' => $errors,
            ], 422);
        }

        $revision = (int) $request->input('revision');
        if ($revision !== (int) $model->revision) {
            $message = 'تم تعديل هذه المسودة من مكان آخر، أعد فتحها لتحديث البيانات.';

            return response()->json([
                'ok' => false,
                'message' => $message,
                'errors' => ['revision' => [$message]],
                'revision' => (int) $model->revision,
            ], 422);
        }

        $payload = $model->payload;
        if ($request->has('fields')) {
            $payload['fields'] = array_replace($payload['fields'] ?? [], $request->input('fields', []));
        }
        if ($request->has('selects')) {
            $payload['selects'] = array_replace($payload['selects'] ?? [], $request->input('selects', []));
        }
        if ($request->filled('formId')) {
            $payload['formId'] = $request->input('formId');
        }
        if ($request->filled('url')) {
            $payload['url'] = $request->input('url');
        }

        $encoded = json_encode($payload);
        if ($encoded === false || strlen($encoded) > self::MAX_PAYLOAD_BYTES) {
            return response()->json([
                'ok' => false,
                'message' => 'حجم المسودة كبير جدًا، قسّم البيانات وحاول مرة أخرى.',
            ], 422);
        }

        $model->fill([
            'payload' => $payload,
            'revision' => $revision + 1,
        ]);
        $model->title = $request->filled('title') ? (string) $request->input('title') : $model->makeTitle();
        $model->save();

        return response()->json([
            'ok' => true,
            'message' => 'تم حفظ التعديلات على المسودة.',
            'draft' => array_merge($this->toArray($model), ['payload' => $model->payload]),
        ]);
    }

    public function cleanup(): JsonResponse
    {
        $cutoff = now()->subDays(30);
        $drafts = Draft::query()
            ->where(function ($q) use ($cutoff) {
                $q->where('status', '!=', Draft::STATUS_PENDING)
                    ->where('finalized_at', '<', $cutoff);
            })->orWhere(function ($q) use ($cutoff) {
                $q->where('status', Draft::STATUS_PENDING)
                    ->where('updated_at', '<', $cutoff);
            })->get();

        $deleted = 0;
        DB::transaction(function () use ($drafts, &$deleted) {
            foreach ($drafts as $draft) {
                $reason = $draft->status === Draft::STATUS_PENDING ? 'cleanup' : $draft->status;
                DraftClosure::close((int) $draft->user_id, $draft->uuid, $reason);
                $draft->delete();
                $deleted++;
            }
        });

        return response()->json(['ok' => true, 'deleted' => $deleted, 'message' => 'تم تنظيف المسودات القديمة.']);
    }

    private function scopeFromRequest(Request $request): string
    {
        return $request->input('scope') === 'others' ? 'others' : 'mine';
    }

    private function scopedPending(string $scope): \Illuminate\Database\Eloquent\Builder
    {
        $query = Draft::query()->pending();

        if ($scope === 'others') {
            if (! auth()->user()->isSystemAdmin()) {
                abort(403, 'غير مصرح لك بهذا الإجراء.');
            }

            return $query->where('user_id', '!=', auth()->id());
        }

        return $query->forUser((int) auth()->id());
    }

    private function findOwned(string $uuid): ?Draft
    {
        if (! \Illuminate\Support\Str::isUuid($uuid)) {
            return null;
        }

        $query = Draft::query()->where('uuid', $uuid)->pending();
        $user = auth()->user();
        if (! $user->isSystemAdmin()) {
            $query->forUser((int) $user->id);
        }

        return $query->first();
    }

    private function toArray(Draft $draft): array
    {
        return [
            'uuid' => $draft->uuid,
            'type' => $draft->type,
            'type_label' => $draft->type_label,
            'title' => $draft->title ?: $draft->makeTitle(),
            'revision' => (int) $draft->revision,
            'updated_at' => $draft->updated_at?->toIso8601String(),
        ];
    }
}
