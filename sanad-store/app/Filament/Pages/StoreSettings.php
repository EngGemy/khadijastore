<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class StoreSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationGroup = 'الإعدادات';

    protected static ?string $navigationLabel = 'إعدادات المتجر';

    protected static ?string $title = 'إعدادات المتجر';

    protected static string $view = 'filament.pages.store-settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::all_());
    }

    public function form(Form $form): Form
    {
        return $form->statePath('data')->schema([
            Forms\Components\Tabs::make()->persistTabInQueryString()->tabs([
                Forms\Components\Tabs\Tab::make('عام')->icon('heroicon-o-building-storefront')->columns(2)->schema([
                    Forms\Components\TextInput::make('store_name')->label('اسم المتجر')->required(),
                    Forms\Components\TextInput::make('tagline')->label('الشعار')->required(),
                    Forms\Components\TextInput::make('phone')->label('رقم التليفون')->tel()->required(),
                    Forms\Components\TextInput::make('whatsapp')->label('رقم الواتساب (دولي من غير +)')->required()->placeholder('201005504837'),
                    Forms\Components\TextInput::make('free_shipping_over')->label('شحن مجاني فوق')->numeric()->suffix('ج')->helperText('فاضي = مفيش'),
                    Forms\Components\Textarea::make('announcements')->label('الشريط المتحرك (سطر لكل جملة)')->rows(4),
                ]),
                Forms\Components\Tabs\Tab::make('الواجهة')->icon('heroicon-o-film')->columns(2)->schema([
                    Forms\Components\TextInput::make('hero_title')->label('العنوان'),
                    Forms\Components\TextInput::make('hero_highlight')->label('الجزء الدهبي من العنوان'),
                    Forms\Components\Textarea::make('hero_text')->label('النص تحت العنوان')->rows(2)->columnSpanFull(),
                    Forms\Components\FileUpload::make('hero_image')->label('صورة الخلفية')->image()->directory('site'),
                    Forms\Components\FileUpload::make('hero_video')->label('فيديو الموبايل في الواجهة (9:16)')->directory('site')->acceptedFileTypes(['video/mp4'])->maxSize(51200),
                    Forms\Components\FileUpload::make('brand_video')->label('فيديو «حكاية سند»')->directory('site')->acceptedFileTypes(['video/mp4'])->maxSize(51200),
                ]),
                Forms\Components\Tabs\Tab::make('الأسئلة')->icon('heroicon-o-question-mark-circle')->schema([
                    Forms\Components\Textarea::make('faq')->label('سطر لكل سؤال: السؤال|الإجابة')->rows(8),
                ]),
                Forms\Components\Tabs\Tab::make('السوشيال والإعلانات')->icon('heroicon-o-megaphone')->columns(2)->schema([
                    Forms\Components\TextInput::make('facebook')->label('فيسبوك')->url(),
                    Forms\Components\TextInput::make('instagram')->label('انستجرام')->url(),
                    Forms\Components\TextInput::make('tiktok')->label('تيك توك')->url(),
                    Forms\Components\TextInput::make('meta_pixel_id')->label('Meta Pixel ID')
                        ->helperText('بيتتبع: زيارة منتج، إضافة للسلة، بدء الطلب، وإتمام الطلب. بيساعد الإعلانات تجيب مشترين مش بس رسايل.'),
                ]),
            ]),
        ]);
    }

    protected function getFormActions(): array
    {
        return [Action::make('save')->label('حفظ')->submit('save')];
    }

    public function save(): void
    {
        Setting::put($this->form->getState());
        Notification::make()->title('اتحفظ')->success()->send();
    }
}
