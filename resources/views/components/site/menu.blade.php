@props(['name', 'current' => null, 'vertical' => false])
{{-- A menu of sites/site.yaml (or of pages with `menu: name`), one level of dropdowns. --}}
@php($items = $site->menu($name))
@if ($items->isNotEmpty())
    <ul @class(['flex', 'flex-col gap-1' => $vertical, 'items-center gap-1' => ! $vertical])>
        @foreach ($items as $item)
            @php($active = $item->isActive($current))
            <li @if ($item->children->isNotEmpty() && ! $vertical) x-data="{ open: false }" x-on:mouseenter="open = true" x-on:mouseleave="open = false" x-on:keydown.escape="open = false" class="relative" @endif>
                <a href="{{ $item->url }}" @if ($item->external) target="_blank" rel="noopener" @endif
                   @if ($item->children->isNotEmpty() && ! $vertical) x-on:focus="open = true" :aria-expanded="open" @endif
                   @if ($active) aria-current="page" @endif
                   @class([
                       'block rounded-md px-3 py-2 text-sm font-medium transition',
                       'text-zinc-900 bg-zinc-100 dark:bg-zinc-800 dark:text-white' => $active,
                       'text-zinc-600 hover:text-zinc-900 hover:bg-zinc-50 dark:text-zinc-400 dark:hover:text-white dark:hover:bg-zinc-900' => ! $active,
                   ])>{{ $item->label }}</a>
                @if ($item->children->isNotEmpty())
                    <ul @if (! $vertical) x-show="open" x-cloak x-transition.opacity class="absolute left-0 top-full z-50 w-72 rounded-xl border border-zinc-200 bg-white p-2 shadow-lg dark:border-zinc-800 dark:bg-zinc-900" @else class="ml-3 border-l border-zinc-200 pl-2 dark:border-zinc-800" @endif>
                        @foreach ($item->children as $child)
                            <li>
                                <a href="{{ $child->url }}" @if ($child->external) target="_blank" rel="noopener" @endif
                                   class="block rounded-lg px-3 py-2 text-sm hover:bg-zinc-50 dark:hover:bg-zinc-800 {{ $child->isActive($current) ? 'text-zinc-900 font-semibold dark:text-white' : 'text-zinc-700 dark:text-zinc-300' }}">
                                    {{ $child->label }}
                                    @if ($child->description && ! $vertical)
                                        <span class="mt-0.5 block text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $child->description }}</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </li>
        @endforeach
    </ul>
@endif
