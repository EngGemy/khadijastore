<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\AiCrawlerChart;
use App\Filament\Widgets\AiCrawlerStats;
use App\Models\AiCrawlerHit;
use App\Models\Category;
use App\Models\Product;
use App\Support\AiCrawlers;
use App\Support\IndexNow;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Artisan;

class GeoStatus extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-cpu-chip';

    protected static ?string $navigationGroup = 'التقارير والظهور';

    protected static ?string $navigationLabel = 'الظهور في الذكاء الاصطناعي';

    protected static ?string $title = 'الظهور في الذكاء الاصطناعي (GEO)';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.geo-status';

    protected function getHeaderWidgets(): array
    {
        return [
            AiCrawlerStats::class,
            AiCrawlerChart::class,
        ];
    }

    public function getHeaderWidgetsColumns(): int|array
    {
        return 1;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pingIndexNow')
                ->label('بلّغ IndexNow دلوقتي')
                ->icon('heroicon-o-paper-airplane')
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading('تبليغ محركات البحث والذكاء الاصطناعي')
                ->modalDescription('هيبعت كل روابط السايت ماب لـ Bing / ChatGPT search / Copilot عبر IndexNow.')
                ->action(function () {
                    $code = Artisan::call('seo:indexnow');
                    $output = trim(Artisan::output());

                    if ($code === 0) {
                        Notification::make()->title('اتبعت بنجاح')->body($output ?: 'IndexNow OK')->success()->send();
                    } else {
                        Notification::make()->title('ما قدرش يبعت')->body($output ?: 'IndexNow فشل أو مش مفعّل محليًا')->warning()->send();
                    }
                }),
        ];
    }

    /** @return list<array{label:string, ok:bool, detail:string, url?:string}> */
    public function getChecklistProperty(): array
    {
        $activeProducts = Product::where('is_active', true)->count();
        $missingMeta = Product::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('meta_title')->orWhere('meta_title', '')
                    ->orWhereNull('meta_description')->orWhere('meta_description', '');
            })->count();
        $categories = Category::where('is_active', true)->count();
        $sitemapUrls = 5 + $categories + $activeProducts;
        $indexNowOn = IndexNow::enabled();

        return [
            [
                'label' => 'IndexNow',
                'ok' => $indexNowOn,
                'detail' => $indexNowOn
                    ? 'شغال على الدومين الحقيقي — أي تعديل منتج بيتبلغ فورًا'
                    : 'هيشتغل على السيرفر الحقيقي (production) مش على localhost',
                'url' => url('/'.IndexNow::key().'.txt'),
            ],
            [
                'label' => 'ملف التحقق IndexNow',
                'ok' => true,
                'detail' => IndexNow::key().'.txt',
                'url' => url('/'.IndexNow::key().'.txt'),
            ],
            [
                'label' => 'sitemap.xml',
                'ok' => $sitemapUrls > 0,
                'detail' => number_format($sitemapUrls).' رابط (صفحات + أقسام + منتجات)',
                'url' => url('/sitemap.xml'),
            ],
            [
                'label' => 'robots.txt · بوتات AI مسموحة',
                'ok' => true,
                'detail' => count(AiCrawlers::BOTS).' بوت (GPTBot, ClaudeBot, PerplexityBot, …)',
                'url' => url('/robots.txt'),
            ],
            [
                'label' => 'llms.txt',
                'ok' => true,
                'detail' => 'ملخص المتجر لمحركات الذكاء الاصطناعي',
                'url' => url('/llms.txt'),
            ],
            [
                'label' => 'llms-full.txt',
                'ok' => true,
                'detail' => 'كتالوج كامل قابل للقراءة للـ AI',
                'url' => url('/llms-full.txt'),
            ],
            [
                'label' => 'تغطية meta للمنتجات',
                'ok' => $missingMeta === 0,
                'detail' => $missingMeta === 0
                    ? "كل المنتجات النشطة ({$activeProducts}) فيها عنوان ووصف"
                    : "{$missingMeta} من {$activeProducts} منتج ناقص meta_title أو meta_description",
            ],
            [
                'label' => 'تسجيل زيارات البوتات',
                'ok' => true,
                'detail' => 'LogAiCrawler بيسجّل الزيارات اليومية مجمّعة في ai_crawler_hits',
            ],
        ];
    }

    public function getTopPathsProperty()
    {
        return AiCrawlerHit::recent(30)
            ->selectRaw('path, sum(hits) as total')
            ->groupBy('path')
            ->orderByDesc('total')
            ->limit(15)
            ->get();
    }

    public function getTopBotsProperty()
    {
        return AiCrawlerHit::recent(30)
            ->selectRaw('bot, sum(hits) as total, max(hit_date) as last_seen')
            ->groupBy('bot')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => (object) [
                'bot' => $r->bot,
                'label' => AiCrawlers::label($r->bot),
                'total' => (int) $r->total,
                'last_seen' => $r->last_seen,
            ]);
    }

    public function getLinksProperty(): array
    {
        return [
            ['label' => 'sitemap.xml', 'url' => url('/sitemap.xml')],
            ['label' => 'robots.txt', 'url' => url('/robots.txt')],
            ['label' => 'llms.txt', 'url' => url('/llms.txt')],
            ['label' => 'llms-full.txt', 'url' => url('/llms-full.txt')],
            ['label' => 'IndexNow key', 'url' => url('/'.IndexNow::key().'.txt')],
        ];
    }
}
