<?php

namespace App\Support;

use App\Models\Order;

class ShippingCompanySlip
{
    public const CONTENT = 'أعشاب طبيه';

    public static function text(Order $order): string
    {
        $order->loadMissing('governorate');

        $country = $order->country_code ?: 'EG';
        $name = trim((string) $order->customer_name);
        $phone = phone_display_local($order->phone, $country) ?: trim((string) $order->phone);
        $alt = filled($order->phone_alt)
            ? (phone_display_local($order->phone_alt, $country) ?: trim((string) $order->phone_alt))
            : null;

        $countryName = $country !== 'EG'
            ? trim((string) (config("countries.{$country}.name") ?: $country))
            : null;

        $address = collect([
            $countryName,
            $order->governorate?->name,
            $order->area,
            $order->address,
        ])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->implode(' ');

        $notes = collect([
            $order->notes,
            $order->admin_notes,
            $order->shipped_note,
        ])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values();

        $lines = [
            '📌 اسم المستلم  '.$name,
            '📌 رقم الهاتف',
            $phone,
        ];

        if (filled($alt) && $alt !== $phone) {
            $lines[] = $alt;
        }

        $lines[] = '📌 عنوان   '.$address;

        foreach ($notes as $note) {
            $lines[] = $note;
        }

        $lines[] = '📌 محتوى الشحنة '.self::CONTENT.' ';
        $unit = ($order->currency ?: 'EGP') === 'LYD' ? 'دينار' : 'جنيه';
        $lines[] = ' '.((int) $order->total).$unit.' بالتوصيل.';

        return implode("\n", $lines);
    }

    /** @param  iterable<int, Order>  $orders */
    public static function texts(iterable $orders): string
    {
        return collect($orders)
            ->map(fn (Order $order) => self::text($order))
            ->implode("\n\n----------\n\n");
    }
}
