<?php

namespace App\Support;

/**
 * Internal study of a price quote: completeness, margin health, and send-readiness.
 * Never shown on the customer card.
 */
class QuoteStudy
{
    /**
     * @param  array<string, mixed>  $quote
     * @return array{
     *     score: int,
     *     grade: string,
     *     ready: bool,
     *     findings: list<array{tone: string, title: string, detail: string}>,
     *     recommendations: list<string>
     * }
     */
    public static function analyze(array $quote): array
    {
        $findings = [];
        $recommendations = [];
        $score = 100;

        $rows = $quote['rows'] ?? [];
        $doses = $quote['doses'] ?? [];
        $total = (int) ($quote['total'] ?? 0);
        $subtotal = (int) ($quote['subtotal'] ?? 0);
        $discount = (int) ($quote['discount'] ?? 0);
        $margin = $quote['margin'] ?? null;
        $missingCost = (int) ($quote['missing_cost'] ?? 0);
        $missingPrice = (int) ($quote['missing_price'] ?? 0);
        $diabetic = (bool) ($quote['is_diabetic'] ?? false);
        $includeDoses = (bool) ($quote['include_doses'] ?? false);
        $customer = trim((string) ($quote['customer'] ?? ''));
        $phone = trim((string) ($quote['customer_phone'] ?? ''));

        if ($rows === []) {
            return [
                'score' => 0,
                'grade' => 'فاضي',
                'ready' => false,
                'findings' => [[
                    'tone' => 'warn',
                    'title' => 'مفيش أصناف',
                    'detail' => 'ضيف منتج واحد على الأقل قبل ما تبعت العرض.',
                ]],
                'recommendations' => ['اختار الأصناف والكميات الأول.'],
            ];
        }

        if ($missingPrice > 0) {
            $score -= 25;
            $findings[] = [
                'tone' => 'danger',
                'title' => 'سعر ناقص',
                'detail' => $missingPrice.' صنف سعره صفر. العميل هيشوف «يتفق عليه».',
            ];
            $recommendations[] = 'حط سعر بيع واضح لكل صنف قبل الإرسال.';
        }

        if ($missingCost > 0) {
            $score -= 12;
            $findings[] = [
                'tone' => 'warn',
                'title' => 'تكلفة ناقصة',
                'detail' => $missingCost.' صنف من غير تكلفة، فالربح مش مكتمل.',
            ];
            $recommendations[] = 'كمّل تكلفة المنتج من الكتالوج علشان الدراسة تبقى أدق.';
        }

        if ($margin !== null) {
            if ($margin < 12) {
                $score -= 20;
                $findings[] = [
                    'tone' => 'danger',
                    'title' => 'هامش ضعيف',
                    'detail' => 'هامش الربح '.$margin.'٪ بعد الخصم. العرض ممكن ياكل الربح.',
                ];
                $recommendations[] = 'قلّل الخصم أو راجع سعر البيع قبل ما تبعت.';
            } elseif ($margin < 22) {
                $score -= 8;
                $findings[] = [
                    'tone' => 'warn',
                    'title' => 'هامش متوسط',
                    'detail' => 'الهامش '.$margin.'٪. مقبول لو العرض مقصود للإغلاق السريع.',
                ];
            } else {
                $findings[] = [
                    'tone' => 'ok',
                    'title' => 'هامش صحي',
                    'detail' => 'هامش الربح '.$margin.'٪ بعد الخصم.',
                ];
            }
        }

        if ($subtotal > 0 && $discount > 0) {
            $pct = round($discount / $subtotal * 100, 1);
            if ($pct >= 25) {
                $score -= 12;
                $findings[] = [
                    'tone' => 'warn',
                    'title' => 'خصم عالي',
                    'detail' => 'الخصم الإضافي '.$pct.'٪ من الإجمالي قبل الخصم.',
                ];
                $recommendations[] = 'وضّح سبب الخصم للعميل، أو خليه على كمية أكبر بدل نسبة عالية.';
            } elseif ($pct >= 15) {
                $score -= 4;
                $findings[] = [
                    'tone' => 'warn',
                    'title' => 'خصم ملحوظ',
                    'detail' => 'الخصم الإضافي '.$pct.'٪.',
                ];
            }
        }

        if ($customer === '') {
            $score -= 4;
            $findings[] = [
                'tone' => 'warn',
                'title' => 'من غير اسم عميل',
                'detail' => 'العرض الشخصي أوضح لما يتكتب الاسم.',
            ];
        }

        if ($phone === '') {
            $score -= 3;
            $findings[] = [
                'tone' => 'warn',
                'title' => 'من غير موبايل',
                'detail' => 'رقم العميل بيسهّل المتابعة بعد إرسال العرض.',
            ];
        }

        if ($includeDoses) {
            $missingDose = collect($doses)->where('missing_dose', true)->count();
            if ($missingDose > 0) {
                $score -= 10;
                $findings[] = [
                    'tone' => 'warn',
                    'title' => 'جرعات ناقصة',
                    'detail' => $missingDose.' صنف من غير جرعة يومية في جدول الجرعات.',
                ];
                $recommendations[] = 'كمّل الجرعة اليومية من صفحة المنتج قبل ما تبعت الجدول.';
            } else {
                $findings[] = [
                    'tone' => 'ok',
                    'title' => 'جدول الجرعات جاهز',
                    'detail' => 'كل الأصناف الظاهرة ليها جرعة أو استخدام خارجي واضح.',
                ];
            }

            $short = collect($doses)->first(fn ($d) => ($d['take_days_covered'] ?? null) !== null && $d['take_days_covered'] < 7 && empty($d['external']));
            if ($short) {
                $score -= 6;
                $findings[] = [
                    'tone' => 'warn',
                    'title' => 'الكمية قصيرة',
                    'detail' => $short['name'].' تكفي أقل من أسبوع بالجرعة اليومية.',
                ];
                $recommendations[] = 'اقترح كمية أكبر لو العميل ناوي يكمل الروتين.';
            }
        } else {
            $findings[] = [
                'tone' => 'warn',
                'title' => 'جدول الجرعات مقفول',
                'detail' => 'العرض هيتبعت من غير جدول استخدام. فعّله لو العميل محتاج يعرف الكمية تكفي كام يوم.',
            ];
        }

        if ($diabetic) {
            $score -= 2;
            $findings[] = [
                'tone' => 'warn',
                'title' => 'العميل مسجّل مريض سكر',
                'detail' => 'هيظهر تنبيه واضح على العرض: راجع الطبيب وراقب السكر. الجرعة مش هتتغير لوحدها.',
            ];
            $recommendations[] = 'اتأكد إن التنبيه ظاهر على صورة العرض ونص الواتساب قبل الإرسال.';
        }

        if ($total <= 0 && $missingPrice === 0) {
            $score -= 15;
            $findings[] = [
                'tone' => 'danger',
                'title' => 'الإجمالي صفر',
                'detail' => 'راجع الأسعار والخصم.',
            ];
        }

        $score = max(0, min(100, $score));
        $grade = match (true) {
            $score >= 85 => 'جاهز للإرسال',
            $score >= 70 => 'كويس مع ملاحظات',
            $score >= 50 => 'محتاج مراجعة',
            default => 'متبعتوش دلوقتي',
        };

        if ($recommendations === [] && $score >= 85) {
            $recommendations[] = 'العرض متظبط. راجع الاسم والموبايل وابعت الصورة أو نص الواتساب.';
        }

        return [
            'score' => $score,
            'grade' => $grade,
            'ready' => $score >= 70 && $missingPrice === 0,
            'findings' => $findings,
            'recommendations' => array_values(array_unique($recommendations)),
        ];
    }
}
