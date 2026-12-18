@props(['key', 'page' => null])
{{-- A block: sites/content/_{key}.md (or folder/_{key}.md for key "folder/key"). --}}
@if ($block = $site->block($key))
    {!! \Fnp\ElSiteBuilder\View\EmbedRenderer::render($block->html, $block->embeds, $page?->path, 'block-'.$key) !!}
@endif
