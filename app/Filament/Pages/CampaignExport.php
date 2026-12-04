<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Governorate;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Pages\Page;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignExport extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'المبيعات';

    protected static ?string $navigationLabel = 'تصدير حملات';

    protected static ?string $title = 'تصدير أرقام للحملات';

    protected static ?int $navigationSort = 8;

    protected static string $view = 'filament.pages.campaign-export';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'tier' => null,
            'governorate_id' => null,
            'delivered_only' => true,
            'min_orders' => 1,
        ]);
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Select::make('tier')->label('الدرجة')
                ->options(Customer::TIERS)
                ->placeholder('الكل'),
            Forms\Components\Select::make('governorate_id')->label('المحافظة')
                ->options(fn () => Governorate::query()->orderBy('sort')->pluck('name', 'id'))
                ->searchable()
                ->placeholder('الكل'),
            Forms\Components\TextInput::make('min_orders')->label('حد أدنى للطلبات')->numeric()->minValue(1)->default(1),
            Forms\Components\Toggle::make('delivered_only')->label('عملاء استلموا طلب مرة على الأقل')->default(true),
        ])->columns(2);
    }

    public function export(): StreamedResponse
    {
        $data = $this->form->getState();
        $q = Customer::query()->orderBy('name');

        if (filled($data['tier'] ?? null)) {
            $q->where('tier', $data['tier']);
        }
        if (filled($data['governorate_id'] ?? null)) {
            $q->where('governorate_id', $data['governorate_id']);
        }
        if (($data['min_orders'] ?? 1) > 1) {
            $q->where('orders_count', '>=', (int) $data['min_orders']);
        }
        if ($data['delivered_only'] ?? true) {
            $q->whereExists(function ($sub) {
                $sub->selectRaw('1')
                    ->from('orders')
                    ->whereColumn('orders.phone', 'customers.phone')
                    ->where('orders.status', OrderStatus::Delivered->value)
                    ->whereNull('orders.deleted_at');
            });
        }

        $rows = $q->get(['name', 'phone', 'whatsapp', 'tier', 'governorate_id', 'orders_count']);
        $govs = Governorate::query()->pluck('name', 'id');
        $filename = 'campaign-phones-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows, $govs) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['الاسم', 'الموبايل', 'واتساب', 'الدرجة', 'المحافظة', 'الطلبات']);
            foreach ($rows as $c) {
                fputcsv($out, [
                    $c->name,
                    $c->phone,
                    $c->whatsapp ?: $c->phone,
                    Customer::TIERS[$c->tier ?? 'regular'] ?? $c->tier,
                    $govs[$c->governorate_id] ?? '',
                    $c->orders_count,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function getPreviewCountProperty(): int
    {
        // lightweight estimate using same filters without loading rows
        try {
            $data = $this->data ?? [];
            $q = Customer::query();
            if (filled($data['tier'] ?? null)) {
                $q->where('tier', $data['tier']);
            }
            if (filled($data['governorate_id'] ?? null)) {
                $q->where('governorate_id', $data['governorate_id']);
            }
            if (($data['min_orders'] ?? 1) > 1) {
                $q->where('orders_count', '>=', (int) $data['min_orders']);
            }
            if ($data['delivered_only'] ?? true) {
                $q->whereExists(function ($sub) {
                    $sub->selectRaw('1')
                        ->from('orders')
                        ->whereColumn('orders.phone', 'customers.phone')
                        ->where('orders.status', OrderStatus::Delivered->value)
                        ->whereNull('orders.deleted_at');
                });
            }

            return $q->count();
        } catch (\Throwable) {
            return 0;
        }
    }
}
