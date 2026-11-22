<?php

namespace App\Services;

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\FinancialLinkController;
use App\Http\Controllers\HospitalController;
use App\Http\Controllers\PricedDeliveryPermitController;
use App\Http\Controllers\SupplyRequestController;
use App\Http\Controllers\UserController;
use App\Http\Requests\StoreCompanyRequest;
use App\Http\Requests\StoreDepartmentRequest;
use App\Http\Requests\StoreFinancialLinkRequest;
use App\Http\Requests\StorePricedDeliveryPermitRequest;
use App\Http\Requests\StoreSupplyRequestRequest;
use App\Http\Requests\StoreUserRequest;
use App\Models\Draft;
use App\Support\DraftClosure;
use App\Support\DraftErrorTranslator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * يحوّل مسودة إلى سجل حقيقي بإعادة استخدام كونترولر الحفظ الأصلي
 * (نفس التحقق ونفس منطق العمل) داخل معاملة قاعدة بيانات واحدة.
 */
class DraftFinalizer
{
    /** @var array<string, array{controller: class-string, method: string, request: class-string|null}> */
    private const MAP = [
        'supply_request' => [
            'controller' => SupplyRequestController::class,
            'method' => 'store',
            'request' => StoreSupplyRequestRequest::class,
        ],
        'delivery_permit' => [
            'controller' => PricedDeliveryPermitController::class,
            'method' => 'store',
            'request' => StorePricedDeliveryPermitRequest::class,
        ],
        'company' => [
            'controller' => CompanyController::class,
            'method' => 'store',
            'request' => StoreCompanyRequest::class,
        ],
        'hospital' => [
            'controller' => HospitalController::class,
            'method' => 'store',
            'request' => null,
        ],
        'department' => [
            'controller' => DepartmentController::class,
            'method' => 'store',
            'request' => null,
        ],
        'financial_link' => [
            'controller' => FinancialLinkController::class,
            'method' => 'store',
            'request' => StoreFinancialLinkRequest::class,
        ],
        'financial_link_type' => [
            'controller' => FinancialLinkController::class,
            'method' => 'typeStore',
            'request' => null,
        ],
        'user' => [
            'controller' => UserController::class,
            'method' => 'store',
            'request' => StoreUserRequest::class,
        ],
    ];

    /**
     * @return array{ok: bool, message: string, errors?: array}
     */
    public function finalize(Draft $draft): array
    {
        if ($draft->status !== Draft::STATUS_PENDING) {
            return ['ok' => false, 'message' => 'تم إنهاء هذه المسودة مسبقًا.'];
        }

        if (! isset(self::MAP[$draft->type])) {
            return ['ok' => false, 'message' => 'نوع هذه المسودة غير قابل للتحويل إلى سجل حقيقي.'];
        }

        $config = self::MAP[$draft->type];
        $payload = $draft->payload['fields'] ?? [];
        $payload = is_array($payload) ? $payload : [];

        if (isset($draft->payload['selects']) && is_array($draft->payload['selects'])) {
            foreach ($draft->payload['selects'] as $key => $value) {
                $field = $this->mapSelectKey($key);
                if ($field !== null && ! array_key_exists($field, $payload)) {
                    $payload[$field] = $value;
                }
            }
        }

        try {
            $request = $this->makeRequest($config['request'], $payload);

            $response = DB::transaction(function () use ($config, $request, $draft) {
                $controller = app($config['controller']);
                /** @var \Illuminate\Http\JsonResponse $response */
                $response = app()->call([$controller, $config['method']], ['request' => $request]);

                $draft->update([
                    'status' => Draft::STATUS_FINALIZED,
                    'finalized_at' => now(),
                    'payload' => [],
                ]);

                return $response;
            });

            DraftClosure::close((int) $draft->user_id, $draft->uuid, 'finalized');

            $message = 'تم تحويل المسودة إلى سجل حقيقي بنجاح.';
            if ($response instanceof JsonResponse) {
                $body = $response->getData(true);
                if (! empty($body['message'])) {
                    $message = $body['message'];
                }
            }

            return ['ok' => true, 'message' => $message];
        } catch (\Illuminate\Validation\ValidationException $e) {
            return [
                'ok' => false,
                'message' => DraftErrorTranslator::first($e->errors()),
                'errors' => DraftErrorTranslator::all($e->errors()),
            ];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => DraftErrorTranslator::message($e)];
        }
    }

    private function makeRequest(?string $requestClass, array $payload): Request
    {
        /** @var Request $request */
        $request = $requestClass
            ? $requestClass::create('/', 'POST', $payload)
            : Request::create('/', 'POST', $payload);

        if (method_exists($request, 'setContainer')) {
            $request->setContainer(app());
        }
        if (method_exists($request, 'setRedirector')) {
            $request->setRedirector(app('redirect'));
        }
        $request->setUserResolver(fn () => auth()->user());

        if ($requestClass && method_exists($request, 'validateResolved')) {
            $request->validateResolved();
        }

        return $request;
    }

    private function mapSelectKey(string $key): ?string
    {
        $map = [
            'ss-hospital' => 'hospital_id',
            'ss-department' => 'department_id',
            'ss-financial-link' => 'financial_link',
            'ss-financial-category' => 'financial_category',
            'ss-user' => 'assigned_to',
            'ss-company-slot' => 'company_id',
            'ss-user-slot' => 'assigned_to',
        ];

        return $map[$key] ?? null;
    }
}
