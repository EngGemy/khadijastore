<?php

namespace App\Filament\Resources\OfferResource\Pages;

use App\Filament\Resources\OfferResource;
use App\Models\Variant;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;

class ManageOffers extends ManageRecords
{
    protected static string $resource = OfferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('عرض جديد')
                ->mutateFormDataUsing(fn (array $data): array => [...$data, 'is_offer' => true]),
            Actions\Action::make('storefront')->label('صفحة العروض في المتجر')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                ->url(route('offers'), shouldOpenInNewTab: true),
        ];
    }

    public function getTabs(): array
    {
        $offers = fn (): Builder => Variant::query()->where('is_offer', true);
        $notEnded = fn (Builder $q): Builder => $q->where(fn ($w) => $w->whereNull('offer_ends_at')->orWhere('offer_ends_at', '>', now()));

        return [
            'all' => Tab::make('الكل')->badge($offers()->count() ?: null),
            'live' => Tab::make('شغالة')->icon('heroicon-o-bolt')->badgeColor('success')
                ->badge($notEnded($offers()->where('is_active', true)->whereNotNull('price'))->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $notEnded($query->where('is_active', true)->whereNotNull('price'))),
            'ended' => Tab::make('انتهت')->icon('heroicon-o-clock')->badgeColor('danger')
                ->badge($offers()->where('offer_ends_at', '<=', now())->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('offer_ends_at', '<=', now())),
            'paused' => Tab::make('موقوفة')->icon('heroicon-o-pause-circle')->badgeColor('gray')
                ->badge($offers()->where('is_active', false)->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),
            'noprice' => Tab::make('من غير سعر')->icon('heroicon-o-exclamation-triangle')->badgeColor('warning')
                ->badge($offers()->whereNull('price')->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('price')),
        ];
    }
}
