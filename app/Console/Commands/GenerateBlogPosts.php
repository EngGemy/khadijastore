<?php

namespace App\Console\Commands;

use App\Services\GeminiBlogWriter;
use Illuminate\Console\Command;
use Throwable;

class GenerateBlogPosts extends Command
{
    protected $signature = 'blog:generate {--count=2 : عدد المقالات}';

    protected $description = 'يولّد مقالات بلوج يومية عن المنتجات عبر Gemini (SEO + GEO)';

    public function handle(GeminiBlogWriter $writer): int
    {
        $count = max(1, min(5, (int) $this->option('count')));

        if (! $writer->enabled()) {
            $this->error('GEMINI_API_KEY مش موجود في .env');

            return self::FAILURE;
        }

        $this->info("جاري كتابة {$count} مقال عبر Gemini…");

        try {
            $posts = $writer->generateDaily($count);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        foreach ($posts as $post) {
            $this->line("✓ {$post->title}");
            $this->line('  '.route('blog.show', $post));
        }

        $this->info('تم نشر '.count($posts).' مقال.');

        return self::SUCCESS;
    }
}
