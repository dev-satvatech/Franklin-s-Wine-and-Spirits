{{-- The closed row of a size. $size: one of ProductDetails' sizes. --}}
<span class="size__name">{{ $size['label'] }}<small class="tag-row">@forelse ($size['tags'] as $tag)<x-backend.tag-pill :tag="$tag" />@empty No tags @endforelse</small></span>
<span class="cell-num">{{ $size['price'] }}</span>
<span class="pay pay--{{ $size['stock']['css'] }}">{{ $size['stock']['text'] }}</span>
<span class="status status--{{ $size['item']->product_item_status->css() }}">{{ $size['item']->product_item_status->label() }}</span>
