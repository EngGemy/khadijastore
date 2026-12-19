<?php

namespace App\Support;

/**
 * Visual polish pack: 50 look-and-feel upgrades across the storefront,
 * admin dashboard, price quotes, and invoices.
 */
class LookPack
{
    /** @return list<array{id:int,key:string,group:string,title_ar:string,description_ar:string}> */
    public static function all(): array
    {
        return [
            ['id' => 1, 'key' => 'scroll_progress', 'group' => 'store', 'title_ar' => 'شريط تقدم التصفح', 'description_ar' => 'خط ذهبي رفيع فوق الصفحة يوضح قد إيه نزلت.'],
            ['id' => 2, 'key' => 'back_to_top', 'group' => 'store', 'title_ar' => 'رجوع لأعلى', 'description_ar' => 'زر يظهر بعد النزول ويرجعك لأول الصفحة.'],
            ['id' => 3, 'key' => 'header_scrolled', 'group' => 'store', 'title_ar' => 'هيدر بعد السكرول', 'description_ar' => 'ظل أوضح للهيدر لما الصفحة تتحرك.'],
            ['id' => 4, 'key' => 'price_tabular', 'group' => 'store', 'title_ar' => 'أرقام أسعار ثابتة', 'description_ar' => 'الأسعار بعرض رقم ثابت علشان متتهزش.'],
            ['id' => 5, 'key' => 'gold_section_rule', 'group' => 'store', 'title_ar' => 'خط ذهبي للعناوين', 'description_ar' => 'عناوين الأقسام ليها لمسة ذهبية خفيفة.'],
            ['id' => 6, 'key' => 'image_fade', 'group' => 'store', 'title_ar' => 'ظهور الصور بهدوء', 'description_ar' => 'صور المنتجات تظهر بتدرج خفيف بعد التحميل.'],
            ['id' => 7, 'key' => 'card_focus', 'group' => 'store', 'title_ar' => 'تركيز أوضح للكروت', 'description_ar' => 'كروت المنتجات ليها حلقة تركيز ظاهرة بالكيبورد.'],
            ['id' => 8, 'key' => 'selection_brand', 'group' => 'store', 'title_ar' => 'تحديد النص بلون سند', 'description_ar' => 'تحديد النص بلون أخضر/ذهبي بدل الأزرق الافتراضي.'],
            ['id' => 9, 'key' => 'scrollbar_soft', 'group' => 'store', 'title_ar' => 'شريط تمرير هادي', 'description_ar' => 'سكرول أرفع وأقرب لهوية المتجر على الديسكتوب.'],
            ['id' => 10, 'key' => 'safe_area', 'group' => 'store', 'title_ar' => 'هوامش الموبايل الآمنة', 'description_ar' => 'مراعاة شريط الآيفون تحت وفوق.'],
            ['id' => 11, 'key' => 'reduce_motion', 'group' => 'store', 'title_ar' => 'احترام تقليل الحركة', 'description_ar' => 'الحركات الزيادة بتتقفل لو الجهاز طالب كده.'],
            ['id' => 12, 'key' => 'print_store', 'group' => 'store', 'title_ar' => 'طباعة أنضف للمتجر', 'description_ar' => 'إخفاء الهيدر والتبويبات عند طباعة صفحات المتجر.'],
            ['id' => 13, 'key' => 'link_underline', 'group' => 'store', 'title_ar' => 'روابط أوضح', 'description_ar' => 'مسافة تحت خط الرابط علشان العربي يبان مرتب.'],
            ['id' => 14, 'key' => 'footer_trust', 'group' => 'store', 'title_ar' => 'شريط ثقة في الفوتر', 'description_ar' => 'سطر دفع عند الاستلام وتوصيل لكل المحافظات.'],
            ['id' => 15, 'key' => 'shop_heading', 'group' => 'store', 'title_ar' => 'عنوان المتجر أوضح', 'description_ar' => 'عنوان صفحة المتجر بمسافات ووزن أوضح.'],
            ['id' => 16, 'key' => 'cart_badge_pop', 'group' => 'store', 'title_ar' => 'شارة السلة أوضح', 'description_ar' => 'رقم السلة أوضح وأثبت على الأيقونة.'],
            ['id' => 17, 'key' => 'hero_price_align', 'group' => 'store', 'title_ar' => 'سعر الهيرو ثابت', 'description_ar' => 'سعر العرض في الرئيسية بأرقام ثابتة العرض.'],
            ['id' => 18, 'key' => 'focus_skip', 'group' => 'store', 'title_ar' => 'تخطي للمحتوى ظاهر', 'description_ar' => 'رابط التخطي يبان بوضوح مع الكيبورد.'],
            ['id' => 19, 'key' => 'dash_greeting', 'group' => 'admin', 'title_ar' => 'تحية حسب الوقت', 'description_ar' => 'لوحة التحكم تقول صباح الخير أو مساء الخير.'],
            ['id' => 20, 'key' => 'dash_date', 'group' => 'admin', 'title_ar' => 'تاريخ اليوم في اللوحة', 'description_ar' => 'تاريخ النهارده ظاهر تحت عنوان الشغل.'],
            ['id' => 21, 'key' => 'quote_shortcut', 'group' => 'admin', 'title_ar' => 'اختصار عرض السعر', 'description_ar' => 'كارت عرض سعر ضمن شغل النهارده.'],
            ['id' => 22, 'key' => 'admin_tabular', 'group' => 'admin', 'title_ar' => 'أرقام اللوحة ثابتة', 'description_ar' => 'الجداول والإحصائيات بأرقام tabular.'],
            ['id' => 23, 'key' => 'admin_row_hover', 'group' => 'admin', 'title_ar' => 'تمييز صف الجدول', 'description_ar' => 'الصف بيتظلل بهدوء لما تعدي عليه.'],
            ['id' => 24, 'key' => 'admin_section_radius', 'group' => 'admin', 'title_ar' => 'كروت اللوحة أنعم', 'description_ar' => 'زوايا أوضح وظل خفيف لكروت Filament.'],
            ['id' => 25, 'key' => 'admin_focus', 'group' => 'admin', 'title_ar' => 'تركيز كيبورد في اللوحة', 'description_ar' => 'حلقة تركيز ظاهرة على الأزرار والحقول.'],
            ['id' => 26, 'key' => 'quote_page_skin', 'group' => 'admin', 'title_ar' => 'شكل صفحة عرض السعر', 'description_ar' => 'صفحة العرض ليها خلفية وكروت بهوية سند.'],
            ['id' => 27, 'key' => 'quote_study_cards', 'group' => 'admin', 'title_ar' => 'كروت دراسة العرض', 'description_ar' => 'درجة الجاهزية والملاحظات في كروت واضحة.'],
            ['id' => 28, 'key' => 'margin_meter', 'group' => 'admin', 'title_ar' => 'مقياس الهامش', 'description_ar' => 'شريط يوضح صحة هامش الربح قبل الإرسال.'],
            ['id' => 29, 'key' => 'quote_print_clean', 'group' => 'admin', 'title_ar' => 'طباعة العرض فقط', 'description_ar' => 'الطباعة تطلع كارت العميل من غير فورم اللوحة.'],
            ['id' => 30, 'key' => 'today_grid', 'group' => 'admin', 'title_ar' => 'شبكة شغل النهارده', 'description_ar' => 'كروت المهام تستوعب اختصار عرض السعر.'],
            ['id' => 31, 'key' => 'admin_empty', 'group' => 'admin', 'title_ar' => 'حالة العرض الفاضي', 'description_ar' => 'رسالة أوضح لما لسه مضفتش أصناف.'],
            ['id' => 32, 'key' => 'sidebar_brand', 'group' => 'admin', 'title_ar' => 'هوية السايدبار', 'description_ar' => 'لمسة ذهبية خفيفة على عناصر التنقل النشطة.'],
            ['id' => 33, 'key' => 'invoice_words', 'group' => 'invoice', 'title_ar' => 'المبلغ بالحروف', 'description_ar' => 'إجمالي الفاتورة مكتوب بالعربي تحت الرقم.'],
            ['id' => 34, 'key' => 'invoice_count', 'group' => 'invoice', 'title_ar' => 'عدد الأصناف', 'description_ar' => 'الفاتورة توضح عدد البنود والكميات.'],
            ['id' => 35, 'key' => 'invoice_printed_at', 'group' => 'invoice', 'title_ar' => 'وقت الطباعة', 'description_ar' => 'تاريخ ووقت إصدار النسخة المطبوعة.'],
            ['id' => 36, 'key' => 'invoice_watermark', 'group' => 'invoice', 'title_ar' => 'علامة مائية خفيفة', 'description_ar' => 'اسم المتجر باهت في خلفية ورقة A4.'],
            ['id' => 37, 'key' => 'invoice_sign', 'group' => 'invoice', 'title_ar' => 'خانات توقيع', 'description_ar' => 'مكان لاستلام العميل وتسليم المندوب.'],
            ['id' => 38, 'key' => 'invoice_savings', 'group' => 'invoice', 'title_ar' => 'إبراز التوفير', 'description_ar' => 'لو فيه خصم، التوفير يظهر بسطر واضح.'],
            ['id' => 39, 'key' => 'invoice_pages', 'group' => 'invoice', 'title_ar' => 'ترقيم الفواتير المجمعة', 'description_ar' => 'كل فاتورة في الطباعة المجمعة ليها رقم صفحة.'],
            ['id' => 40, 'key' => 'invoice_gaps', 'group' => 'invoice', 'title_ar' => 'تنبيه بيانات ناقصة', 'description_ar' => 'لو العنوان أو الموبايل ناقص يظهر تنبيه داخلي.'],
            ['id' => 41, 'key' => 'invoice_copy', 'group' => 'invoice', 'title_ar' => 'نسخة العميل', 'description_ar' => 'وسم يوضح إن الورقة نسخة العميل.'],
            ['id' => 42, 'key' => 'invoice_terms', 'group' => 'invoice', 'title_ar' => 'شروط مختصرة', 'description_ar' => 'سطر استلام ودفع عند الاستلام أسفل الفاتورة.'],
            ['id' => 43, 'key' => 'invoice_code', 'group' => 'invoice', 'title_ar' => 'كود الطلب أوضح', 'description_ar' => 'رقم الطلب بخط ثابت وعرض أوضح في الهيدر.'],
            ['id' => 44, 'key' => 'invoice_thermal', 'group' => 'invoice', 'title_ar' => 'فاتورة 80مم أرتب', 'description_ar' => 'المبلغ بالحروف والشروط يتظبطوا على الرول الحراري.'],
            ['id' => 45, 'key' => 'quote_number', 'group' => 'quote', 'title_ar' => 'رقم عرض السعر', 'description_ar' => 'كل عرض له رقم وتاريخ صلاحية.'],
            ['id' => 46, 'key' => 'quote_doses', 'group' => 'quote', 'title_ar' => 'جدول الجرعات داخل العرض', 'description_ar' => 'جدول الجرعة والميعاد والتغطية جزء من كارت العميل.'],
            ['id' => 47, 'key' => 'quote_diabetes', 'group' => 'quote', 'title_ar' => 'خيار مريض السكر', 'description_ar' => 'اختيار اختياري يظهر تنبيه طبي عام على العرض.'],
            ['id' => 48, 'key' => 'quote_study', 'group' => 'quote', 'title_ar' => 'دراسة العرض للتاجر', 'description_ar' => 'تحليل الهامش والنواقص قبل ما العرض يتبعت.'],
            ['id' => 49, 'key' => 'quote_whatsapp', 'group' => 'quote', 'title_ar' => 'نص واتساب مكتمل', 'description_ar' => 'النص يشمل الجرعات وتنبيه السكر من غير تكلفة.'],
            ['id' => 50, 'key' => 'quote_card', 'group' => 'quote', 'title_ar' => 'كارت عرض احترافي', 'description_ar' => 'كارت العميل بهوية الفاتورة: أصناف، جرعات، إجمالي، صلاحية.'],
        ];
    }

    public static function count(): int
    {
        return count(self::all());
    }
}
