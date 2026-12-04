<?php

namespace App\Filament\Exports;

use App\Models\Product;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class ProductExporter extends Exporter
{
    protected static ?string $model = Product::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('id')->label('المعرف'),
            ExportColumn::make('name')->label('اسم المنتج'),
            ExportColumn::make('slug')->label('الرابط'),
            ExportColumn::make('category.name')->label('القسم'),
            ExportColumn::make('subtitle')->label('سطر تحت الاسم'),
            ExportColumn::make('badge')->label('شارة'),
            ExportColumn::make('description')->label('الوصف'),
            ExportColumn::make('is_active')->label('ظاهر')
                ->formatStateUsing(fn ($state) => $state ? 'نعم' : 'لا'),
            ExportColumn::make('is_featured')->label('منتج الأسبوع')
                ->formatStateUsing(fn ($state) => $state ? 'نعم' : 'لا'),
            ExportColumn::make('sort')->label('الترتيب'),
            ExportColumn::make('variants_count')->label('عدد الاختيارات')
                ->state(fn (Product $r) => $r->variants()->count()),
            ExportColumn::make('min_price')->label('أقل سعر')
                ->state(fn (Product $r) => $r->variants()->whereNotNull('price')->min('price')),
            ExportColumn::make('cost_per_gram')->label('تكلفة الجرام'),
            ExportColumn::make('price_per_gram')->label('سعر الجرام'),
            ExportColumn::make('discount_price_per_gram')->label('سعر الجرام بعد الخصم'),
            ExportColumn::make('meta_title')->label('عنوان SEO'),
            ExportColumn::make('meta_description')->label('وصف SEO'),
        ];
    }

    public static function getFormats(): array
    {
        return [
            ExportFormat::Xlsx,
            ExportFormat::Csv,
        ];
    }

    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'تم تصدير '.number_format($export->successful_rows).' منتج.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' فشل '.number_format($failed).' صف.';
        }

        return $body;
    }
}
