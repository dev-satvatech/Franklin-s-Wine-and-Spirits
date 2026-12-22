@props(['status'])
<span class="status status--{{ \App\Services\Admin\OrderStatusView::css($status) }}">{{ \App\Services\Admin\OrderStatusView::label($status) }}</span>
