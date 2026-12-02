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
            self::Shipped => 'indigo',
            self::Delivered => 'success',
            self::Cancelled => 'gray',
            self::Returned => 'danger',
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

    /** Aliases used across the admin UI. */
    public function label(): string
    {
        return $this->getLabel();
    }

    public function color(): string
    {
        return $this->getColor();
    }

    public function icon(): string
    {
        return $this->getIcon();
    }

    /** Happy-path pipeline: جديد → متأكد → اتشحن → اتسلّم */
    public static function pipeline(): array
    {
        return [self::New, self::Confirmed, self::Shipped, self::Delivered];
    }

    public function next(): ?self
    {
        return match ($this) {
            self::New => self::Confirmed,
            self::Confirmed => self::Shipped,
            self::Shipped => self::Delivered,
            default => null,
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Delivered, self::Cancelled, self::Returned], true);
    }

    public function isFailure(): bool
    {
        return in_array($this, [self::Cancelled, self::Returned], true);
    }

    /** Timestamp column filled when entering this status. */
    public function timestampColumn(): ?string
    {
        return match ($this) {
            self::Confirmed => 'confirmed_at',
            self::Shipped => 'shipped_at',
            self::Delivered => 'delivered_at',
            default => null,
        };
    }

    /** Statuses that count as real sales in the dashboard. */
    public static function counted(): array
    {
        return [self::Confirmed->value, self::Shipped->value, self::Delivered->value];
    }

    public static function failureValues(): array
    {
        return [self::Cancelled->value, self::Returned->value];
    }
}
