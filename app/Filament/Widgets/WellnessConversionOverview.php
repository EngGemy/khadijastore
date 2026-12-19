<?php

namespace App\Filament\Widgets;

use App\Models\FeatureEvent;
use App\Models\ProductQuestion;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class WellnessConversionOverview extends BaseWidget
{
    protected static bool $isDiscovered = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $pollingInterval = '60s';

    protected function getStats(): array
    {
        $since = now()->subDays(7);

        $quiz = FeatureEvent::where('event', 'quiz_complete')->where('created_at', '>=', $since)->count();
        $compare = FeatureEvent::whereIn('event', ['compare_view', 'compare_preset'])->where('created_at', '>=', $since)->count();
        $guides = FeatureEvent::where('event', 'guide_view')->where('created_at', '>=', $since)->count();
        $pendingQ = ProductQuestion::query()->whereNull('answer')->count();

        return [
            Stat::make('اختبارات الهدف (7 أيام)', number_format($quiz))
                ->description('عملاء خلّصوا «إيه المناسب ليك؟»')
                ->descriptionIcon('heroicon-m-sparkles')
                ->color('success')
                ->url(route('filament.admin.resources.quiz-questions.index')),
            Stat::make('مشاهدات المقارنة', number_format($compare))
                ->description('آخر 7 أيام')
                ->descriptionIcon('heroicon-m-scale')
                ->color('primary')
                ->url(route('filament.admin.resources.comparisons.index')),
            Stat::make('قراءات الأدلة', number_format($guides))
                ->description('محتوى تعليمي بيحرك البيع')
                ->descriptionIcon('heroicon-m-book-open')
                ->color('info')
                ->url(route('filament.admin.resources.herb-guides.index')),
            Stat::make('أسئلة مستنية رد', number_format($pendingQ))
                ->description('أسئلة على صفحات المنتجات')
                ->descriptionIcon('heroicon-m-chat-bubble-left-right')
                ->color($pendingQ ? 'warning' : 'success')
                ->url(route('filament.admin.resources.product-questions.index')),
        ];
    }
}
