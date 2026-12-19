<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use App\Support\Currency;
use App\Support\VisitCounter;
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

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'إعدادات المتجر';

    protected static string $view = 'filament.pages.store-settings';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public ?array $data = [];

    private const LISTS = ['trust_badges', 'order_steps', 'about_facts'];

    private const ICONS = ['cash' => 'فلوس', 'truck' => 'عربية توصيل', 'leaf' => 'ورقة شجر', 'box' => 'علبة', 'shield' => 'درع / ضمان', 'star' => 'نجمة', 'check' => 'علامة صح', 'phone' => 'تليفون', 'wa' => 'واتساب', 'tag' => 'عرض / خصم'];

    public function mount(): void
    {
        $data = Setting::all_();
        foreach (self::LISTS as $key) {
            $data[$key] = setting_list($key);
        }
        $data['store_currency_lyd'] = strtoupper((string) ($data['store_currency'] ?? 'EGP')) === 'LYD';
        $data['fx_auto'] = filter_var($data['fx_auto'] ?? '1', FILTER_VALIDATE_BOOLEAN);
        $this->form->fill($data);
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
                    Forms\Components\Section::make('العملة والسعر العالمي')->description('مصر وأي دولة غير ليبيا تشوف الجنيه. زائر ليبيا يشوف الدينار، والحسبة من سعر الدولار العالمي.')->columns(2)->columnSpanFull()->schema([
                        Forms\Components\Toggle::make('store_currency_lyd')->label('اعرض الدينار لزوار ليبيا')->inline(false)
                            ->helperText('مقفول = كل الزوار يشوفوا الجنيه. مصر دايمًا بالجنيه حتى لو الزرار مفتوح.'),
                        Forms\Components\Toggle::make('fx_auto')->label('حدّث السعر العالمي تلقائي')->inline(false)
                            ->helperText('كل ما سعر الدولار يتغير، أسعار الموقع بالدينار تتحدث لوحدها.'),
                        Forms\Components\TextInput::make('fx_lyd_per_egp')->label('دينار لكل ١ جنيه (يدوي)')->numeric()->step('0.000001')->minValue(0.000001)
                            ->helperText('يتستخدم لو التحديث التلقائي مقفول، أو لو المصدر العالمي وقع.')
                            ->visible(fn (Forms\Get $get) => ! $get('fx_auto')),
                        Forms\Components\Placeholder::make('fx_preview')->label('الحسبة الحالية')->columnSpanFull()
                            ->content(fn () => Currency::previewLine()),
                    ]),
                    Forms\Components\Textarea::make('announcements')->label('الشريط المتحرك (سطر لكل جملة)')->rows(4)->columnSpanFull(),
                    Forms\Components\Section::make('عرض تكميلي تلقائي')->description('لما العميل يطلب منتج، يتضاف معاه أوتوماتيك لحد منتجين من «يكمل مع» بخصم.')->columns(3)->columnSpanFull()->schema([
                        Forms\Components\Toggle::make('auto_pair_offer_enabled')->label('تفعيل العرض التكميلي')->inline(false),
                        Forms\Components\TextInput::make('auto_pair_offer_discount')->label('نسبة الخصم')->numeric()->minValue(0)->maxValue(90)->suffix('%')->default(10),
                        Forms\Components\TextInput::make('auto_pair_offer_limit')->label('عدد المنتجات')->numeric()->minValue(0)->maxValue(5)->default(2)
                            ->helperText('من حقل «يكمل مع» في كل منتج'),
                    ]),
                ]),
                Forms\Components\Tabs\Tab::make('التوصيل والاسترجاع')->icon('heroicon-o-truck')->columns(2)->schema([
                    Forms\Components\TextInput::make('delivery_days')->label('مدة التوصيل (بالأيام)')->placeholder('2-4')
                        ->helperText('رقم أو مدى زي 2-4. بيظهر لجوجل وللـ AI ولصفحة «من نحن». فاضي = مش هيتذكر.'),
                    Forms\Components\TextInput::make('return_days')->label('مدة الاسترجاع (بالأيام)')->numeric()->minValue(0)
                        ->helperText('فاضي أو 0 = مفيش سياسة استرجاع معلنة.'),
                    Forms\Components\Textarea::make('return_policy')->label('سياسة الاسترجاع والاستبدال باختصار')->rows(3)->maxLength(300)->columnSpanFull(),
                ]),
                Forms\Components\Tabs\Tab::make('الواجهة')->icon('heroicon-o-film')->columns(2)->schema([
                    Forms\Components\TextInput::make('hero_title')->label('العنوان'),
                    Forms\Components\TextInput::make('hero_highlight')->label('الجزء الدهبي من العنوان'),
                    Forms\Components\Textarea::make('hero_text')->label('النص تحت العنوان')->rows(2)->columnSpanFull(),
                    Forms\Components\FileUpload::make('hero_image')->label('صورة الخلفية')->image()->directory('site'),
                    Forms\Components\FileUpload::make('hero_video')->label('فيديو الموبايل في الواجهة (9:16)')->directory('site')->acceptedFileTypes(['video/mp4'])->maxSize(51200),
                    Forms\Components\FileUpload::make('brand_video')->label('فيديو «حكاية سند»')->directory('site')->acceptedFileTypes(['video/mp4'])->maxSize(51200),
                ]),
                Forms\Components\Tabs\Tab::make('المحتوى')->icon('heroicon-o-document-text')->schema([
                    Forms\Components\Placeholder::make('content_help')->hiddenLabel()
                        ->content('اكتب {store} في أي نص وهيتبدل باسم المتجر تلقائيًا. لو سبت أي حقل فاضي هيرجع للنص الأصلي.'),
                    Forms\Components\Section::make('الصفحة الرئيسية')->columns(2)->collapsible()->schema([
                        Forms\Components\TextInput::make('hero_badge')->label('الشارة فوق عنوان الواجهة')->columnSpanFull(),
                        Forms\Components\TextInput::make('home_about_title')->label('عنوان قسم «مين هو المتجر»'),
                        Forms\Components\TextInput::make('order_steps_title')->label('عنوان خطوات الطلب'),
                        Forms\Components\Textarea::make('home_about_text')->label('نص قسم «مين هو المتجر»')->rows(3)->columnSpanFull()
                            ->helperText('{products} = أسماء أشهر المنتجات تلقائيًا.'),
                        Forms\Components\TextInput::make('brand_eyebrow')->label('قسم الفيديو: الكلمة الصغيرة'),
                        Forms\Components\TextInput::make('brand_title')->label('قسم الفيديو: العنوان'),
                        Forms\Components\Textarea::make('brand_text')->label('قسم الفيديو: النص')->rows(2)->columnSpanFull(),
                    ]),
                    Forms\Components\Section::make('شارات الثقة')->description('بتظهر تحت عنوان الواجهة وفي صفحة كل منتج.')->collapsible()->schema([
                        Forms\Components\Repeater::make('trust_badges')->hiddenLabel()->columns(3)->reorderable()->maxItems(6)->defaultItems(0)
                            ->addActionLabel('أضف شارة')
                            ->schema([
                                Forms\Components\Select::make('icon')->label('الأيقونة')->options(self::ICONS)->required(),
                                Forms\Components\TextInput::make('text')->label('النص')->required()->columnSpan(2),
                            ]),
                    ]),
                    Forms\Components\Section::make('خطوات الطلب')->description('في الرئيسية وصفحة «من نحن».')->collapsible()->schema([
                        Forms\Components\Repeater::make('order_steps')->hiddenLabel()->columns(3)->reorderable()->maxItems(4)->defaultItems(0)
                            ->addActionLabel('أضف خطوة')
                            ->schema([
                                Forms\Components\TextInput::make('title')->label('الخطوة')->required(),
                                Forms\Components\TextInput::make('text')->label('الشرح')->required()->columnSpan(2),
                            ]),
                    ]),
                    Forms\Components\Section::make('صفحة «من نحن»')->collapsible()->schema([
                        Forms\Components\Textarea::make('about_intro')->label('أول جملة (تعريف المتجر)')->rows(2)
                            ->helperText('جملة واحدة واضحة: إنتو مين، بتبيعوا إيه، بتوصلوا فين. دي اللي ChatGPT وجوجل بيقتبسوها.'),
                        Forms\Components\Textarea::make('about_text')->label('فقرة التعريف')->rows(3),
                        Forms\Components\Repeater::make('about_facts')->label('المتجر في سطور')->columns(3)->reorderable()->defaultItems(0)
                            ->helperText('أول 4 بيظهروا كمان في الرئيسية. مصاريف الشحن ومدة التوصيل والاسترجاع وطرق الطلب بيتضافوا تلقائيًا.')
                            ->addActionLabel('أضف معلومة')
                            ->schema([
                                Forms\Components\TextInput::make('label')->label('العنوان')->required(),
                                Forms\Components\TextInput::make('value')->label('المعلومة')->required()->columnSpan(2),
                            ]),
                    ]),
                    Forms\Components\Section::make('الفوتر والتنبيه')->columns(2)->collapsible()->schema([
                        Forms\Components\Textarea::make('footer_text')->label('نص الفوتر')->rows(2),
                        Forms\Components\Textarea::make('disclaimer')->label('التنبيه الطبي')->rows(2)
                            ->helperText('بيظهر في صفحات المنتجات والفوتر وملفات الذكاء الاصطناعي.'),
                    ]),
                ]),
                Forms\Components\Tabs\Tab::make('تنبيه المشتريات')->icon('heroicon-o-bell-alert')->columns(2)->schema([
                    Forms\Components\Toggle::make('social_proof_enabled')->label('إظهار تنبيه «فلان اشترى الآن» على الموبايل'),
                    Forms\Components\TextInput::make('social_proof_interval')->label('يظهر كل كام ثانية')->numeric()->minValue(8)->suffix('ثانية')->default(20),
                    Forms\Components\Section::make('عداد زيارات الموقع')->description('الرقم اللي بيظهر للزوار = الرقم الأساسي + الزيارات الحقيقية (مرة واحدة لكل جلسة متصفح).')->columns(2)->columnSpanFull()->schema([
                        Forms\Components\Toggle::make('visit_counter_enabled')->label('إظهار عداد الزيارات في الفوتر')->columnSpanFull(),
                        Forms\Components\TextInput::make('visit_counter_base')->label('الرقم الأساسي (نبدأ منه)')->numeric()->minValue(0)->required()
                            ->helperText('رقم كبير يعطي إحساس بقوة الموقع، والزيارات الحقيقية بتزيد فوقه.'),
                        Forms\Components\Placeholder::make('visit_counter_stats')->label('الوضع الحالي')
                            ->content(fn () => 'حقيقي: '.number_format(VisitCounter::real()).' · الظاهر للزوار: '.VisitCounter::formatted()),
                    ]),
                ]),
                Forms\Components\Tabs\Tab::make('الأسئلة')->icon('heroicon-o-question-mark-circle')->schema([
                    Forms\Components\Textarea::make('faq')->label('سطر لكل سؤال: السؤال|الإجابة')->rows(8),
                ]),
                Forms\Components\Tabs\Tab::make('السيو والذكاء الاصطناعي')->icon('heroicon-o-magnifying-glass')->columns(2)->schema([
                    Forms\Components\Textarea::make('seo_description')->label('وصف المتجر (جوجل + ChatGPT وباقي الـ AI)')->rows(3)->maxLength(300)->columnSpanFull()
                        ->helperText('جملتين بسيطتين بيقولوا إنتو مين وبتبيعوا إيه وبتوصلوا فين. بيظهر في نتائج البحث وفي ملف llms.txt.'),
                    Forms\Components\Textarea::make('seo_keywords')->label('كلمات مفتاحية (مفصولة بفاصلة)')->rows(2)->columnSpanFull(),
                    Forms\Components\Fieldset::make('عناوين الصفحات في جوجل')->columns(2)->schema([
                        Forms\Components\TextInput::make('seo_title_home')->label('الرئيسية')->maxLength(70),
                        Forms\Components\TextInput::make('seo_title_shop')->label('كل المنتجات')->maxLength(70),
                        Forms\Components\TextInput::make('seo_title_offers')->label('العروض')->maxLength(70),
                        Forms\Components\TextInput::make('seo_title_about')->label('من نحن')->maxLength(70),
                        Forms\Components\TextInput::make('seo_title_contact')->label('تواصل')->maxLength(70),
                        Forms\Components\TextInput::make('seo_product_suffix')->label('بعد اسم المنتج أو القسم')->maxLength(45)
                            ->helperText('مثال: «جينسنج — اطلب أونلاين بالدفع عند الاستلام». المنتج اللي ليه عنوان خاص بياخده هو.'),
                        Forms\Components\Placeholder::make('titles_help')->hiddenLabel()->columnSpanFull()
                            ->content('{store} = اسم المتجر. خلي العنوان أقل من 60 حرف علشان يظهر كامل في جوجل.'),
                    ]),
                    Forms\Components\TextInput::make('google_site_verification')->label('Google Search Console — كود التحقق')->helperText('الكود بس من وسم meta (قيمة content).'),
                    Forms\Components\TextInput::make('bing_site_verification')->label('Bing Webmaster — كود التحقق'),
                    Forms\Components\Placeholder::make('seo_links')->label('روابط مهمة')->columnSpanFull()
                        ->content(new \Illuminate\Support\HtmlString(
                            '<div dir="ltr" class="space-y-1 text-sm"><a class="text-primary-600 underline" target="_blank" href="'.url('/sitemap.xml').'">'.url('/sitemap.xml').'</a><br>'
                            .'<a class="text-primary-600 underline" target="_blank" href="'.url('/robots.txt').'">'.url('/robots.txt').'</a><br>'
                            .'<a class="text-primary-600 underline" target="_blank" href="'.url('/llms.txt').'">'.url('/llms.txt').'</a> · <a class="text-primary-600 underline" target="_blank" href="'.url('/llms-full.txt').'">llms-full.txt</a><br>'
                            .'IndexNow key: <a class="text-primary-600 underline" target="_blank" href="'.url('/'.\App\Support\IndexNow::key().'.txt').'">'.\App\Support\IndexNow::key().'.txt</a>'
                            .' — '.(\App\Support\IndexNow::enabled() ? 'شغال: أي تعديل في منتج أو عرض بيتبلغ لـ Bing وChatGPT فورًا' : 'هيشتغل تلقائيًا على السيرفر الحقيقي (production)').'</div>'
                        )),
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
        return [
            Action::make('refreshFx')->label('حدّث السعر العالمي الآن')->color('gray')->action(function () {
                $ok = Currency::refresh();
                Notification::make()->title($ok ? 'سعر الصرف اتحدث' : 'تعذر التحديث، استخدمنا آخر سعر محفوظ')->{$ok ? 'success' : 'warning'}()->send();
                $this->mount();
            }),
            Action::make('save')->label('حفظ')->submit('save'),
        ];
    }

    public function save(): void
    {
        $state = $this->form->getState();
        foreach (self::LISTS as $key) {
            $state[$key] = array_values($state[$key] ?? []);
        }
        // Real visit tally is incremented by middleware — never overwrite it from this form.
        unset($state['visit_counter_real'], $state['visit_counter_stats'], $state['fx_preview']);
        $state['store_currency'] = ! empty($state['store_currency_lyd']) ? 'LYD' : 'EGP';
        $state['fx_auto'] = ! empty($state['fx_auto']) ? '1' : '0';
        unset($state['store_currency_lyd']);
        Setting::put($state);
        if ($state['store_currency'] === 'LYD' && $state['fx_auto'] === '1') {
            Currency::refresh();
        }
        Notification::make()->title('اتحفظ')->success()->send();
    }
}
