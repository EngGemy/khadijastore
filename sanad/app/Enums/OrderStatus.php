<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasIcon, HasLabel
{
    case New = 'new';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::Confirmed => 'متأكد',
            self::Shipped => 'اتشحن',
            self::Delivered => 'اتسلّم',
            self::Cancelled => 'ملغي',
            self::Returned => 'مرتجع',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Confirmed => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled, self::Returned => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::New => 'heroicon-o-sparkles',
            self::Confirmed => 'heroicon-o-phone',
            self::Shipped => 'heroicon-o-truck',
            self::Delivered => 'heroicon-o-check-badge',
            self::Cancelled => 'heroicon-o-x-circle',
            self::Returned => 'heroicon-o-arrow-uturn-left',
        };
    }

    /** Statuses that count as real sales in the dashboard. */
    public static function counted(): array
    {
        return [self::Confirmed->value, self::Shipped->value, self::Delivered->value];
    }
}
