@props(['product', 'icon' => 'h-5 w-5'])
{{-- The photo, or a plain icon when there is none (the icon also shows if the photo cannot be loaded). --}}
<span {{ $attributes->merge(['class' => 'relative shrink-0 grid place-items-center overflow-hidden rounded-xl bg-brand-50 text-brand-400 h-10 w-10']) }}>
    <x-heroicon-o-photo class="{{ $icon }}" aria-hidden="true" />
    @if($product->imageUrl())
        <img src="{{ $product->imageUrl() }}" alt="" loading="lazy" class="absolute inset-0 h-full w-full object-cover" onerror="this.remove()">
    @endif
</span>
