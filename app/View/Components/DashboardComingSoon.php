<?php

namespace App\View\Components;

use Illuminate\View\Component;

class DashboardComingSoon extends Component
{
    public function __construct(public string $preset) {}

    public function render()
    {
        return view('components.dashboard-coming-soon');
    }
}
