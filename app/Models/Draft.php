<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Draft extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_FINALIZED = 'finalized';
    public const STATUS_DISCARDED = 'discarded';

    /**
     * الأنواع المسموحة فقط — أي نوع آخر يأتي من العميل يُرفض.
     *
     * @var array<string, string>
     */
    public const TYPES = [
        'supply_request' => 'طلب إمداد',
        'delivery_permit' => 'إذن تسليم مسعّر',
        'company' => 'شركة',
        'hospital' => 'مستشفى',
        'department' => 'قسم',
        'financial_link' => 'ارتباط مالي',
        'financial_link_type' => 'نوع ارتباط مالي',
        'user' => 'مستخدم',
    ];

    protected $fillable = [
        'uuid',
        'user_id',
        'type',
        'title',
        'payload',
        'revision',
        'status',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'revision' => 'integer',
            'finalized_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * عنوان مقروء للمسودة من محتواها.
     */
    public function makeTitle(): string
    {
        $fields = $this->payload['fields'] ?? [];

        $keys = [
            'supply_request_number' => 'طلب الإمداد',
            'delivery_permit_number' => 'إذن التسليم',
            'name' => 'الاسم',
            'username' => 'اسم المستخدم',
        ];

        foreach ($keys as $key => $label) {
            if (! empty($fields[$key])) {
                return $label . ': ' . $fields[$key];
            }
        }

        $amount = $fields['delivery_amount'] ?? $fields['amount'] ?? null;
        if ($amount !== null && $amount !== '') {
            return 'المبلغ: ' . $amount;
        }

        return self::TYPES[$this->type] ?? 'مسودة';
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
