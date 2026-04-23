@php
    $actor = request()->attributes->get('acting_user') ?? auth()->user();
    $isAdult = auth()->check() && auth()->user()->role->value === 'adult';
@endphp

<nav class="border-b border-gray-200 bg-white">
    <div class="mx-auto max-w-5xl px-4 py-2 flex flex-wrap items-center gap-3">
        <a href="/" class="text-lg font-semibold mr-4">SkyNet</a>
        <a href="/" class="text-sm hover:underline">Home</a>
        <a href="/chores" class="text-sm hover:underline">Chores</a>
        <a href="/grocery" class="text-sm hover:underline">Grocery</a>
        <a href="/calendar" class="text-sm hover:underline">Calendar</a>
        <a href="/rewards" class="text-sm hover:underline">Rewards</a>

        @if($isAdult)
            <span class="mx-2 text-gray-300">|</span>
            <a href="/chores/templates" class="text-sm hover:underline">Templates</a>
            <a href="/rewards/approvals" class="text-sm hover:underline">Approvals</a>
            <a href="/rewards/fulfillment" class="text-sm hover:underline">Fulfillment</a>
        @endif

        <span class="ml-auto text-sm text-gray-500">
            @if($actor)
                {{ $actor->avatar_emoji }} {{ $actor->name }}
            @endif
        </span>
    </div>
</nav>
