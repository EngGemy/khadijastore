<?php

namespace App\Filament\Pages;

use App\Services\Smart\AdminIntelligenceService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SmartOpsBriefing extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-sun';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'ملخص التشغيل';

    protected static ?string $title = 'ملخص التشغيل اليومي';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.smart-ops-briefing';

    public ?array $briefing = null;

    /** @var list<string> */
    public array $nextActions = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->loadBriefing();
    }

    public function loadBriefing(): void
    {
        $intel = app(AdminIntelligenceService::class);
        $this->briefing = $intel->dailyOpsBriefing();
        $this->nextActions = $intel->nextBestActions()['actions'] ?? [];
    }

    public function refreshBriefing(): void
    {
        $this->loadBriefing();
        Notification::make()->title('تم تحديث الملخص')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('refresh')
                ->label('تحديث الملخص')
                ->icon('heroicon-o-arrow-path')
                ->action(fn () => $this->refreshBriefing()),
        ];
    }
}