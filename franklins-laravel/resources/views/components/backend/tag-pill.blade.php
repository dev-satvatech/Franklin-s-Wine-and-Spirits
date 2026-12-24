{{-- A product tag as a badge in its own colours. $tag: ProductTag (with its media loaded in lists) --}}
@use('App\Support\MediaUrl')
@props(['tag'])
<span {{ $attributes->class(['tag-label', 'tag-label--off' => ! $tag->product_tag_is_active]) }} style="{{ $tag->badgeStyle() }}">@if ($icon = $tag->getFirstMedia('icon'))<img src="{{ MediaUrl::of($icon, 'thumb') }}" alt="" width="14" height="14">@endif{{ $tag->product_tag_name }}@unless ($tag->product_tag_is_active)<span class="sr-only"> (inactive)</span>@endunless</span>
