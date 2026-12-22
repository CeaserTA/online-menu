<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $restaurant['name'] }} — Menu</title>
    <meta name="description" content="{{ $restaurant['name'] }} — {{ $restaurant['tagline'] }}, {{ $restaurant['location'] }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Libre+Baskerville:wght@700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="bg-light-surface md:bg-light-surface-container-low text-light-on-surface antialiased font-body overflow-x-clip">
    <div class="min-h-screen w-full max-w-md md:max-w-2xl mx-auto bg-light-surface md:border-x md:border-light-outline-variant/60 md:shadow-sm flex flex-col min-w-0">

        {{-- Header --}}
        <header class="bg-light-surface w-full min-w-0">
            {{-- Geometric Imigongo-inspired diamond pattern band --}}
            <div class="w-full h-3 overflow-hidden" aria-hidden="true">
                <svg class="w-full h-full" preserveAspectRatio="none" viewBox="0 0 390 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="imigongo-band" x="0" y="0" width="24" height="12" patternUnits="userSpaceOnUse">
                            <rect width="24" height="12" fill="#1F3D2B" />
                            <polygon points="12,1 23,6 12,11 1,6" fill="#A8492C" />
                            <polygon points="12,3 18,6 12,9 6,6" fill="#B8945A" />
                            <circle cx="12" cy="6" r="1.2" fill="#FBF6EA" />
                        </pattern>
                    </defs>
                    <rect width="390" height="12" fill="url(#imigongo-band)" />
                </svg>
            </div>

            <div class="px-4 pt-6 pb-4 text-center flex flex-col items-center gap-1">
                <h1 class="font-display text-[22px] leading-[28px] sm:text-[26px] sm:leading-[32px] md:text-[34px] md:leading-[42px] font-bold text-light-primary tracking-wide text-balance">
                    {{ strtoupper($restaurant['name']) }}
                </h1>
                <p class="font-body text-[15px] leading-[22px] text-light-on-surface-variant text-pretty">
                    {{ $restaurant['tagline'] }}@if (filled($restaurant['location'])), {{ \Illuminate\Support\Str::before($restaurant['location'], ',') }}@endif
                </p>
                <div class="w-16 h-0.5 bg-warm-gold mt-1 rounded-full" aria-hidden="true"></div>
            </div>
        </header>

        {{-- Sticky Category Navigation --}}
        @if ($categories->isNotEmpty())
            <nav aria-label="Menu categories" class="sticky top-0 z-20 w-full min-w-0 bg-light-surface-container-low border-y border-light-outline-variant">
                <div id="category-chips" class="flex items-center gap-2 overflow-x-auto no-scrollbar px-4 py-3 max-w-full">
                    @foreach ($categories as $category)
                        <a
                            href="#category-{{ $category->id }}"
                            @if ($loop->first) aria-current="true" @endif
                            class="category-chip shrink-0 inline-flex items-center justify-center whitespace-nowrap rounded-full border px-4 py-2 font-label text-[14px] leading-[20px] font-bold tracking-[0.2px] transition-colors duration-150 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-light-primary {{ $loop->first ? 'border-light-primary bg-light-primary text-light-on-primary' : 'border-light-outline-variant bg-light-surface text-light-primary hover:bg-light-surface-container-low' }}"
                        >
                            <span>{{ $category->name }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif

        {{-- Menu Sections --}}
        <main class="flex-1 w-full min-w-0 px-4 md:px-6 py-6 flex flex-col gap-8">
            @forelse ($categories as $category)
                <section id="category-{{ $category->id }}" class="menu-section scroll-mt-20 flex flex-col gap-2">
                    <div class="flex items-center justify-between border-b-2 border-light-primary pb-2">
                        <h2 class="font-headline text-[22px] leading-[28px] font-bold text-light-primary">
                            {{ $category->name }}
                        </h2>
                        <span class="w-2.5 h-2.5 rotate-45 bg-light-tertiary shrink-0" aria-hidden="true"></span>
                    </div>

                    <ul class="divide-y divide-light-outline-variant">
                        @foreach ($category->menuItems as $item)
                            <li class="flex items-center justify-between gap-3 py-3.5">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    @if (filled($item->image_path))
                                        <img
                                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($item->image_path) }}"
                                            alt="{{ $item->name }}"
                                            width="80"
                                            height="80"
                                            loading="lazy"
                                            decoding="async"
                                            class="w-20 h-20 md:w-24 md:h-24 shrink-0 rounded-full object-cover border-[1.5px] border-warm-gold bg-light-surface-container shadow-xs"
                                        >
                                    @else
                                        <div
                                            class="w-20 h-20 md:w-24 md:h-24 shrink-0 rounded-full border-[1.5px] border-warm-gold bg-light-surface-container flex items-center justify-center text-light-primary/60"
                                            aria-hidden="true"
                                            data-placeholder="menu-item-photo"
                                        >
                                            <svg class="w-8 h-8 md:w-9 md:h-9" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M4 17h16" />
                                                <path d="M5 17a7 7 0 0 1 14 0" />
                                                <path d="M12 7V5" />
                                                <path d="M10 5h4" />
                                            </svg>
                                        </div>
                                    @endif

                                    <span class="font-title text-[16px] leading-[22px] font-bold text-light-on-surface break-words">
                                        {{ $item->name }}
                                    </span>
                                </div>

                                <span class="font-label text-[14px] leading-[20px] font-bold tracking-[0.2px] text-light-secondary tabular-nums shrink-0 whitespace-nowrap">
                                    {{ $item->formatted_price }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @empty
                <div class="py-12 text-center">
                    <p class="font-body text-[15px] leading-[22px] text-light-on-surface-variant">
                        Our menu is currently being updated. Please check back shortly.
                    </p>
                </div>
            @endforelse
        </main>

        {{-- Footer --}}
        <footer class="bg-light-surface-container-low border-t border-light-outline-variant px-4 py-6 text-center flex flex-col items-center gap-1">
            @if (filled($restaurant['location']))
                <p class="font-headline text-[18px] leading-[24px] font-bold text-light-primary">
                    {{ $restaurant['location'] }}
                </p>
            @endif

            @if (filled($restaurant['hours']))
                <p class="font-body text-[15px] leading-[22px] text-light-on-surface-variant">
                    Open daily {{ $restaurant['hours'] }}
                </p>
            @endif

            @if (filled($restaurant['phone']))
                <p class="font-body text-[15px] leading-[22px] text-light-primary font-bold mt-1">
                    <a href="tel:{{ preg_replace('/[^+\d]/', '', $restaurant['phone']) }}" class="underline underline-offset-2 hover:text-light-secondary">
                        {{ $restaurant['phone'] }}
                    </a>
                </p>
            @endif
        </footer>
    </div>

    @if ($categories->isNotEmpty())
        <script>
            (function () {
                const chips = Array.from(document.querySelectorAll('.category-chip'));
                const sections = Array.from(document.querySelectorAll('.menu-section'));
                if (!chips.length) return;

                const activeClasses = ['border-light-primary', 'bg-light-primary', 'text-light-on-primary'];
                const inactiveClasses = ['border-light-outline-variant', 'bg-light-surface', 'text-light-primary', 'hover:bg-light-surface-container-low'];

                function setActiveChip(targetHref, scrollChip) {
                    chips.forEach((chip) => {
                        const isMatch = chip.getAttribute('href') === targetHref;
                        if (isMatch) {
                            chip.classList.remove(...inactiveClasses);
                            chip.classList.add(...activeClasses);
                            chip.setAttribute('aria-current', 'true');
                            if (scrollChip) {
                                chip.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                            }
                        } else {
                            chip.classList.remove(...activeClasses);
                            chip.classList.add(...inactiveClasses);
                            chip.removeAttribute('aria-current');
                        }
                    });
                }

                chips.forEach((chip) => {
                    chip.addEventListener('click', () => {
                        setActiveChip(chip.getAttribute('href'), true);
                    });
                });

                if ('IntersectionObserver' in window && sections.length) {
                    const observer = new IntersectionObserver(
                        (entries) => {
                            const visible = entries
                                .filter((entry) => entry.isIntersecting)
                                .sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);

                            if (visible.length) {
                                setActiveChip('#' + visible[0].target.id, true);
                            }
                        },
                        { rootMargin: '-80px 0px -65% 0px', threshold: 0 }
                    );

                    sections.forEach((section) => observer.observe(section));
                }
            })();
        </script>
    @endif
</body>
</html>
