@php
    $variantId = $variant_id ?? null;
    $v = $variantId ? \App\Models\Variant::with('product.images')->find($variantId) : null;
    $src = $v?->image_url ?: $v?->product?->cover;
    $alt = $v?->label ?: ($product_name ?? 'منتج');
@endphp
@if ($src)
    <img src="{{ $src }}" alt="{{ $alt }}" width="56" height="56" class="fi-sanad-item-thumb" loading="lazy">
@else
    <div class="fi-sanad-item-thumb grid place-items-center text-xs text-gray-400">—</div>
@endif
