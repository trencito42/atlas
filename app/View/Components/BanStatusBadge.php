<?php

namespace App\View\Components;

use App\Models\User;
use Illuminate\View\Component;
use Illuminate\View\View;

class BanStatusBadge extends Component
{
    public User $user;

    public bool $showDetails;

    public bool $showAppealLink;

    public string $size;

    /**
     * Create a new component instance.
     */
    public function __construct(User $user, bool $showDetails = false, bool $showAppealLink = false, string $size = 'md')
    {
        $this->user = $user;
        $this->showDetails = $showDetails;
        $this->showAppealLink = $showAppealLink;
        $this->size = $size; // sm, md, lg
    }

    /**
     * Get the view / contents that represent the component.
     */
    public function render(): View
    {
        return view('components.ban-status-badge');
    }
}
