<?php

namespace App\Filament\Pages;

use App\Services\Smart\AdminIntelligenceService;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class SmartCustomersAi extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'ذكاء سند';

    protected static ?string $navigationLabel = 'عملاء ونية';

    protected static ?string $title = 'ذكاء العملاء';

    protected static ?int $navigationSort = 4;

    protected static string $view = 'filament.pages.smart-customers-ai';

    public ?array $data = [];

    public ?array $ltvResult = null;

    public ?array $phoneRisk = null;

    public ?array $churn = null;

    public ?array $abandoned = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill(['phone' => '', 'inactive_days' => 60]);
        $this->refreshSegments();
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\TextInput::make('phone')->label('موبايل العميل')->tel()->placeholder('01xxxxxxxxx'),
            Forms\Components\Actions::make([
                Forms\Components\Actions\Action::make('ltv')
                    ->label('تقييم القيمة')
                    ->action(fn () => $this->runLtv()),
                Forms\Components\Actions\Action::make('risk')
                    ->label('فحص الرقم')
                    ->action(fn () => $this->runPhoneRisk()),
            ])->columnSpanFull(),
        ])->columns(2);
    }

    public function refreshSegments(): void
    {
        $intel = app(AdminIntelligenceService::class);
        $days = (int) ($this->data['inactive_days'] ?? 60);
        $this->churn = $intel->churnRisk($days);
        $this->abandoned = $intel->abandonedIntent(24);
    }

    public function runLtv(): void
    {
        $phone = trim((string) ($this->data['phone'] ?? ''));
        if ($phone === '') {
            Notification::make()->title('اكتب رقم الموبايل أولًا')->warning()->send();

            return;
        }
        $this->ltvResult = app(AdminIntelligenceService::class)->ltvScoring($phone);
    }

    public function runPhoneRisk(): void
    {
        $phone = trim((string) ($this->data['phone'] ?? ''));
        if ($phone === '') {
            Notification::make()->title('اكتب رقم الموبايل أولًا')->warning()->send();

            return;
        }
        $this->phoneRisk = app(AdminIntelligenceService::class)->riskPhoneHints($phone);
    }

    protected function getHeaderActions(): array
    {
        return [
            \Filament\Actions\Action::make('refresh_churn')
                ->label('تحديث التسرب والنية')
                ->icon('heroicon-o-arrow-path')
                ->action(fn () => $this->refreshSegments()),
        ];
    }
}