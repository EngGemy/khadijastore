<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Exports\ProductExporter;
use App\Filament\Imports\ProductImporter;
use App\Filament\Resources\ProductResource;
use App\Models\Product;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\ExportAction::make()
                ->label('تصدير Excel')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->exporter(ProductExporter::class),
            Actions\ImportAction::make()
                ->label('رفع Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('gray')
                ->importer(ProductImporter::class),
            Actions\CreateAction::make()->label('منتج جديد'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('الكل')
                ->badge(Product::query()->count()),
            'active' => Tab::make('ظاهر')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_active', true))
                ->badge(Product::query()->where('is_active', true)->count())
                ->badgeColor('success'),
            'hidden' => Tab::make('مخفي')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_active', false))
                ->badge(Product::query()->where('is_active', false)->count())
                ->badgeColor('gray'),
            'featured' => Tab::make('منتج الأسبوع')
                ->modifyQueryUsing(fn (Builder $q) => $q->where('is_featured', true))
                ->badge(Product::query()->where('is_featured', true)->count())
                ->badgeColor('warning'),
            'no_price' => Tab::make('بدون سعر')
                ->modifyQueryUsing(fn (Builder $q) => $q->whereDoesntHave('variants', fn ($v) => $v->whereNotNull('price')))
                ->badge(Product::query()->whereDoesntHave('variants', fn ($v) => $v->whereNotNull('price'))->count())
                ->badgeColor('danger'),
            'offers' => Tab::make('فيه عروض')
                ->modifyQueryUsing(fn (Builder $q) => $q->whereHas('variants', fn ($v) => $v->where('is_offer', true)))
                ->badge(Product::query()->whereHas('variants', fn ($v) => $v->where('is_offer', true))->count()),
        ];
    }
}
