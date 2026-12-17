<?php

namespace App\Livewire\Worker;

use App\Livewire\Concerns\SignsInToPortal;
use App\Support\RolePermissions;
use Livewire\Component;

/**
 * Worker portal sign-in (worker.{root}/login) — Worker-role accounts only.
 */
class Login extends Component
{
    use SignsInToPortal;

    protected function portal(): string
    {
        return RolePermissions::WORKER;
    }

    public function render()
    {
        return view('livewire.portal.worker-login')->layout('components.layouts.auth', [
            'portal' => RolePermissions::WORKER,
            'title' => 'Worker sign in · Mini Max',
        ]);
    }
}
