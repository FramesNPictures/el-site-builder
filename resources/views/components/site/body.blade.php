@props(['page', 'class' => 'prose prose-zinc max-w-none dark:prose-invert prose-headings:scroll-mt-24 prose-a:text-brand-600 dark:prose-a:text-brand-400 prose-img:rounded-xl prose-code:before:content-none prose-code:after:content-none'])
{{-- A page's compiled markdown, with its embedded Livewire components mounted. --}}
<div {{ $attributes->merge(['class' => $class]) }}>
    {!! \Fnp\ElSiteBuilder\View\EmbedRenderer::render($page->body_html, $page->embeds, $page->path, 'page') !!}
</div>
