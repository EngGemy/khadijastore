<?php

namespace App\Support;

/** Questions filled by the attar shop while talking to the customer. */
class CustomerIntakeQuestions
{
    /** @return array<string, string> */
    public static function goals(): array
    {
        return [
            'sexual_power' => 'قوة جنسية عامة',
            'erection_support' => 'دعم الانتصاب',
            'hardness' => 'الصلابة والثبات',
            'libido' => 'الرغبة والنشاط',
            'stamina' => 'التحمل وطول العلاقة',
            'immunity' => 'تقوية المناعة',
            'energy' => 'طاقة وحيوية يومية',
            'focus' => 'تركيز ومزاج',
            'combo' => 'أكتر من هدف مع بعض',
        ];
    }

    /** @return array<string, string> */
    public static function erectionLevels(): array
    {
        return [
            'none' => 'مفيش مشكلة واضحة',
            'sometimes' => 'أحيانًا ضعيف',
            'often' => 'غالبًا ضعيف',
            'prefer_not' => 'مش حابب يفصّل',
        ];
    }

    /** @return array<string, string> */
    public static function activityLevels(): array
    {
        return [
            'rare' => 'نادر',
            'weekly' => 'مرة في الأسبوع تقريبًا',
            'few_weekly' => '٢–٣ مرات أسبوعيًا',
            'high' => 'أكثر من كده',
        ];
    }

    /** @return array<string, string> */
    public static function ageRanges(): array
    {
        return [
            'under_25' => 'أقل من ٢٥',
            '25_35' => '٢٥–٣٥',
            '35_45' => '٣٥–٤٥',
            '45_55' => '٤٥–٥٥',
            'over_55' => 'أكبر من ٥٥',
        ];
    }

    /** @return array<string, string> */
    public static function medications(): array
    {
        return [
            'none' => 'مفيش أدوية',
            'pressure' => 'ضغط',
            'diabetes' => 'سكر',
            'heart' => 'قلب',
            'blood_thinners' => 'سيولة دم',
            'ed_pills' => 'فياجرا / سياليس / منشطات',
            'hormones' => 'هرمونات',
            'other' => 'أدوية تانية',
            'prefer_not' => 'مش حابب يقول',
        ];
    }

    /** @return array<string, string> */
    public static function sleepQuality(): array
    {
        return [
            'good' => 'نوم كويس',
            'ok' => 'متوسط',
            'bad' => 'نوم متقطع / قليل',
        ];
    }

    /** @return array<string, string> */
    public static function smoking(): array
    {
        return [
            'no' => 'لا يدخن',
            'light' => 'خفيف',
            'heavy' => 'كثير',
        ];
    }

    /** @return array<string, string> */
    public static function competitorExperience(): array
    {
        return [
            'none' => 'أول مرة مع الأعشاب',
            'tried_ok' => 'جرّب قبل كده ونتيجته متوسطة',
            'tried_bad' => 'جرّب عند حد وتضايق / مفيش فايدة',
            'using_now' => 'لسه بياخد من مكان تاني',
        ];
    }

    /** @return array<string, string> */
    public static function tastePreference(): array
    {
        return [
            'any' => 'أي طريقة',
            'honey' => 'يفضّل مع عسل',
            'warm_water' => 'ماء دافئ فقط',
            'milk' => 'مع لبن',
            'no_bitter' => 'مش بيحب المرارة',
        ];
    }

    public static function label(string $group, ?string $value): string
    {
        if (! filled($value)) {
            return 'غير محدد';
        }

        $map = match ($group) {
            'goal' => self::goals(),
            'erection' => self::erectionLevels(),
            'activity' => self::activityLevels(),
            'age_range' => self::ageRanges(),
            'medication' => self::medications(),
            'sleep' => self::sleepQuality(),
            'smoking' => self::smoking(),
            'competitor' => self::competitorExperience(),
            'taste' => self::tastePreference(),
            default => [],
        };

        return $map[$value] ?? $value;
    }

    /** @param  list<string>|null  $values */
    public static function labels(string $group, ?array $values): string
    {
        if (! $values) {
            return 'غير محدد';
        }

        return collect($values)
            ->map(fn ($v) => self::label($group, $v))
            ->filter()
            ->implode('، ') ?: 'غير محدد';
    }
}
