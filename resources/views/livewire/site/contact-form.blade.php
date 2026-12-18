<div>
    @if ($sent)
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-6 text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950 dark:text-emerald-200" role="status">{{ $thanks }}</div>
    @else
        <form wire:submit="send" class="grid gap-5">
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="grid gap-1.5 text-sm font-medium">Name
                    <input type="text" wire:model="name" autocomplete="name" required class="rounded-lg border border-zinc-300 px-3 py-2 font-normal dark:border-zinc-700 dark:bg-zinc-900">
                    @error('name')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-1.5 text-sm font-medium">Email
                    <input type="email" wire:model="email" autocomplete="email" required class="rounded-lg border border-zinc-300 px-3 py-2 font-normal dark:border-zinc-700 dark:bg-zinc-900">
                    @error('email')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="grid gap-1.5 text-sm font-medium">Message
                <textarea wire:model="message" rows="6" required class="rounded-lg border border-zinc-300 px-3 py-2 font-normal dark:border-zinc-700 dark:bg-zinc-900"></textarea>
                @error('message')<span class="text-xs font-normal text-red-600">{{ $message }}</span>@enderror
            </label>
            <label class="hidden" aria-hidden="true">Website <input type="text" wire:model="website" tabindex="-1" autocomplete="off"></label>
            <div>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-brand-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-brand-700 disabled:opacity-60" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="send">Send message</span>
                    <span wire:loading wire:target="send">Sending…</span>
                </button>
            </div>
        </form>
    @endif
</div>
