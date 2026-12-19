<?php

namespace App\Console\Commands;

use App\Support\Currency;
use Illuminate\Console\Command;

class RefreshExchangeRates extends Command
{
    protected $signature = 'currency:refresh';

    protected $description = 'Refresh USD→EGP and USD→LYD world rates used for Libyan storefront prices';

    public function handle(): int
    {
        if (! Currency::refresh()) {
            $this->error('تعذر تحديث سعر الصرف العالمي.');

            return self::FAILURE;
        }

        $this->info(Currency::previewLine());

        return self::SUCCESS;
    }
}
