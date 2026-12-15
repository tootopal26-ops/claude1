<?php

namespace App\Livewire\Staff;

use App\Livewire\Concerns\SignsInToPortal;
use App\Support\Portal;
use Livewire\Component;

/**
 * Legacy Staff portal sign-in (/staff/login) — only for a pre-existing
 * permission-preset account (role = null) that predates the four fixed
 * staff roles. Every role-scoped account (Manager/Worker/Result Maker/
 * Customer Support) signs in on its own dedicated hostname instead — see
 * routes/manager.php etc. and App\Support\Portal.
 */
class Login extends Component
{
    use SignsInToPortal;

    protected function portal(): string
    {
        return Portal::LEGACY_STAFF;
    }

    public function render()
    {
        return view('livewire.staff.login')->layout('components.layouts.auth', [
            'portal' => Portal::LEGACY_STAFF,
            'title' => 'Staff sign in · Mini Max Operations Hub',
        ]);
    }
}
