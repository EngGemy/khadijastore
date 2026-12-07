<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Models\Product;
use App\Services\Smart\AdminCopyStudio;
use App\Services\Smart\AdminIntelligenceService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SmartContentStudio extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-pencil-square';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'استوديو المحتوى';

    protected static ?string $title = 'استوديو المحتوى بالذكاء';

    protected static ?int $navigationSort = 5;

    protected static string $view = 'filament.pages.smart-content-studio';

    public ?array $data = [];

    public ?array $result = null;

    public ?string $resultFeature = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'feature' => 'copy_rewriter',
            'product_id' => null,
            'order_id' => null,
            'channel' => 'social',
            'inquiry_text' => '',
            'compare_product_ids' => [],
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Select::make('feature')->label('الأداة')->live()->required()
                ->options([
                    'copy_rewriter' => 'إعادة صياغة النصوص',
                    'meta_seo_ai' => 'ميتا SEO',
                    'faq_generator' => 'مولّد الأسئلة',
                    'campaign_copy' => 'نص الحملات',
                    'blog_topics' => 'مواضيع المدونة',
                    'wa_followup_drafts' => 'متابعة واتساب',
                    'review_reply_drafts' => 'مسودة رد مراجعة',
                    'inquiry_categorizer' => 'تصنيف استفسار',
                    'bundle_creator' => 'منشئ الحزم',
                ])
                ->selectablePlaceholder(false),
            Forms\Components\Select::make('product_id')->label('المنتج')
                ->searchable()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Forms\Get $get) => in_array($get('feature'), [
                    'copy_rewriter', 'meta_seo_ai', 'faq_generator', 'campaign_copy', 'review_reply_drafts',
                ], true))
                ->required(fn (Forms\Get $get) => in_array($get('feature'), [
                    'copy_rewriter', 'meta_seo_ai', 'faq_generator', 'campaign_copy',
                ], true)),
            Forms\Components\Select::make('order_id')->label('الطلب')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search) => Order::query()
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orderByDesc('id')
                    ->limit(20)
                    ->pluck('code', 'id'))
                ->getOptionLabelUsing(fn ($value) => Order::find($value)?->code)
                ->visible(fn (Forms\Get $get) => $get('feature') === 'wa_followup_drafts')
                ->required(fn (Forms\Get $get) => $get('feature') === 'wa_followup_drafts'),
            Forms\Components\Select::make('channel')->label('القناة')
                ->options(['social' => 'سوشيال', 'sms' => 'SMS', 'meta' => 'ميتا إعلانات'])
                ->visible(fn (Forms\Get $get) => $get('feature') === 'campaign_copy'),
            Forms\Components\Textarea::make('inquiry_text')->label('نص الاستفسار')->rows(3)
                ->visible(fn (Forms\Get $get) => in_array($get('feature'), ['inquiry_categorizer', 'review_reply_drafts'], true))
                ->required(fn (Forms\Get $get) => $get('feature') === 'inquiry_categorizer'),
            Forms\Components\TextInput::make('review_rating')->label('تقييم المراجعة')->numeric()->minValue(1)->maxValue(5)->default(5)
                ->visible(fn (Forms\Get $get) => $get('feature') === 'review_reply_drafts'),
            Forms\Components\Select::make('compare_product_ids')->label('منتجات للمقارنة')->multiple()->searchable()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Forms\Get $get) => $get('feature') === 'compare_page_builder')
                ->maxItems(4),
        ])->columns(2);
    }

    public function generate(): void
    {
        $state = $this->form->getState();
        $feature = $state['feature'] ?? 'copy_rewriter';
        $copy = app(AdminCopyStudio::class);
        $intel = app(AdminIntelligenceService::class);

        try {
            $this->result = match ($feature) {
                'copy_rewriter' => $copy->rewriteProductCopy($this->productFromState($state)),
                'meta_seo_ai' => $copy->metaSeo($this->productFromState($state)),
                'faq_generator' => $copy->faqGenerator($this->productFromState($state)),
                'campaign_copy' => $copy->campaignCopy($this->productFromState($state), $state['channel'] ?? 'social'),
                'blog_topics' => $copy->blogTopics(6),
                'wa_followup_drafts' => $intel->waFollowupDraft($this->orderFromState($state)),
                'review_reply_drafts' => $copy->reviewReplyDraft(
                    (string) ($state['inquiry_text'] ?: 'تجربة جميلة'),
                    (int) ($state['review_rating'] ?? 5)
                ),
                'inquiry_categorizer' => $intel->inquiryCategorizer((string) $state['inquiry_text']),
                'bundle_creator' => $intel->bundleCreator(),
                default => ['error' => 'أداة غير معروفة'],
            };
            $this->resultFeature = $feature;
            Notification::make()->title('تم التوليد')->success()->send();
        } catch (\Throwable $e) {
            Notification::make()->title('تعذّر التوليد')->body($e->getMessage())->danger()->send();
        }
    }

    /** @param array<string, mixed> $state */
    protected function productFromState(array $state): Product
    {
        $id = $state['product_id'] ?? null;
        if (! $id) {
            throw new \InvalidArgumentException('اختر منتجًا.');
        }

        return Product::findOrFail($id);
    }

    /** @param array<string, mixed> $state */
    protected function orderFromState(array $state): Order
    {
        $id = $state['order_id'] ?? null;
        if (! $id) {
            throw new \InvalidArgumentException('اختر طلبًا.');
        }

        return Order::findOrFail($id);
    }
}