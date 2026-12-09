<?php

namespace App\View\Components;

use App\Services\SidebarManager;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

class Sidebar extends Component
{
    /**
     * Create a new component instance.
     */
    public function __construct(
        protected SidebarManager $sidebarManager
    ) {}

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View|Closure|string
    {
        return view('components.sidebar', [
            'widgets' => $this->sidebarManager->getForUser(Auth::user()),
        ]);
    }
}
