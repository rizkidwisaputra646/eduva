@props(['content' => null])

<div {{ $attributes->class(['rich-content']) }}>{!! \App\Services\HtmlSanitizer::sanitize($content) !!}</div>
