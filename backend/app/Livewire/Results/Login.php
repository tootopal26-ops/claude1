<?php

namespace App\Livewire\Results;

use App\Livewire\Concerns\SignsInToPortal;
use App\Support\RolePermissions;
use Livewire\Component;

/**
 * Result Updater portal sign-in (results.{root}/login) — Result Maker-role
 * accounts only.
 */
class Login extends Component
{
    use SignsInToPortal;

    protected function portal(): string
    {
        return RolePermissions::RESULT_MAKER;
    }

    public function render()
    {
        return view('livewire.portal.role-login', [
            'tag' => 'Result Updater',
            'eyebrow' => 'MINI MAX · RESULT UPDATER PORTAL',
            'heading' => 'Make It Official.',
            'subtitle' => 'Publish results and pay out winners for your assigned tournaments.',
            'badgeLabel' => 'RESULT UPDATER ACCESS',
            'buttonLabel' => 'Open Result Updater Portal',
            'motif' => 'podium',
        ])->layout('components.layouts.auth', [
            'portal' => RolePermissions::RESULT_MAKER,
            'title' => 'Result Updater sign in · Mini Max',
        ]);
    }
}
