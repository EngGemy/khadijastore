<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UsagePlan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class UsagePlanGenerator
{
    public function __construct(
        protected UsageScheduleBuilder $builder,
        protected GeminiUsageCoach $coach,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{token: string, plan: array<string, mixed>, model: UsagePlan}
     */
    public function generateAndStore(Order $order, array $data): array
    {
        $order->loadMissing(['items.variant.product']);

        $items = $order->items->map(function ($item) {
            $grams = UsageScheduleBuilder::parseGrams($item->variant_name, (int) $item->qty) ?: 50.0;

            return [
                'id' => $item->id,
                'name' => $item->product_name,
                'variant' => $item->variant_name,
                'grams' => $grams,
            ];
        })->values()->all();

        if ($items === []) {
            throw new \RuntimeException('مفيش أصناف في الطلب.');
        }

        if (! empty($data['focus_item_id'])) {
            $focus = (int) $data['focus_item_id'];
            usort($items, function ($a, $b) use ($focus) {
                if ($a['id'] === $focus) {
                    return -1;
                }
                if ($b['id'] === $focus) {
                    return 1;
                }

                return 0;
            });
        }

        $coachInput = [
            'customer_name' => $order->customer_name,
            'goals' => array_values(array_filter((array) ($data['goals'] ?? []))),
            'goal' => ($data['goals'][0] ?? null) ?: ($data['goal'] ?? 'sexual_power'),
            'erection' => $data['erection'] ?? null,
            'activity' => $data['activity'] ?? null,
            'age_range' => $data['age_range'] ?? null,
            'medications' => array_values(array_filter((array) ($data['medications'] ?? []))),
            'medication_notes' => $data['medication_notes'] ?? null,
            'sleep' => $data['sleep'] ?? null,
            'smoking' => $data['smoking'] ?? null,
            'competitor' => $data['competitor'] ?? null,
            'competitor_notes' => $data['competitor_notes'] ?? null,
            'taste' => $data['taste'] ?? null,
            'notes' => $data['notes'] ?? null,
            'start' => (string) $data['start'],
            'items' => $items,
        ];

        $coached = $this->coach->compose($coachInput);

        if (! (bool) ($data['use_ai'] ?? true)) {
            $coached['source'] = 'manual';
            if (isset($data['dose'], $data['take'], $data['rest'], $data['timing'])) {
                $coached['dose_grams'] = (float) $data['dose'];
                $coached['take_days'] = (int) $data['take'];
                $coached['rest_days'] = (int) $data['rest'];
                $coached['timing'] = (string) $data['timing'];
            }
        }

        $primaryDose = $coached['product_doses'][0] ?? null;
        $gramsForCalendar = (float) ($primaryDose['grams_total'] ?? $items[0]['grams']);
        $doseForCalendar = (float) ($primaryDose['dose_grams'] ?? $coached['dose_grams']);
        $take = (int) ($primaryDose['take_days'] ?? $coached['take_days']);
        $rest = (int) ($primaryDose['rest_days'] ?? $coached['rest_days']);
        $timing = (string) ($primaryDose['timing'] ?? $coached['timing']);

        $schedule = $this->builder->build(
            $gramsForCalendar,
            $doseForCalendar,
            $take,
            $rest,
            Carbon::parse($data['start']),
            $timing,
        );

        $coached['dose_grams'] = $doseForCalendar;
        $coached['take_days'] = $take;
        $coached['rest_days'] = $rest;
        $coached['timing'] = $timing;

        $token = Str::random(40);
        $customerNotes = trim((string) ($data['customer_notes'] ?? ''));

        $model = UsagePlan::query()->create([
            'order_id' => $order->id,
            'token' => $token,
            'headline' => $coached['headline'] ?? null,
            'product_name' => $primaryDose['name'] ?? $items[0]['name'],
            'customer_name' => $order->customer_name,
            'customer_phone' => $order->phone,
            'source' => $coached['source'] ?? 'fallback',
            'customer_notes' => $customerNotes !== '' ? $customerNotes : null,
            'intake' => [
                'goals' => $coachInput['goals'],
                'erection' => $coachInput['erection'],
                'activity' => $coachInput['activity'],
                'age_range' => $coachInput['age_range'],
                'medications' => $coachInput['medications'],
                'medication_notes' => $coachInput['medication_notes'],
                'sleep' => $coachInput['sleep'],
                'smoking' => $coachInput['smoking'],
                'competitor' => $coachInput['competitor'],
                'competitor_notes' => $coachInput['competitor_notes'],
                'taste' => $coachInput['taste'],
                'notes' => $coachInput['notes'],
            ],
            'coach' => $coached,
            'schedule' => $schedule,
            'items' => $items,
        ]);

        $plan = $model->toViewPlan();
        Cache::put($this->cacheKey($token), $plan, now()->addDays(30));

        return ['token' => $token, 'plan' => $plan, 'model' => $model];
    }

    public function recall(string $token): ?array
    {
        $cached = Cache::get($this->cacheKey($token));
        if (is_array($cached)) {
            return $cached;
        }

        $model = UsagePlan::query()->where('token', $token)->first();

        return $model?->toViewPlan();
    }

    protected function cacheKey(string $token): string
    {
        return 'usage-plan:'.$token;
    }
}
