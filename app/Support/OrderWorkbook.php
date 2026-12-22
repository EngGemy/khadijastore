<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderWorkbook
{
    /** @param  Collection<int, Order>  $orders */
    public static function download(Collection $orders): StreamedResponse
    {
        $filename = 'sanad-orders-'.now()->timezone(config('app.timezone'))->format('Y-m-d').'.xlsx';

        return response()->streamDownload(function () use ($orders) {
            $path = tempnam(sys_get_temp_dir(), 'sanad-orders');
            self::write($orders, $path);
            readfile($path);
            @unlink($path);
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /** @param  Collection<int, Order>  $orders */
    public static function write(Collection $orders, string $path): void
    {
        $orders = $orders->values();
        $writer = new Writer;
        $writer->openToFile($path);

        self::writeSummary($writer, $orders);
        self::writeOrders($writer, $orders);
        self::writeItems($writer, $orders);

        $writer->close();
    }

    /** @param  Collection<int, Order>  $orders */
    private static function writeSummary(Writer $writer, Collection $orders): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('الملخص');
        self::prepareSheet($sheet, 2, [28, 22, 22, 22]);

        $writer->addRow(Row::fromValues(['ملخص طلبات سند', '', '', ''], self::titleStyle()));
        $writer->addRow(Row::fromValues(['البند', 'القيمة', 'ملاحظة', ''], self::headerStyle()));

        $counted = $orders->filter(fn (Order $order) => in_array($order->status->value, OrderStatus::counted(), true));
        $awaiting = $orders->filter(fn (Order $order) => $order->isShipped() && ! $order->isCollected());
        $collected = $orders->filter(fn (Order $order) => $order->isCollected());

        $rows = [
            ['عدد الطلبات', $orders->count(), 'كل الطلبات في الشيت'],
            ['طلبات محتسبة كمبيعات', $counted->count(), 'متأكد + اتشحن + اتسلّم'],
            ['إجمالي المبيعات', (int) $counted->sum('total'), 'مجموع الطلبات المحتسبة'],
            ['تكلفة المنتجات', (int) $orders->sum('subtotal'), 'قبل الخصم والشحن'],
            ['الخصم', (int) $orders->sum('discount'), ''],
            ['الشحن', (int) $orders->sum('shipping_fee'), ''],
            ['لم يتم التحصيل', $awaiting->count(), 'اتشحن ولسه المبلغ ما اتحصّلش'],
            ['مبلغ لم يتم تحصيله', (int) $awaiting->sum('total'), ''],
            ['تم التحصيل', $collected->count(), ''],
            ['مبلغ التحصيل', (int) $collected->sum(fn (Order $order) => (int) $order->collected_amount), ''],
        ];

        foreach (OrderStatus::cases() as $status) {
            $rows[] = ['حالة: '.$status->label(), $orders->where('status', $status)->count(), ''];
        }

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row, self::cellStyle()));
        }
    }

    /** @param  Collection<int, Order>  $orders */
    private static function writeOrders(Writer $writer, Collection $orders): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('الطلبات');
        self::prepareSheet($sheet, 3, [16, 18, 22, 16, 16, 28, 14, 16, 12, 12, 12, 14, 16, 18, 16, 18, 16, 22, 22]);

        $headers = [
            'رقم الطلب', 'تاريخ الطلب', 'العميل', 'الموبايل', 'المحافظة', 'العنوان',
            'الحالة', 'متابعة الطلب', 'عدد الأصناف', 'تكلفة المنتجات', 'الخصم', 'تكلفة الشحن',
            'المبلغ المطلوب', 'العملة', 'الشحن', 'وقت الشحن', 'التحصيل', 'مبلغ التحصيل', 'وقت التحصيل',
        ];

        $writer->addRow(Row::fromValues(['طلبات سند'], self::titleStyle()));
        $writer->addRow(Row::fromValues($headers, self::headerStyle()));

        foreach ($orders as $order) {
            $writer->addRow(Row::fromValues([
                $order->code,
                $order->created_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                $order->customer_name,
                $order->phone,
                $order->governorate?->name,
                $order->deliveryLine(),
                $order->status->label(),
                $order->fulfillmentHeadline(),
                $order->items->count(),
                (int) $order->subtotal,
                (int) $order->discount,
                (int) $order->shipping_fee,
                (int) $order->total,
                Currency::name($order->currency ?: 'EGP'),
                $order->shippingStateLabel(),
                $order->shipped_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
                $order->isCollected() ? 'تم التحصيل' : ($order->isShipped() ? 'لم يتم التحصيل' : 'لسه'),
                $order->isCollected() ? (int) $order->collected_amount : 0,
                $order->collected_at?->timezone(config('app.timezone'))->format('Y-m-d H:i'),
            ], self::cellStyle()));
        }

        $lastRow = max(2, $orders->count() + 2);
        $sheet->setAutoFilter(new AutoFilter(0, 2, count($headers) - 1, $lastRow));
    }

    /** @param  Collection<int, Order>  $orders */
    private static function writeItems(Writer $writer, Collection $orders): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('الأصناف');
        self::prepareSheet($sheet, 3, [16, 22, 28, 22, 12, 14, 14, 16]);

        $headers = ['رقم الطلب', 'العميل', 'المنتج', 'المقاس / الوصف', 'الكمية', 'سعر الوحدة', 'إجمالي السطر', 'حالة الطلب'];
        $writer->addRow(Row::fromValues(['أصناف الطلبات'], self::titleStyle()));
        $writer->addRow(Row::fromValues($headers, self::headerStyle()));

        $count = 0;
        foreach ($orders as $order) {
            foreach ($order->items as $item) {
                $count++;
                $writer->addRow(Row::fromValues([
                    $order->code,
                    $order->customer_name,
                    $item->product_name,
                    $item->variant_name,
                    (int) $item->qty,
                    (int) $item->price,
                    (int) $item->line_total,
                    $order->status->label(),
                ], self::cellStyle()));
            }
        }

        $sheet->setAutoFilter(new AutoFilter(0, 2, count($headers) - 1, max(2, $count + 2)));
    }

    private static function prepareSheet(object $sheet, int $freezeRow, array $widths): void
    {
        $sheet->setSheetView(
            (new SheetView)
                ->setRightToLeft(true)
                ->setFreezeRow($freezeRow)
        );

        foreach ($widths as $index => $width) {
            $sheet->setColumnWidth($width, $index + 1);
        }
    }

    private static function titleStyle(): Style
    {
        return (new Style)
            ->setFontBold()
            ->setFontSize(14)
            ->setFontColor('2F4A10')
            ->setCellAlignment(CellAlignment::RIGHT);
    }

    private static function headerStyle(): Style
    {
        return (new Style)
            ->setFontBold()
            ->setFontColor(Color::WHITE)
            ->setBackgroundColor('2F4A10')
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setShouldWrapText();
    }

    private static function cellStyle(): Style
    {
        return (new Style)
            ->setCellAlignment(CellAlignment::RIGHT)
            ->setShouldWrapText();
    }
}
