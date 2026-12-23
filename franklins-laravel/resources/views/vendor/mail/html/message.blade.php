{{-- Laravel's notification emails in the same layout as every other email. --}}
@props(['title'])
<x-emails.layout :title="$title">
{{ Illuminate\Mail\Markdown::parse($slot) }}
@isset($subcopy)
<div class="subcopy">
{{ Illuminate\Mail\Markdown::parse($subcopy) }}
</div>
@endisset
</x-emails.layout>
