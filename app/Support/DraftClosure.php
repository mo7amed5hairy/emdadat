<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * حارس الإغلاق: يمنع طلب مزامنة متأخر من إعادة إنشاء مسودة
 * تم حفظها فعليًا أو حذفها بالفعل.
 *
 * يُخزَّن في جدول draft_closures الدائم (مع نسخة في الكاش للسرعة)،
 * لذلك يبقى الحارس حتى لو حُذفت المسودة من جدول drafts أو مُسح الكاش.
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
        $now = now();

        DB::table('draft_closures')->insertOrIgnore([
            'user_id' => $userId,
            'uuid' => $uuid,
            'reason' => $reason,
            'closed_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        DB::table('draft_closures')
            ->where('user_id', $userId)
            ->where('uuid', $uuid)
            ->update([
                'reason' => $reason,
                'closed_at' => $now,
                'updated_at' => $now,
            ]);

        Cache::put(self::key($userId, $uuid), [
            'reason' => $reason,
            'closed_at' => $now->toIso8601String(),
        ], now()->addDays(self::TTL_DAYS));
    }

    public static function isClosed(int $userId, string $uuid): bool
    {
        if (Cache::has(self::key($userId, $uuid))) {
            return true;
        }

        return DB::table('draft_closures')
            ->where('user_id', $userId)
            ->where('uuid', $uuid)
            ->exists();
    }

    public static function forget(int $userId, string $uuid): void
    {
        Cache::forget(self::key($userId, $uuid));
        DB::table('draft_closures')
            ->where('user_id', $userId)
            ->where('uuid', $uuid)
            ->delete();
    }
}
