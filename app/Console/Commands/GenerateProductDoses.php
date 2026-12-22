<?php

namespace App\Console\Commands;

use App\Services\GeminiProductDoseWriter;
use Illuminate\Console\Command;

class GenerateProductDoses extends Command
{
    protected $signature = 'sanad:generate-product-doses
        {--fallback : من غير Gemini}
        {--missing : المنتجات اللي جرعتها فاضية بس}
        {--from-json : طبّق database/data/product-doses.json}';

    protected $description = 'يملأ جدول الجرعات لكل منتج ويحفظه عشان يظهر في عرض السعر';

    public function handle(GeminiProductDoseWriter $writer): int
    {
        if ($this->option('from-json')) {
            $result = $writer->applySnapshot(onlyMissing: (bool) $this->option('missing'));
            $this->info("اتطبّق الجدول على {$result['updated']} منتج.");

            return self::SUCCESS;
        }

        $useGemini = ! $this->option('fallback');
        if ($useGemini && ! $writer->enabled()) {
            $this->warn('GEMINI_API_KEY مش موجود — هستخدم الجدول الاحتياطي.');
            $useGemini = false;
        }

        $result = $writer->fillAll(
            useGemini: $useGemini,
            onlyMissing: (bool) $this->option('missing'),
            persistJson: true,
        );

        $gemini = collect($result['source'])->filter(fn ($s) => $s === 'gemini')->count();
        $fallback = collect($result['source'])->filter(fn ($s) => $s === 'fallback')->count();
        $this->info("تم حفظ الجرعات: {$result['updated']} منتج · gemini={$gemini} · fallback={$fallback}");

        return self::SUCCESS;
    }
}
