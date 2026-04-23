<div class="mx-auto max-w-3xl p-4">
    <h1 class="mb-4 text-2xl font-semibold">Chores</h1>

    @php
        $actor = request()->attributes->get('acting_user') ?? auth()->user();
    @endphp
    @if($actor && $actor->role->value === 'adult')
        <details class="mb-6">
            <summary class="cursor-pointer text-sm text-blue-600">+ Add a one-off chore</summary>
            <div class="mt-2">
                <livewire:chores.ad-hoc-form />
            </div>
        </details>
    @endif

    @if($overdue->isNotEmpty())
        <section class="mb-6">
            <h2 class="mb-2 text-sm font-semibold text-red-700">Overdue</h2>
            @foreach($overdue as $c)
                <div class="flex items-center justify-between border-b border-red-100 bg-red-50 py-2 px-3">
                    <div>
                        <div class="font-medium">{{ $c->title }}</div>
                        <div class="text-xs text-red-700">Due {{ $c->due_at->diffForHumans() }} · {{ $c->assignee->name }}</div>
                    </div>
                    <button wire:click="complete({{ $c->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Done</button>
                </div>
            @endforeach
        </section>
    @endif

    @foreach($upcoming as $day => $chores)
        <section class="mb-5">
            <h2 class="mb-1 text-sm font-semibold text-gray-600">
                {{ \Carbon\Carbon::parse($day)->isToday() ? 'Today' : \Carbon\Carbon::parse($day)->format('D M j') }}
            </h2>
            @foreach($chores as $c)
                <div class="flex items-center justify-between border-b border-gray-100 py-2 {{ $c->isCompleted() ? 'opacity-50 line-through' : '' }}">
                    <div>
                        <div class="font-medium">{{ $c->title }}</div>
                        <div class="text-xs text-gray-500">{{ $c->points }}pt · {{ $c->assignee->name }}</div>
                    </div>
                    @if($c->isCompleted())
                        <button wire:click="uncomplete({{ $c->id }})" class="text-xs text-amber-600">Undo</button>
                    @else
                        <button wire:click="complete({{ $c->id }})" class="rounded bg-green-600 px-3 py-1 text-white">Done</button>
                    @endif
                </div>
            @endforeach
        </section>
    @endforeach
</div>
