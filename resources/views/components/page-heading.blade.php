@props(['title', 'description' => ''])

<div class="flex flex-wrap items-start justify-between gap-5">
    <div class="min-w-0">
        <h1 class="text-3xl font-semibold tracking-tight text-gray-900 dark:text-white">{{ $title }}</h1>
        @if ($description)<p class="mt-2.5 max-w-2xl text-sm leading-relaxed text-gray-500 dark:text-gray-400">{{ $description }}</p>@endif
    </div>
    @if ($slot->isNotEmpty())<div class="flex flex-wrap items-center gap-3">{{ $slot }}</div>@endif
</div>
