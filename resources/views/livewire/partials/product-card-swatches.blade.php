@php
    $swatchData = $product->getUniqueSwatches($limit ?? 8);
@endphp
@if(!empty($swatchData['items']))
    <div class="ssp-card-swatches {{ $alignClass ?? '' }}" aria-label="{{ siteLabel('catalog.available_colors', 'Available colors') }}">
        @foreach($swatchData['items'] as $sw)
            <span class="ssp-card-swatch" title="{{ $sw['label'] }}">
                <img src="{{ $sw['url'] }}"
                     alt="{{ $sw['label'] }}"
                     width="18"
                     height="18"
                     loading="lazy"
                     decoding="async"
                     class="ssp-card-swatch-img"
                     onerror="this.closest('.ssp-card-swatch').style.display='none'">
            </span>
        @endforeach
        @if($swatchData['overflow'] > 0)
            <span class="ssp-card-swatch-more" title="+{{ $swatchData['overflow'] }} more">+{{ $swatchData['overflow'] }}</span>
        @endif
    </div>
@endif
