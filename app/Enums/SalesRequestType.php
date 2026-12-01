<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum SalesRequestType: string implements HasColor, HasIcon, HasLabel
{
    case Consultation = 'consultation';
    case Call = 'call';
    case FollowUp = 'follow_up';

    public function getLabel(): string
    {
        return match ($this) {
            self::Consultation => 'استشارة',
            self::Call => 'مكالمة',
            self::FollowUp => 'متابعة طلب',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Consultation => 'success',
            self::Call => 'info',
            self::FollowUp => 'warning',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Consultation => 'heroicon-o-light-bulb',
            self::Call => 'heroicon-o-phone',
            self::FollowUp => 'heroicon-o-truck',
        };
    }
}
