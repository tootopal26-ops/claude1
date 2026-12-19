<?php

namespace Tests\Feature;

use App\Livewire\Admin\AppearanceSettings;
use App\Models\StaffUser;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ThemePreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_fresh_staff_account_defaults_to_light(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);

        $this->assertNull($staff->theme);
        $this->assertSame('light', $staff->resolvedTheme());
    }

    public function test_the_admin_layout_renders_the_accounts_stored_theme_on_html(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);

        $this->actingAs($staff, 'staff')
            ->get(route('admin.tournaments.index'))
            ->assertOk()
            ->assertSee('data-theme="light"', false);

        $staff->update(['theme' => 'dark']);

        $this->actingAs($staff, 'staff')
            ->get(route('admin.tournaments.index'))
            ->assertOk()
            ->assertSee('data-theme="dark"', false);
    }

    public function test_toggling_appearance_settings_persists_the_chosen_theme(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true]);

        Livewire::actingAs($staff, 'staff')
            ->test(AppearanceSettings::class)
            ->assertSet('isDark', false)
            ->set('isDark', true)
            ->assertDispatched('mm-theme-changed', theme: 'dark');

        $this->assertSame('dark', $staff->fresh()->theme);
        $this->assertSame('dark', $staff->fresh()->resolvedTheme());
    }

    public function test_toggling_back_to_light_persists_and_clears_the_dark_preference(): void
    {
        $staff = StaffUser::factory()->create(['is_super_admin' => true, 'theme' => 'dark']);

        Livewire::actingAs($staff, 'staff')
            ->test(AppearanceSettings::class)
            ->assertSet('isDark', true)
            ->set('isDark', false)
            ->assertDispatched('mm-theme-changed', theme: 'light');

        $this->assertSame('light', $staff->fresh()->theme);
    }
}
