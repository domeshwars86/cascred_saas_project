<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * <x-portal-layout> resolves to this class (Laravel maps the kebab-case
 * tag to a StudlyCase App\View\Components\* class), the same convention
 * AppLayout/GuestLayout already use - not a bare
 * resources/views/components/portal-layout.blade.php file, which is a
 * different (and here, unused) resolution path.
 */
class PortalLayout extends Component
{
    public function render(): View
    {
        return view('layouts.portal');
    }
}
