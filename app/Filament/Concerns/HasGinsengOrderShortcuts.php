<?php

namespace App\Filament\Concerns;

use App\Support\GinsengQuickPicks;
use Filament\Notifications\Notification;
use Illuminate\Support\Str;

trait HasGinsengOrderShortcuts
{
    public function addGinsengQuick(string $token): void
    {
        $item = GinsengQuickPicks::orderItem($token);
        if (! $item) {
            Notification::make()->title('الاختصار مش متاح للمنتج ده دلوقتي')->warning()->send();

            return;
        }

        $items = $this->data['items'] ?? [];
        $placed = false;

        foreach ($items as $key => $row) {
            if ($this->orderItemIsBlank(is_array($row) ? $row : [])) {
                $items[$key] = array_merge($row, $item);
                $placed = true;
                break;
            }
        }

        if (! $placed) {
            $items[(string) Str::uuid()] = $item;
        }

        $this->data['items'] = $items;
        $this->form->fill($this->data);

        Notification::make()
            ->title('اتضاف '.$item['product_name'].' — '.$item['variant_name'])
            ->success()
            ->send();
    }

    /** @param  array<string, mixed>  $row */
    protected function orderItemIsBlank(array $row): bool
    {
        return blank($row['product_id'] ?? null)
            && blank($row['variant_id'] ?? null)
            && blank($row['offer_pick'] ?? null)
            && blank($row['product_name'] ?? null);
    }
}
