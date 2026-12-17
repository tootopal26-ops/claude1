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
        return view('livewire.portal.customer-support-login')->layout('components.layouts.auth', [
            'portal' => RolePermissions::CUSTOMER_SUPPORT,
            'title' => 'Customer Support sign in · Mini Max',
        ]);
    }
}
