<?php

namespace App\Livewire\Manager;

use App\Livewire\Concerns\SignsInToPortal;
use App\Support\RolePermissions;
use Livewire\Component;

/**
 * Manager portal sign-in (manager.{root}/login) — Manager-role accounts only.
 */
class Login extends Component
{
    use SignsInToPortal;

    protected function portal(): string
    {
        return RolePermissions::MANAGER;
    }

    public function render()
    {
        return view('livewire.portal.role-login', [
            'tag' => 'Manager',
            'eyebrow' => 'MINI MAX · MANAGER PORTAL',
            'heading' => 'Run the Operation.',
            'subtitle' => 'Tournaments, withdrawals, players and notifications — all in one place.',
            'badgeLabel' => 'MANAGER ACCESS',
            'buttonLabel' => 'Open Manager Portal',
        ])->layout('components.layouts.auth', [
            'portal' => RolePermissions::MANAGER,
            'title' => 'Manager sign in · Mini Max',
        ]);
    }
}
