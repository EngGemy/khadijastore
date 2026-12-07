<?php

namespace App\Filament\Pages;

use App\Filament\Resources\ProductResource;
use App\Models\Product;
use App\Services\GeminiSeoFixer;
use App\Support\GeminiClient;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Panel;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

class SeoHealth extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-magnifying-glass-circle';

    protected static ?string $navigationGroup = 'التقارير';

    protected static ?string $navigationLabel = 'صحة SEO';

    protected static ?string $title = 'صحة SEO للمنتجات';

    protected static ?int $navigationSort = 3;

    protected static string $view = 'filament.pages.seo-health';

    /**
     * Accept the underscore URL people type/bookmark (/admin/seo_health)
     * in addition to Filament's kebab slug (/admin/seo-health).
     */
    public static function routes(Panel $panel): void
    {
        parent::routes($panel);

        Route::get('/seo_health', static::class)
            ->middleware(static::getRouteMiddleware($panel))
            ->withoutMiddleware(static::getWithoutRouteMiddleware($panel));
    }

    /** @var list<array<string, mixed>>|null */
    public ?array $lastFixLog = null;

    protected function getHeaderActions(): array
    {
        $geminiOn = app(GeminiClient::class)->enabled();

        return [
            Action::make('geminiFixBroken')
                ->label('ظبّط الضعيف بـ Gemini')
                ->icon('heroicon-o-sparkles')
                ->color('warning')
                ->disabled(! $geminiOn)
                ->tooltip($geminiOn ? null : 'GEMINI_API_KEY مش متضبط')
                ->requiresConfirmation()
                ->modalHeading('إصلاح SEO بالذكاء')
                ->modalDescription('Gemini هيفحص المنتجات ويكتب meta_title و meta_description أقوى للعناوين القصيرة والأوصاف المقطوعة، ويحفظها مباشرة.')
                ->action(fn () => $this->runGeminiFix(force: false)),
            Action::make('geminiFixAll')
                ->label('أعد كتابة الكل')
                ->icon('heroicon-o-bolt')
                ->color('danger')
                ->disabled(! $geminiOn)
                ->requiresConfirmation()
                ->modalHeading('إعادة كتابة SEO لكل المنتجات')
                ->modalDescription('هيعيد توليد عنوان ووصف SEO لكل المنتجات حتى لو شكلها مقبول. استخدمها بحذر.')
                ->action(fn () => $this->runGeminiFix(force: true)),
        ];
    }

    public function fixOne(int $productId): void
    {
        $product = Product::query()->with(['images', 'variants', 'category'])->findOrFail($productId);
        $fixer = app(GeminiSeoFixer::class);
        $result = $fixer->fixMeta($product, save: true, force: true);

        $this->lastFixLog = [[
            'id' => $product->id,
            'name' => $product->name,
            'source' => $result['source'],
            'changed' => $result['changed'],
            'meta_title' => $result['meta_title'],
        ]];

        Notification::make()
            ->title($result['changed'] ? 'اتظبط SEO للمنتج' : 'مفيش تغيير')
            ->body(($result['source'] === 'gemini' ? 'Gemini' : 'Fallback').': '.$result['meta_title'])
            ->success()
            ->send();
    }

    protected function runGeminiFix(bool $force): void
    {
        $fixer = app(GeminiSeoFixer::class);
        $products = Product::query()->with(['images', 'variants', 'category'])->orderBy('name')->get();

        if (! $force) {
            $products = $products->filter(fn (Product $p) => $fixer->audit($p)['needs_meta_fix'])->values();
        }

        if ($products->isEmpty()) {
            Notification::make()->title('كل المنتجات تمام على مستوى الميتا')->success()->send();
            $this->lastFixLog = [];

            return;
        }

        $result = $fixer->fixMany($products, force: $force, save: true);
        $this->lastFixLog = $result['rows'];

        $note = Notification::make()
            ->title('خلص فحص وتظبيط Gemini')
            ->body("اتظبط {$result['fixed']} · اتكسّب {$result['skipped']} · فشل {$result['failed']}");

        if ($result['failed'] > 0) {
            $note->warning()->send();
        } else {
            $note->success()->send();
        }
    }

    public function getRowsProperty(): Collection
    {
        $fixer = app(GeminiSeoFixer::class);

        return Product::query()
            ->with(['images', 'variants', 'category'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $p) use ($fixer) {
                $audit = $fixer->audit($p);

                return (object) [
                    'product' => $p,
                    'issues' => collect($audit['issues'])->pluck('label')->all(),
                    'issue_rows' => $audit['issues'],
                    'score' => $audit['score'],
                    'needs_meta_fix' => $audit['needs_meta_fix'],
                    'title_len' => mb_strlen(trim((string) $p->meta_title)),
                    'desc_len' => mb_strlen(trim((string) $p->meta_description)),
                    'edit_url' => ProductResource::getUrl('edit', ['record' => $p]),
                ];
            })
            ->sortBy('score')
            ->values();
    }

    public function getSummaryProperty(): array
    {
        $rows = $this->rows;

        return [
            'total' => $rows->count(),
            'healthy' => $rows->where('score', '>=', 85)->count(),
            'needs_work' => $rows->where('score', '<', 85)->count(),
            'meta_fixable' => $rows->where('needs_meta_fix', true)->count(),
            'avg' => $rows->isEmpty() ? 0 : (int) round($rows->avg('score')),
            'gemini' => app(GeminiClient::class)->enabled(),
        ];
    }
}
