<x-filament-panels::page>
    <div class="mx-auto flex w-full max-w-2xl flex-col items-center gap-6 rounded-xl bg-white p-6 text-center shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="space-y-1">
            <h2 class="text-lg font-semibold text-gray-950 dark:text-white">
                {{ config('restaurant.name') }} — Public Menu QR Code
            </h2>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Scan this code with a phone camera to open the live menu.
            </p>
        </div>

        {{-- Pure white card guarantees scan contrast in both light and dark admin modes --}}
        <div class="inline-flex rounded-xl border border-gray-200 bg-white p-5 shadow-xs">
            {!! $this->getQrSvg() !!}
        </div>

        <div class="w-full max-w-md rounded-lg bg-gray-50 px-4 py-3 text-sm dark:bg-gray-800">
            <div class="text-xs font-medium uppercase tracking-wide text-gray-500 dark:text-gray-400">
                Encoded URL (MENU_PUBLIC_URL)
            </div>
            <a
                href="{{ $this->getMenuPublicUrl() }}"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-1 inline-block break-all font-medium text-primary-600 underline underline-offset-2 hover:text-primary-500 dark:text-primary-400"
            >
                {{ $this->getMenuPublicUrl() }}
            </a>
        </div>

        <div class="max-w-lg space-y-1 text-xs text-gray-500 dark:text-gray-400">
            <p>
                Use <strong>Download SVG</strong> for printing — SVG scales cleanly to any size from table cards to posters.
            </p>
            @if (! $this->supportsPng())
                <p>
                    PNG download is hidden because the server does not have the <code>imagick</code> PHP extension enabled.
                </p>
            @endif
            <p>
                If the public menu domain changes later, update <code>MENU_PUBLIC_URL</code>, download a fresh QR code, and reprint.
            </p>
        </div>
    </div>
</x-filament-panels::page>
