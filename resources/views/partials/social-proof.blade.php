@php
    $enabled = filter_var(setting('social_proof_enabled', true), FILTER_VALIDATE_BOOLEAN);
    $interval = max(8, (int) setting('social_proof_interval', 20));
@endphp
@if ($enabled && ! request()->routeIs('checkout', 'order.done'))
    @php
        $items = \Illuminate\Support\Facades\Cache::remember('social_proof_products', 600, fn () => \App\Models\Product::active()->limit(12)->get(['id', 'name', 'slug'])
            ->map(fn ($p) => ['name' => $p->name, 'url' => route('product', $p)])->values()->all());
        $people = [
            'أحمد' => 'ذكر', 'محمد' => 'ذكر', 'محمود' => 'ذكر', 'مصطفى' => 'ذكر', 'عمرو' => 'ذكر', 'كريم' => 'ذكر', 'ياسر' => 'ذكر', 'حسام' => 'ذكر',
            'إسلام' => 'ذكر', 'طارق' => 'ذكر', 'هشام' => 'ذكر', 'عبدالله' => 'ذكر', 'سعيد' => 'ذكر', 'أيمن' => 'ذكر',
            'فاطمة' => 'أنثى', 'مريم' => 'أنثى', 'سارة' => 'أنثى', 'نهى' => 'أنثى', 'منى' => 'أنثى', 'هبة' => 'أنثى', 'دعاء' => 'أنثى', 'آية' => 'أنثى', 'رحاب' => 'أنثى', 'شيماء' => 'أنثى',
        ];
        $cities = ['القاهرة', 'الجيزة', 'الإسكندرية', 'المنصورة', 'طنطا', 'أسيوط', 'الزقازيق', 'بنها', 'المنيا', 'سوهاج', 'دمياط', 'الإسماعيلية', 'بورسعيد', 'الفيوم', 'أسوان', 'شبين الكوم'];
    @endphp
    @if (count($items))
        {{-- mobile only: rotating "someone just ordered" nudge above the tab bar --}}
        <div x-data="socialProof(@js($items), @js($people), @js($cities), {{ $interval }})" x-cloak x-show="open && !$store.quick.open"
             x-transition:enter="transition duration-500 ease-out" x-transition:enter-start="translate-y-6 opacity-0" x-transition:enter-end="translate-y-0 opacity-100"
             x-transition:leave="transition duration-300 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="translate-y-4 opacity-0"
             role="status" aria-live="polite"
             class="fixed inset-x-3 bottom-[5.75rem] z-30 md:hidden">
            <div class="flex items-center gap-3 rounded-2xl border border-gold/30 bg-night-700/95 p-2.5 pe-3 shadow-xl shadow-black/40 backdrop-blur-xl">
                <a :href="cur.url" class="flex min-w-0 flex-1 items-center gap-3">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-gold font-display text-base font-extrabold text-night" x-text="cur.name.charAt(0)"></span>
                    <span class="min-w-0 flex-1 text-[13px] leading-snug text-cream">
                        <span class="block truncate whitespace-nowrap"><b x-text="cur.name"></b> <span class="text-cream/70" x-text="'من ' + cur.city"></span> <span x-text="cur.verb"></span></span>
                        <span class="block truncate font-bold text-gold-light" x-text="cur.product"></span>
                        <span class="block text-[11px] text-cream/60" x-text="cur.ago"></span>
                    </span>
                </a>
                <button type="button" @click="dismiss()" aria-label="إخفاء" class="grid h-8 w-8 shrink-0 place-items-center rounded-full text-cream/60 active:bg-cream/10">
                    <x-icon name="close" class="h-4 w-4"/>
                </button>
            </div>
        </div>
        @once
            @push('scripts')
                <script>
                    document.addEventListener('alpine:init', () => {
                        Alpine.data('socialProof', (products, people, cities, every) => ({
                            open: false, cur: { name: '', city: '', verb: '', product: '', url: '#', ago: '' }, timers: [],
                            init() {
                                if (sessionStorage.getItem('sanad_sp_off')) return;
                                const rnd = (a) => a[Math.floor(Math.random() * a.length)];
                                const names = Object.keys(people);
                                let last = -1;
                                const show = () => {
                                    if (document.hidden) return;
                                    let i; do { i = Math.floor(Math.random() * products.length); } while (products.length > 1 && i === last);
                                    last = i;
                                    const name = rnd(names), mins = 1 + Math.floor(Math.random() * 14);
                                    this.cur = {
                                        name, city: rnd(cities), url: products[i].url, product: products[i].name,
                                        verb: people[name] === 'أنثى' ? 'اشترت دلوقتي' : 'اشترى دلوقتي',
                                        ago: mins <= 2 ? 'من دقيقة' : 'من ' + mins + ' دقيقة',
                                    };
                                    this.open = true;
                                    setTimeout(() => (this.open = false), 6000);
                                };
                                setTimeout(() => { show(); this.timer = setInterval(show, every * 1000); }, 6000);
                            },
                            dismiss() { this.open = false; clearInterval(this.timer); sessionStorage.setItem('sanad_sp_off', '1'); },
                        }));
                    });
                </script>
            @endpush
        @endonce
    @endif
@endif
