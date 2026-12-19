<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\ReethaCopy;
use Illuminate\Console\Command;

class FixReethaCopy extends Command
{
    protected $signature = 'sanad:fix-reetha-copy {--dry-run : عرض من غير حفظ}';

    protected $description = 'تصحيح محتوى الريتا: شامبو وغسول خارجي — مش مشروب';

    public function handle(): int
    {
        $dry = (bool) $this->option('dry-run');
        $products = Product::query()->get()->filter(fn (Product $p) => ReethaCopy::isProduct($p));

        if ($products->isEmpty()) {
            $this->warn('مفيش منتج ريتا في قاعدة البيانات المحلية.');

            return self::SUCCESS;
        }

        foreach ($products as $product) {
            $this->line(($dry ? 'dry · ' : '✓ ').$product->slug.' · '.$product->name);
            if (! $dry) {
                ReethaCopy::applyTo($product);
            }
        }

        $this->info('اتظبط '.$products->count().' منتج ريتا.');

        return self::SUCCESS;
    }
}
