{{-- A folder's index page that lists what is under it. Front matter: `list: {sort, template, paginate, deep, columns, filter}`. --}}
@php($list = (array) $page->meta('list', []))
<x-site.shell :page="$page">
    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:py-16">
        <x-site.page-header :page="$page" class="max-w-3xl" />
        @if (trim($page->body_html) !== '')
            <x-site.body :page="$page" class="prose prose-zinc mb-12 max-w-3xl dark:prose-invert" />
        @endif
        <livewire:site.collection
            :path="$page->path"
            :deep="(bool) ($list['deep'] ?? false)"
            :sort="$list['sort'] ?? '-date,order,title'"
            :template="$list['template'] ?? $page->template ?? 'card'"
            :paginate="$list['paginate'] ?? 12"
            :columns="$list['columns'] ?? 3"
            :filter="(bool) ($list['filter'] ?? false)"
            :key="'listing-'.$page->path" />
    </div>
</x-site.shell>
