<?php

namespace App\Filament\Imports;

use App\Models\Category;
use App\Models\Product;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Str;

class ProductImporter extends Importer
{
    protected static ?string $model = Product::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->label('اسم المنتج')
                ->requiredMapping()
                ->rules(['required', 'max:120']),
            ImportColumn::make('slug')
                ->label('الرابط')
                ->rules(['nullable', 'max:120']),
            ImportColumn::make('category')
                ->label('القسم')
                ->relationship(
                    name: 'category',
                    resolveUsing: function (?string $state) {
                        if (blank($state)) {
                            return null;
                        }

                        return Category::query()->firstOrCreate(
                            ['name' => trim($state)],
                            ['slug' => Str::slug(trim($state)) ?: Str::random(8)],
                        );
                    },
                ),
            ImportColumn::make('subtitle')->label('سطر تحت الاسم'),
            ImportColumn::make('badge')->label('شارة'),
            ImportColumn::make('description')->label('الوصف'),
            ImportColumn::make('is_active')
                ->label('ظاهر')
                ->boolean()
                ->rules(['nullable', 'boolean']),
            ImportColumn::make('is_featured')
                ->label('منتج الأسبوع')
                ->boolean()
                ->rules(['nullable', 'boolean']),
            ImportColumn::make('sort')
                ->label('الترتيب')
                ->numeric()
                ->rules(['nullable', 'integer']),
            ImportColumn::make('cost_per_gram')
                ->label('تكلفة الجرام')
                ->numeric(),
            ImportColumn::make('price_per_gram')
                ->label('سعر الجرام')
                ->numeric(),
            ImportColumn::make('discount_price_per_gram')
                ->label('سعر الجرام بعد الخصم')
                ->numeric(),
            ImportColumn::make('meta_title')->label('عنوان SEO'),
            ImportColumn::make('meta_description')->label('وصف SEO'),
        ];
    }

    public function getJobConnection(): ?string
    {
        return 'sync';
    }

    public function resolveRecord(): ?Product
    {
        $slug = $this->data['slug'] ?? null;

        if (blank($slug) && filled($this->data['name'] ?? null)) {
            $slug = Str::slug((string) $this->data['name']) ?: null;
        }

        if (filled($slug)) {
            $existing = Product::query()->where('slug', $slug)->first();

            if ($existing) {
                return $existing;
            }
        }

        return new Product;
    }

    protected function beforeFill(): void
    {
        if (blank($this->data['slug'] ?? null) && filled($this->data['name'] ?? null)) {
            $this->data['slug'] = Str::slug((string) $this->data['name']) ?: Str::random(8);
        }

        if (! array_key_exists('is_active', $this->data) || $this->data['is_active'] === null) {
            $this->data['is_active'] = true;
        }

        if (! array_key_exists('is_featured', $this->data) || $this->data['is_featured'] === null) {
            $this->data['is_featured'] = false;
        }

        if (! array_key_exists('sort', $this->data) || $this->data['sort'] === null) {
            $this->data['sort'] = 0;
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'تم استيراد '.number_format($import->successful_rows).' منتج.';

        if ($failed = $import->getFailedRowsCount()) {
            $body .= ' فشل '.number_format($failed).' صف.';
        }

        return $body;
    }
}
