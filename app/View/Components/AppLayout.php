<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * $title: page name in the top bar and the browser tab.
     * $icon: Heroicon (outline) name for pages that are not in the menu; menu pages use their menu icon.
     */
    public function __construct(public ?string $title = null, public ?string $icon = null)
    {
    }

    public function render(): View
    {
        return view('layouts.app');
    }
}
