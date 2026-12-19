<?php

namespace App\Livewire\Admin;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * The Light/Dark toggle on the Settings page. A personal preference on the
 * signed-in staff account (StaffUser::$theme), not platform-wide config, so
 * it is its own small component rather than part of PlatformSettingsEditor's
 * save-everything-at-once form.
 */
class AppearanceSettings extends Component
{
    public bool $isDark = false;

    public function mount(): void
    {
        $this->isDark = Auth::guard('staff')->user()->resolvedTheme() === 'dark';
    }

    public function updatedIsDark(bool $value): void
    {
        $theme = $value ? 'dark' : 'light';

        Auth::guard('staff')->user()->update(['theme' => $theme]);

        $this->dispatch('mm-theme-changed', theme: $theme);
    }

    public function render()
    {
        return view('livewire.admin.appearance-settings');
    }
}
