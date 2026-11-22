<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Throwable;

/**
 * يحوّل أخطاء المسودات إلى رسائل عربية مفهومة للمستخدم،
 * دون أسماء جداول أو تفاصيل تقنية.
 */
class DraftErrorTranslator
{
    /** @var array<string, string> */
    private const FIELD_LABELS = [
        'uuid' => 'معرّف المسودة',
        'type' => 'نوع المسودة',
        'payload' => 'محتوى المسودة',
        'revision' => 'رقم المراجعة',
        'title' => 'عنوان المسودة',
    ];

    /** @var array<string, string> */
    private const MESSAGES = [
        'required' => 'هذا الحقل مطلوب.',
        'uuid' => 'معرّف المسودة غير صالح.',
        'in' => 'نوع المسودة غير مدعوم.',
        'array' => 'صيغة المسودة غير صحيحة.',
        'string' => 'القيمة المدخلة غير صحيحة.',
        'integer' => 'رقم المراجعة غير صحيح.',
        'min' => 'رقم المراجعة غير صحيح.',
        'max' => 'حجم المسودة كبير جدًا، قسّم البيانات وحاول مرة أخرى.',
        'size' => 'حجم المسودة كبير جدًا، قسّم البيانات وحاول مرة أخرى.',
    ];

    public static function first(array $errors): string
    {
        foreach ($errors as $field => $messages) {
            $first = is_array($messages) ? ($messages[0] ?? '') : (string) $messages;

            if ($first === '') {
                continue;
            }

            $rule = self::ruleOf($first);
            $label = self::FIELD_LABELS[$field] ?? 'البيانات';

            return $label . ': ' . (self::MESSAGES[$rule] ?? $first);
        }

        return 'تعذر حفظ المسودة، حاول مرة أخرى.';
    }

    public static function all(array $errors): array
    {
        $out = [];
        foreach ($errors as $field => $messages) {
            $label = self::FIELD_LABELS[$field] ?? 'البيانات';
            $out[$field] = array_map(function ($message) use ($label) {
                $rule = self::ruleOf($message);

                return $label . ': ' . (self::MESSAGES[$rule] ?? $message);
            }, (array) $messages);
        }

        return $out;
    }

    public static function message(Throwable|string $error): string
    {
        if ($error instanceof Throwable) {
            $message = $error->getMessage();
        } else {
            $message = $error;
        }

        if ($message === '' || preg_match('/SQLSTATE|stack trace|Connection|Duplicate entry/i', $message)) {
            return 'حدث خطأ أثناء حفظ المسودة، حاول مرة أخرى.';
        }

        return $message;
    }

    public static function validate(array $data, array $rules): ?array
    {
        $validator = Validator::make($data, $rules);

        return $validator->fails() ? self::all($validator->errors()->toArray()) : null;
    }

    private static function ruleOf(string $message): string
    {
        // رسائل Laravel العربية الخام لا تُترجم مرة أخرى.
        if (preg_match('/[\x{0600}-\x{06FF}]/u', $message)) {
            return 'arabic';
        }

        if (preg_match('/does not match the format|must be a valid|must be a UUID|invalid/i', $message)) {
            return 'uuid';
        }

        return 'other';
    }
}
