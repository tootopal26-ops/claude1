<?php

namespace App\Livewire\CustomerSupportPortal;

use App\Livewire\Concerns\SignsInToPortal;
use App\Support\RolePermissions;
use Livewire\Component;

/**
 * Customer Support portal sign-in (support.{root}/login) — Customer
 * Support-role accounts only.
 */
class Login extends Component
{
    use SignsInToPortal;

    protected function portal(): string
    {
        return RolePermissions::CUSTOMER_SUPPORT;
    }

    public function render()
    {
        return view('livewire.portal.role-login', [
            'tag' => 'Customer Support',
            'eyebrow' => 'MINI MAX · CUSTOMER SUPPORT PORTAL',
            'heading' => 'Help Every Player.',
            'subtitle' => 'Look up players, adjust wallets and send notifications.',
            'badgeLabel' => 'CUSTOMER SUPPORT ACCESS',
            'buttonLabel' => 'Open Customer Support Portal',
            'motif' => 'conversation',
        ])->layout('components.layouts.auth', [
            'portal' => RolePermissions::CUSTOMER_SUPPORT,
            'title' => 'Customer Support sign in · Mini Max',
        ]);
    }
}
