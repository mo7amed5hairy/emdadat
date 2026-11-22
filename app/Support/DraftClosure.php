<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * حارس الإغلاق: يمنع طلب مزامنة متأخر من إعادة إنشاء مسودة
 * تم حفظها فعليًا أو تجاهلها بالفعل.
 *
 * يُخزَّن في الكاش (وليس في جدول المسودات) مع انتهاء تلقائي بعد 14 يومًا.
 * ويُستكمل بالحالة finalized/discarded المخزّنة في جدول drafts كحارس احتياطي
 * في حال مسح الكاش.
 */
class DraftClosure
{
    public const TTL_DAYS = 14;

    public static function key(int $userId, string $uuid): string
    {
        return 'drafts:closed:u' . $userId . ':' . $uuid;
    }

    public static function close(int $userId, string $uuid, string $reason = 'saved'): void
    {
        Cache::put(self::key($userId, $uuid), [
            'reason' => $reason,
            'closed_at' => now()->toIso8601String(),
        ], now()->addDays(self::TTL_DAYS));
    }

    public static function isClosed(int $userId, string $uuid): bool
    {
        return Cache::has(self::key($userId, $uuid));
    }

    public static function forget(int $userId, string $uuid): void
    {
        Cache::forget(self::key($userId, $uuid));
    }
}
