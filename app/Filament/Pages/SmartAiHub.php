<?php

namespace App\Filament\Pages;

use App\Models\SmartFeatureStat;
use App\Support\SmartFeatureCatalog;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class SmartAiHub extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'مركز الذكاء';

    protected static ?string $title = 'مركز ذكاء سند';

    protected static ?int $navigationSort = 1;

    protected static string $view = 'filament.pages.smart-ai-hub';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function getFeaturesProperty(): array
    {
        $totals = SmartFeatureStat::query()
            ->where('stat_date', '>=', now()->subDays(30)->toDateString())
            ->select('feature_key', DB::raw('SUM(impressions) as impressions'), DB::raw('SUM(completions) as completions'))
            ->groupBy('feature_key')
            ->get()
            ->keyBy('feature_key');

        return collect(SmartFeatureCatalog::all())->map(function (array $f) use ($totals) {
            $row = $totals->get($f['key']);

            return [
                ...$f,
                'impressions_30d' => (int) ($row->impressions ?? 0),
                'completions_30d' => (int) ($row->completions ?? 0),
            ];
        })->all();
    }

    public function getSummaryProperty(): array
    {
        $features = $this->features;
        $admin = collect($features)->where('side', 'admin');
        $store = collect($features)->where('side', 'store');

        return [
            'total' => count($features),
            'admin' => $admin->count(),
            'store' => $store->count(),
            'admin_hits' => $admin->sum('impressions_30d'),
            'store_hits' => $store->sum('impressions_30d'),
        ];
    }
}