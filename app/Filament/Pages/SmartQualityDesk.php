<?php

namespace App\Filament\Pages;

use App\Models\Product;
use App\Models\Review;
use App\Services\Smart\AdminCopyStudio;
use App\Services\Smart\AdminIntelligenceService;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SmartQualityDesk extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'مكتب الجودة';

    protected static ?string $title = 'مكتب الجودة والتحليل';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.smart-quality-desk';

    public ?array $data = [];

    public ?array $snapshot = null;

    public ?array $productResult = null;

    public ?string $productResultTool = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'product_id' => null,
            'review_id' => null,
            'tool' => 'seo_ai_scores',
            'compare_product_ids' => [],
            'order_id' => null,
        ]);
        $this->refreshSnapshot();
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Select::make('tool')->label('تحليل على منتج / مراجعة')->live()
                ->options([
                    'review_sentiment' => 'مشاعر المراجعة',
                    'spam_review_flags' => 'إشارات سبام',
                    'seo_ai_scores' => 'درجة SEO',
                    'question_clusters' => 'تجميع الأسئلة',
                    'auto_effect_tags' => 'وسوم التأثير',
                    'pricing_advisor' => 'مستشار التسعير',
                    'compare_page_builder' => 'مسودة صفحة مقارنة',
                    'order_upsells' => 'بيع إضافي للطلب',
                ]),
            Forms\Components\Select::make('product_id')->label('المنتج')->searchable()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Forms\Get $get) => in_array($get('tool'), [
                    'seo_ai_scores', 'question_clusters', 'auto_effect_tags', 'pricing_advisor', 'compare_page_builder',
                ], true)),
            Forms\Components\Select::make('compare_product_ids')->label('منتجات إضافية للمقارنة')->multiple()->searchable()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Forms\Get $get) => $get('tool') === 'compare_page_builder'),
            Forms\Components\Select::make('review_id')->label('المراجعة')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => Review::query()
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('body', 'like', "%{$search}%")
                    ->limit(20)
                    ->get()
                    ->mapWithKeys(fn (Review $r) => [
                        $r->id => $r->name.' — '.mb_substr((string) $r->body, 0, 50),
                    ])
                    ->all())
                ->getOptionLabelUsing(fn ($value) => optional(Review::find($value))->name)
                ->visible(fn (Forms\Get $get) => in_array($get('tool'), ['review_sentiment', 'spam_review_flags'], true)),
            Forms\Components\Select::make('order_id')->label('الطلب')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => \App\Models\Order::query()
                    ->where('code', 'like', "%{$search}%")
                    ->limit(15)
                    ->pluck('code', 'id'))
                ->getOptionLabelUsing(fn ($value) => \App\Models\Order::find($value)?->code)
                ->visible(fn (Forms\Get $get) => $get('tool') === 'order_upsells'),
            Forms\Components\Actions::make([
                Forms\Components\Actions\Action::make('run_tool')->label('تشغيل')->action(fn () => $this->runProductTool()),
            ]),
        ])->columns(2);
    }

    public function refreshSnapshot(): void
    {
        $intel = app(AdminIntelligenceService::class);
        $this->snapshot = [
            'content_gaps' => $intel->contentGaps(),
            'feature_adoption' => $intel->featureAdoption(7),
            'conversion_dropoffs' => $intel->conversionDropoffs(),
        ];
    }

    public function runProductTool(): void
    {
        $state = $this->form->getState();
        $tool = $state['tool'] ?? 'seo_ai_scores';
        $intel = app(AdminIntelligenceService::class);
        $copy = app(AdminCopyStudio::class);

        try {
            $this->productResult = match ($tool) {
                'review_sentiment' => $intel->reviewSentiment($this->reviewFromState($state)),
                'spam_review_flags' => $intel->spamReviewFlags($this->reviewFromState($state)),
                'seo_ai_scores' => $intel->seoAiScore(Product::findOrFail($state['product_id'])),
                'question_clusters' => $intel->questionClusters((int) $state['product_id']),
                'auto_effect_tags' => $intel->autoEffectTags(Product::findOrFail($state['product_id'])),
                'pricing_advisor' => $intel->pricingAdvisor(Product::findOrFail($state['product_id'])),
                'compare_page_builder' => $copy->comparePageDraft($this->compareIds($state)),
                'order_upsells' => $intel->orderUpsells(\App\Models\Order::findOrFail($state['order_id'])),
                default => ['error' => 'أداة غير معروفة'],
            };
            $this->productResultTool = $tool;
            Notification::make()->title('تم التحليل')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('تعذّر التحليل')->body($e->getMessage())->danger()->send();
        }
    }

    /** @param array<string, mixed> $state */
    protected function reviewFromState(array $state): Review
    {
        return Review::findOrFail($state['review_id'] ?? 0);
    }

    /** @param array<string, mixed> $state @return list<int> */
    protected function compareIds(array $state): array
    {
        $ids = array_filter(array_merge(
            [(int) ($state['product_id'] ?? 0)],
            (array) ($state['compare_product_ids'] ?? [])
        ));
        $ids = array_values(array_unique(array_filter($ids)));

        if (count($ids) < 2) {
            throw new \InvalidArgumentException('اختر منتجين على الأقل للمقارنة.');
        }

        return $ids;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh_snapshot')
                ->label('تحديث اللوحة')
                ->icon('heroicon-o-arrow-path')
                ->action(fn () => $this->refreshSnapshot()),
        ];
    }
}