<?php

namespace App\Filament\Exports;

use App\Models\Order;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

class OrderExporter extends Exporter
{
    protected static ?string $model = Order::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('code')->label('رقم الطلب'),
            ExportColumn::make('created_at')->label('التاريخ')
                ->formatStateUsing(fn ($state) => $state?->timezone(config('app.timezone'))->format('Y-m-d H:i')),
            ExportColumn::make('customer_name')->label('العميل'),
            ExportColumn::make('phone')->label('الهاتف'),
            ExportColumn::make('phone_alt')->label('هاتف بديل'),
            ExportColumn::make('whatsapp')->label('واتساب'),
            ExportColumn::make('country_code')->label('الدولة'),
            ExportColumn::make('governorate.name')->label('المحافظة'),
            ExportColumn::make('area')->label('المنطقة'),
            ExportColumn::make('address')->label('العنوان'),
            ExportColumn::make('status')->label('الحالة')
                ->formatStateUsing(fn ($state) => $state?->label() ?? (string) $state),
            ExportColumn::make('source')->label('المصدر')
                ->formatStateUsing(fn (?string $state) => match ($state) {
                    'quick' => 'طلب سريع',
                    'manual' => 'المندوب',
                    'checkout' => 'السلة',
                    default => 'السلة',
                }),
            ExportColumn::make('utm_source')->label('القناة'),
            ExportColumn::make('subtotal')->label('المجموع الفرعي'),
            ExportColumn::make('discount')->label('الخصم'),
            ExportColumn::make('shipping_fee')->label('الشحن'),
            ExportColumn::make('total')->label('الإجمالي'),
            ExportColumn::make('shipped_at')->label('وقت الشحن')
                ->formatStateUsing(fn ($state) => $state?->timezone(config('app.timezone'))->format('Y-m-d H:i')),
            ExportColumn::make('collected_amount')->label('مبلغ التحصيل'),
            ExportColumn::make('collected_at')->label('وقت التحصيل')
                ->formatStateUsing(fn ($state) => $state?->timezone(config('app.timezone'))->format('Y-m-d H:i')),
            ExportColumn::make('collection_note')->label('ملاحظة التحصيل'),
            ExportColumn::make('carrier')->label('شركة الشحن'),
            ExportColumn::make('tracking_number')->label('رقم التتبع'),
            ExportColumn::make('cancel_reason')->label('سبب الإلغاء/المرتجع'),
            ExportColumn::make('notes')->label('ملاحظات العميل'),
            ExportColumn::make('admin_notes')->label('ملاحظات داخلية'),
        ];
    }

    public static function getFormats(): array
    {
        return [
            ExportFormat::Xlsx,
            ExportFormat::Csv,
        ];
    }

    public function getXlsxHeaderCellStyle(): ?Style
    {
        return (new Style)
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('2F4A10');
    }

    public function getFileName(Export $export): string
    {
        return 'sanad-orders-'.now()->timezone(config('app.timezone'))->format('Y-m-d');
    }

    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'تم تصدير '.number_format($export->successful_rows).' طلب.';

        if ($failed = $export->getFailedRowsCount()) {
            $body .= ' فشل '.number_format($failed).' صف.';
        }

        return $body;
    }
}
