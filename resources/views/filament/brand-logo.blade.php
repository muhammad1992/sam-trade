<span class="flex h-full items-center gap-x-2.5">
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 612 439"
        fill="currentColor"
        aria-hidden="true"
        class="h-7 w-auto shrink-0"
    >
        <path d="M10 0H309A10 10 0 0 1 319 10V60H0V10A10 10 0 0 1 10 0Z" />
        <path d="M0 187H543A10 10 0 0 0 553 177V0H602A10 10 0 0 1 612 10V429A10 10 0 0 1 602 439H553V257A10 10 0 0 0 543 247H70A10 10 0 0 0 60 257V370A10 10 0 0 0 70 380H319V429A10 10 0 0 1 309 439H10A10 10 0 0 1 0 429Z" />
    </svg>

    <span class="flex flex-col gap-y-1.5 text-[0.9375rem] leading-none font-semibold whitespace-nowrap">
        <span>SAM ELEKTRO</span>
        <span class="sr-only">HISOBLAGICH</span>
        <span class="flex justify-between" aria-hidden="true">
            @foreach (str_split('HISOBLAGICH') as $letter)
                <span>{{ $letter }}</span>
            @endforeach
        </span>
    </span>
</span>
