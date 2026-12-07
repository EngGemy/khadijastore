<?php

namespace App\Services\Smart;

use App\Models\FeatureEvent;
use App\Models\Product;
use App\Models\SmartConversation;
use App\Models\SmartFeatureStat;
use App\Support\GeminiClient;
use App\Support\SmartFeatureCatalog;
use Illuminate\Support\Arr;

class ConciergeService
{
    public const FEATURE = 'concierge_chat';

    public function __construct(protected GeminiClient $gemini) {}

    /**
     * @param  list<array{role:string,content:string}>  $history
     * @return array{reply:string,product_slugs:list<string>,source:string,session_id:string}
     */
    public function chat(string $message, ?string $sessionId = null, array $history = []): array
    {
        SmartFeatureStat::bump(self::FEATURE, 'impressions');
        FeatureEvent::track('smart_concierge', ['len' => mb_strlen($message)]);

        $sessionId = $sessionId ?: bin2hex(random_bytes(16));
        $catalog = Product::active()->with('activeVariants')->limit(40)->get();

        $prompt = $this->buildPrompt($message, $history, $catalog);
        $ai = $this->gemini->generateJson($prompt);
        if ($ai) {
            $slugs = collect(Arr::get($ai, 'product_slugs', []))
                ->map(fn ($s) => (string) $s)
                ->filter(fn ($s) => $catalog->pluck('slug')->contains($s))
                ->take(3)->values()->all();
            $reply = (string) (Arr::get($ai, 'reply') ?: 'تمام، قولّي أكتر عن هدفك.');
            SmartFeatureStat::bump(self::FEATURE, 'completions');
            $this->persist($sessionId, $message, $reply);

            return ['reply' => $reply, 'product_slugs' => $slugs, 'source' => 'gemini', 'session_id' => $sessionId];
        }

        $reply = $this->fallbackReply($message, $catalog);
        SmartFeatureStat::bump(self::FEATURE, 'completions');
        $this->persist($sessionId, $message, $reply['reply']);

        return array_merge($reply, ['session_id' => $sessionId]);
    }

    protected function persist(string $sessionId, string $user, string $assistant): void
    {
        $conv = SmartConversation::query()->firstOrCreate(
            ['session_id' => $sessionId, 'feature_key' => self::FEATURE],
            ['messages' => [], 'meta' => ['feature' => SmartFeatureCatalog::byKey(self::FEATURE)]]
        );
        $conv->appendMessage('user', $user)->appendMessage('assistant', $assistant);
    }

    /**
     * @param  list<array{role:string,content:string}>  $history
     * @param  \Illuminate\Support\Collection<int, Product>  $catalog
     */
    protected function buildPrompt(string $message, array $history, $catalog): string
    {
        $lines = $catalog->map(fn (Product $p) => "- {$p->slug} | {$p->name} | ".($p->subtitle ?: ''))->implode("\n");
        $hist = collect($history)->take(6)->map(fn ($m) => strtoupper($m['role']).': '.$m['content'])->implode("\n");

        return <<<PROMPT
أنت كونسيرج متجر أعشاب مصري (سند). تتكلم عامية مصرية مهذبة ومختصرة.
الرسائل السابقة:
{$hist}
العميل: {$message}

المنتجات المتاحة:
{$lines}

أرجع JSON فقط:
{"reply":"رد مفيد 2-4 جمل","product_slugs":["slug أو فارغ"],"next_step":"اختياري"}
PROMPT;
    }

    /**
     * @param  \Illuminate\Support\Collection<int, Product>  $catalog
     * @return array{reply:string,product_slugs:list<string>,source:string}
     */
    protected function fallbackReply(string $message, $catalog): array
    {
        $t = mb_strtolower($message);
        $goal = match (true) {
            str_contains($t, 'انتصاب') || str_contains($t, 'قدر') || str_contains($t, 'جنس') => 'libido',
            str_contains($t, 'طاق') || str_contains($t, 'نشاط') => 'energy',
            str_contains($t, 'هدو') || str_contains($t, 'نوم') || str_contains($t, 'تأمل') => 'calm',
            str_contains($t, 'تركيز') => 'focus',
            default => null,
        };

        $filtered = $catalog->filter(function (Product $p) use ($goal) {
            if (! $goal) {
                return true;
            }
            $col = 'effect_'.$goal;

            return ($p->{$col} ?? 0) >= 6;
        })->take(3);

        if ($filtered->isEmpty()) {
            $filtered = $catalog->take(3);
        }

        $reply = match ($goal) {
            'libido' => 'لو هدفك قدرة وحيوية رجالية، بنبدأ غالبًا بجينسنج أو تونكات بروتين ثابت — مش جرعة مرة واحدة. عايز شاي ولا بودر؟',
            'energy' => 'للطاقة اليومية، شاي الجذور على الريق أو بعد الظهر مناسب — ابدأ بجرعة خفيفة أسبوع.',
            'calm' => 'لو عايز هدوء، ركّز على مشروبات خفيفة مساءً وابعد عن المنشطات القوي ليلًا.',
            'focus' => 'للتركيز، جرب روتين صباحي خفيف مع راحة يومين في الأسبوع.',
            default => 'أهلاً بيك في سند — قولّي هدفك (طاقة، هدوء، قدرة، مناعة) وأقترحلك أنسب منتج.',
        };

        return [
            'reply' => $reply,
            'product_slugs' => $filtered->pluck('slug')->all(),
            'source' => 'heuristic',
        ];
    }
}