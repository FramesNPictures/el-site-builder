<a href="{{ $entry->relativeUrl() }}" class="flex items-baseline justify-between gap-4 py-2 hover:underline">
    <span class="font-medium text-zinc-900 dark:text-white">{{ $entry->title }}</span>
    @if ($entry->date)<time class="shrink-0 text-xs text-zinc-500" datetime="{{ $entry->date->toDateString() }}">{{ $entry->date->isoFormat('ll') }}</time>@endif
</a>
