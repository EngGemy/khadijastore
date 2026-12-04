<?php

namespace App\Filament\Pages;

use App\Models\Category;
use App\Models\Product;
use App\Models\Variant;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;

class BulkPriceUpdate extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationGroup = 'الكتالوج';

    protected static ?string $navigationLabel = 'تحديث أسعار جملة';

    protected static ?string $title = 'تحديث الأسعار بالجملة';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.bulk-price-update';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'scope' => 'category',
            'percent' => 5,
            'direction' => 'up',
            'include_offers' => false,
            'round_to' => 5,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Select::make('scope')->label('النطاق')->options([
                'category' => 'حسب الفئة',
                'products' => 'منتجات محددة',
                'all' => 'كل المنتجات النشطة',
            ])->required()->live(),
            Forms\Components\Select::make('category_id')->label('الفئة')
                ->options(fn () => Category::query()->orderBy('sort')->pluck('name', 'id'))
                ->visible(fn (Get $get) => $get('scope') === 'category')
                ->required(fn (Get $get) => $get('scope') === 'category'),
            Forms\Components\Select::make('product_ids')->label('المنتجات')
                ->multiple()
                ->searchable()
                ->options(fn () => Product::query()->orderBy('name')->pluck('name', 'id'))
                ->visible(fn (Get $get) => $get('scope') === 'products')
                ->required(fn (Get $get) => $get('scope') === 'products'),
            Forms\Components\Select::make('direction')->label('الاتجاه')
                ->options(['up' => 'زيادة', 'down' => 'تخفيض'])
                ->required(),
            Forms\Components\TextInput::make('percent')->label('النسبة %')->numeric()->required()->minValue(0.1)->maxValue(90)->suffix('%'),
            Forms\Components\Select::make('round_to')->label('تقريب لـ')
                ->options([1 => '١ جنيه', 5 => '٥ جنيه', 10 => '١٠ جنيه'])
                ->default(5),
            Forms\Components\Toggle::make('include_offers')->label('يشمل العروض')->default(false),
        ])->columns(2);
    }

    public function previewCount(): int
    {
        return $this->variantsQuery()->count();
    }

    protected function variantsQuery()
    {
        $data = $this->data ?? [];
        $q = Variant::query()->whereNotNull('price')->where('is_active', true);

        if (! ($data['include_offers'] ?? false)) {
            $q->where('is_offer', false);
        }

        return match ($data['scope'] ?? 'category') {
            'category' => $q->whereHas('product', fn ($p) => $p->where('category_id', $data['category_id'] ?? 0)->where('is_active', true)),
            'products' => $q->whereIn('product_id', $data['product_ids'] ?? []),
            default => $q->whereHas('product', fn ($p) => $p->where('is_active', true)),
        };
    }

    public function apply(): void
    {
        $data = $this->form->getState();
        $percent = (float) $data['percent'];
        $factor = ($data['direction'] === 'down') ? (1 - $percent / 100) : (1 + $percent / 100);
        $roundTo = max(1, (int) ($data['round_to'] ?? 1));
        $updated = 0;

        DB::transaction(function () use ($factor, $roundTo, &$updated) {
            foreach ($this->variantsQuery()->lockForUpdate()->get() as $variant) {
                $new = (int) (round(((int) $variant->price * $factor) / $roundTo) * $roundTo);
                $new = max(1, $new);
                if ($new === (int) $variant->price) {
                    continue;
                }
                $variant->forceFill([
                    'old_price' => $variant->old_price ?: $variant->price,
                    'price' => $new,
                ])->save();
                $updated++;
            }
        });

        Notification::make()
            ->title("اتحدّث {$updated} سعر")
            ->success()
            ->send();
    }
}
