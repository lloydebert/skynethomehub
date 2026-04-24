<?php

namespace App\View\Components;

use Illuminate\View\Component;

class WidgetPlaceholder extends Component
{
    public function __construct(
        public string $name = 'unknown',
        public string $size = 'medium',
    ) {}

    public function render()
    {
        return view('components.widget-placeholder');
    }
}
