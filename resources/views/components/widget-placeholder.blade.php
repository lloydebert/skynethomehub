<div
    @class([
        'rounded-xl border border-dashed border-gray-300 bg-gray-50 text-gray-400 p-6 flex items-center justify-center text-sm',
        'min-h-[6rem]'  => $size === 'small',
        'min-h-[10rem]' => $size === 'medium',
        'min-h-[16rem]' => $size === 'large',
    ])
    role="region"
    aria-label="{{ $name }} widget — coming soon"
>
    <span class="font-mono uppercase tracking-wide">{{ $name }}</span>
    <span class="mx-2">·</span>
    <span>Coming in 1C₂</span>
</div>
