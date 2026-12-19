@php
    $smartUrls = [
        'waPhone' => preg_replace('/\D+/', '', (string) setting('whatsapp')),
        'qa' => route('smart.qa', $product),
        'cost' => route('smart.cost', $product),
        'dose' => route('smart.dose', $product),
        'brew' => route('smart.brew', $product),
        'pack' => route('smart.pack', $product),
        'caution' => route('smart.caution'),
        'reviews' => route('smart.reviews', $product),
        'auth' => route('smart.auth', $product),
        'wa' => route('smart.wa'),
        'routine' => route('smart.routine'),
        'reorder' => route('smart.reorder', $product),
        'savings' => route('smart.savings', $product),
        'preferences' => route('smart.preferences'),
        'recent' => route('recent.track'),
    ];
@endphp

<section id="smart-tools" class="mt-12 scroll-mt-24" aria-labelledby="smart-tools-title" x-data="smartProductTools(@js([
    'id' => $product->id,
    'name' => $product->name,
    'slug' => $product->slug,
    'urls' => $smartUrls,
    'topicalOnly' => \App\Support\ReethaCopy::isProduct($product),
]))" x-init="init()">
    <p class="eyebrow">ذكاء سند</p>
    <h2 id="smart-tools-title" class="mb-2 mt-1 font-display text-2xl font-bold md:text-3xl">أدوات ذكية للمنتج ده</h2>
    <p class="mb-5 text-sm text-muted">مساعدة في الاختيار والاستخدام — مش بديل استشارة طبية.</p>

    <div class="no-scrollbar -mx-1 mb-5 flex gap-2 overflow-x-auto px-1 pb-1">
        <template x-for="t in tabs" :key="t.key">
            <button type="button" @click="tab = t.key" class="smart-chip shrink-0" :class="tab === t.key ? 'smart-chip-active' : ''" x-text="t.label"></button>
        </template>
    </div>

    <div class="smart-panel bg-white p-5 md:p-6">
        <div x-show="tab === 'qa'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">سؤال سريع عن {{ $product->name }}</h3>
            <form @submit.prevent="ask()" class="mt-4 flex flex-col gap-3 sm:flex-row">
                <input type="text" x-model="qaQ" maxlength="500" placeholder="{{ \App\Support\ReethaCopy::isProduct($product) ? 'مثال: إزاي أعمل شامبو من الحبات؟' : 'مثال: أقدر أشربه بالليل؟' }}" class="field-light h-12 flex-1">
                <button type="submit" class="btn-leaf h-12 px-6" :disabled="qaLoading">اسأل</button>
            </form>
            <p class="mt-4 text-[15px] leading-7 text-ink/90" x-show="qaA" x-text="qaA"></p>
        </div>

        <div x-show="tab === 'cost'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">تكلفة تقريبية لليوم</h3>
            <p class="mt-3 text-muted" x-show="costLoading">بحسب…</p>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2" x-show="cost && !costLoading">
                <div class="rounded-[14px] bg-cream p-4 ring-1 ring-cream-400">
                    <dt class="text-xs text-muted">بالجرعة الافتراضية</dt>
                    <dd class="font-display text-xl font-bold text-leaf" x-text="cost?.per_day_egp != null ? egp(cost.per_day_egp) : '—'"></dd>
                </div>
                <div class="rounded-[14px] bg-cream p-4 ring-1 ring-cream-400" x-show="cost?.days_per_pack">
                    <dt class="text-xs text-muted">العبوة تكفي تقريبًا</dt>
                    <dd class="font-display text-xl font-bold text-ink"><span x-text="cost?.days_per_pack"></span> يوم</dd>
                </div>
            </dl>
            <p class="mt-3 text-sm text-muted" x-text="cost?.note"></p>
        </div>

        <div x-show="tab === 'dose'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">مستشار الجرعة</h3>
            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm" for="dose-weight">وزنك (كجم)</label>
                    <input id="dose-weight" type="number" min="30" max="200" x-model.number="doseWeight" class="field-light h-12">
                </div>
                <div>
                    <label class="mb-1 block text-sm" for="dose-goal">هدفك</label>
                    <select id="dose-goal" x-model="doseGoal" class="field-light h-12">
                        <option value="">عام</option>
                        <option value="energy">طاقة</option>
                        <option value="calm">هدوء</option>
                        <option value="focus">تركيز</option>
                        <option value="libido">حيوية</option>
                    </select>
                </div>
            </div>
            <button type="button" class="btn-gold mt-4 h-11 px-5" @click="fetchDose()" :disabled="doseLoading">اقترح جرعة</button>
            <p class="mt-4 text-[15px] leading-7 text-ink/90" x-show="doseAdvice" x-text="doseAdvice"></p>
            <p class="mt-2 text-xs text-muted" x-show="doseNote" x-text="doseNote"></p>
        </div>

        <div x-show="tab === 'brew'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">مؤقت التحضير</h3>
            <p class="mt-1 text-sm text-muted">بيتزامن مع أنيميشن التحضير فوق — جرّب وضع «تحضير قوي» للاستخلاص الأطول.</p>
            <p class="mt-2"><a href="#brew-guide-{{ $product->slug }}" class="text-sm font-bold text-leaf hover:underline">ارجع للأنيميشن التوضيحي ←</a></p>
            <button type="button" class="btn-ghost mt-3 h-10 border-cream-400 text-ink hover:bg-cream-200" @click="loadBrew()" x-show="!brewSteps.length">حمّل خطوات التحضير</button>
            <div class="mt-3 flex flex-wrap gap-2" x-show="brewSteps.length" style="--brew-accent: #B8863A">
                <button type="button" class="brew-mode" :class="!brewStrong && 'brew-mode--on'" @click="setBrewStrong(false)">عادي</button>
                <button type="button" class="brew-mode" :class="brewStrong && 'brew-mode--on'" @click="setBrewStrong(true)">تحضير قوي</button>
            </div>
            <ol class="mt-4 space-y-3" x-show="brewActiveSteps.length">
                <template x-for="(s, i) in brewActiveSteps" :key="i">
                    <li class="flex items-center justify-between gap-3 rounded-[14px] bg-cream px-4 py-3 ring-1 ring-cream-400" :class="i === brewStepIndex && 'ring-gold bg-gold/10'">
                        <span class="text-[15px] text-ink" x-text="s.step"></span>
                        <span class="text-sm font-bold text-gold" x-text="s.minutes ? s.minutes + ' د' : '—'"></span>
                    </li>
                </template>
            </ol>
            <div class="mt-5 rounded-[18px] border border-gold/35 bg-gold/10 p-5 text-center" x-show="brewActiveTotal > 0">
                <p class="font-display text-4xl font-bold text-leaf" x-text="brewFmt"></p>
                <div class="mt-4 flex flex-wrap justify-center gap-2">
                    <button type="button" class="btn-leaf h-10 px-4" @click="brewStart()" x-show="!brewRunning">ابدأ العدّ</button>
                    <button type="button" class="btn-ghost h-10 border-cream-400 text-ink" @click="brewPause()" x-show="brewRunning">وقف مؤقت</button>
                    <button type="button" class="btn-ghost h-10 border-cream-400 text-ink" @click="brewReset()">إعادة</button>
                </div>
            </div>
        </div>

        <div x-show="tab === 'pack'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">أنسب عبوة لمدّة استخدام</h3>
            <label class="mt-4 block text-sm" for="pack-days">كم يوم هتستخدم؟</label>
            <input id="pack-days" type="range" min="7" max="90" x-model.number="packDays" class="mt-2 w-full accent-[#B8863A]">
            <p class="text-sm text-muted">حوالي <b x-text="packDays"></b> يوم</p>
            <button type="button" class="btn-gold mt-4 h-11 px-5" @click="fetchPack()" :disabled="packLoading">اقترح عبوة</button>
            <div class="mt-4 rounded-[14px] bg-cream p-4 ring-1 ring-cream-400" x-show="packPick">
                <p class="font-bold text-ink" x-text="packPick?.label || '—'"></p>
                <p class="mt-1 text-leaf" x-text="packPick?.price != null ? egp(packPick.price) : ''"></p>
                <p class="mt-2 text-sm text-muted" x-show="packPick?.covers_days">تكفي تقريبًا <span x-text="packPick?.covers_days"></span> يوم</p>
            </div>
        </div>

        <div x-show="tab === 'caution'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">فحص احتياطات سريع</h3>
            <div class="mt-4">
                <label class="mb-1 block text-sm" for="caution-med">أدوية مزمنة</label>
                <select id="caution-med" x-model="cautionMed" class="field-light h-12 max-w-md">
                    <option value="">مفيش / مش متأكد</option>
                    <option value="pressure">ضغط أو قلب</option>
                    <option value="diabetes">سكر</option>
                    <option value="blood_thinners">مميعات</option>
                    <option value="ed_pills">منشطات / أدوية خاصة</option>
                </select>
            </div>
            <button type="button" class="btn-leaf mt-4 h-11 px-5" @click="fetchCaution()" :disabled="cautionLoading">اعرض التنبيهات</button>
            <ul class="mt-4 space-y-2" x-show="cautionFlags.length">
                <template x-for="(f, i) in cautionFlags" :key="i">
                    <li class="rounded-[14px] border border-clay/30 bg-clay/5 px-4 py-3 text-sm leading-7 text-ink" x-text="f"></li>
                </template>
            </ul>
        </div>

        <div x-show="tab === 'reviews'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">ملخّص آراء العملاء</h3>
            <button type="button" class="btn-ghost mt-3 h-10 border-cream-400 text-ink" @click="fetchReviews()" :disabled="reviewLoading">حدّث الملخص</button>
            <p class="mt-4 text-[15px] leading-8 text-ink/90" x-text="reviewSummary || 'اضغط حدّث علشان نشوف ملخص التقييمات.'"></p>
        </div>

        <div x-show="tab === 'auth'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">شريط الثقة والمصدر</h3>
            <ul class="mt-4 flex flex-wrap gap-2">
                <template x-for="(line, i) in authLines" :key="i">
                    <li class="smart-chip smart-chip-active pointer-events-none" x-text="line"></li>
                </template>
            </ul>
            <p class="mt-4 text-sm text-muted" x-show="!authLines.length">بنحمّل بيانات المنتج…</p>
        </div>

        <div x-show="tab === 'wa'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">جهّز رسالة واتساب</h3>
            <div class="mt-4 flex flex-wrap gap-2">
                <button type="button" class="smart-chip" @click="waIntent = 'dose'; composeWa()">سؤال جرعة</button>
                <button type="button" class="smart-chip" @click="waIntent = 'order'; composeWa()">طلب المنتج</button>
                <button type="button" class="smart-chip" @click="waIntent = 'help'; composeWa()">مساعدة اختيار</button>
            </div>
            <textarea x-model="waText" rows="4" class="field-light mt-4 h-auto w-full py-3 text-[15px]" readonly></textarea>
            <a :href="waHref" target="_blank" rel="noopener" class="btn-wa mt-3 inline-flex h-11 px-5" x-show="waText">ابعت على واتساب</a>
        </div>

        <div x-show="tab === 'routine'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">مخطط روتين يومي</h3>
            <p class="mt-2 text-sm text-muted">بناءً على المنتج الحالي.</p>
            <button type="button" class="btn-gold mt-4 h-11 px-5" @click="fetchRoutine()" :disabled="routineLoading">اقترح روتين</button>
            <dl class="mt-4 grid gap-3 sm:grid-cols-2" x-show="routine">
                <div class="rounded-[14px] bg-cream p-4 ring-1 ring-cream-400" x-show="routine?.morning">
                    <dt class="text-xs font-bold text-gold">صباحًا</dt>
                    <dd class="mt-1 text-sm text-ink"><a :href="'/p/' + routine.morning.slug" class="font-bold text-leaf hover:underline" x-text="routine.morning.slug"></a> — <span x-text="routine.morning.tip"></span></dd>
                </div>
                <div class="rounded-[14px] bg-cream p-4 ring-1 ring-cream-400" x-show="routine?.evening">
                    <dt class="text-xs font-bold text-gold">مساءً</dt>
                    <dd class="mt-1 text-sm text-ink"><a :href="'/p/' + routine.evening.slug" class="font-bold text-leaf hover:underline" x-text="routine.evening.slug"></a> — <span x-text="routine.evening.tip"></span></dd>
                </div>
            </dl>
        </div>

        <div x-show="tab === 'reorder'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">متى تعيد الطلب؟</h3>
            <button type="button" class="btn-ghost mt-3 h-10 border-cream-400 text-ink" @click="fetchReorder()">احسب تذكير</button>
            <p class="mt-4 text-[15px] text-ink" x-show="reorder?.suggested_reorder_on">
                فكّر تعيد قبل: <b class="text-leaf" x-text="reorder?.suggested_reorder_on"></b>
            </p>
            <p class="mt-2 text-sm text-muted" x-text="reorder?.note"></p>
        </div>

        <div x-show="tab === 'savings'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">نصيحة توفير</h3>
            <button type="button" class="btn-ghost mt-3 h-10 border-cream-400 text-ink" @click="fetchSavings()">اعرض النصيحة</button>
            <p class="mt-4 text-[15px] leading-7 text-ink/90" x-text="savingsHint || '—'"></p>
        </div>

        <div x-show="tab === 'prefs'" x-cloak>
            <h3 class="font-display text-lg font-bold text-ink">نحفظ تفضيلك</h3>
            <div class="mt-4 grid gap-3 sm:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm">هدفك</label>
                    <select x-model="prefGoal" class="field-light h-12">
                        <option value="">—</option>
                        <option value="energy">طاقة</option>
                        <option value="calm">هدوء</option>
                        <option value="focus">تركيز</option>
                        <option value="libido">حيوية</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm">شكل الاستخدام</label>
                    <select x-model="prefForm" class="field-light h-12">
                        <option value="">—</option>
                        <option value="tea">شاي</option>
                        <option value="powder">بودر</option>
                        <option value="roots">جذور</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm">التوقيت</label>
                    <select x-model="prefTiming" class="field-light h-12">
                        <option value="">—</option>
                        <option value="morning">صباح</option>
                        <option value="evening">مساء</option>
                        <option value="bedtime">قبل النوم</option>
                    </select>
                </div>
            </div>
            <button type="button" class="btn-leaf mt-4 h-11 px-5" @click="savePrefs()">احفظ</button>
            <p class="mt-2 text-sm text-leaf" x-show="prefSaved">اتحفظ — هنظبطلك ترشيحات أحسن.</p>
        </div>
    </div>
</section>