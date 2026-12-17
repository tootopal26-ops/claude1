<?php

namespace App\Livewire\Admin;

use App\Domain\Settings\PlatformSettingsService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Admin > Customer Support: the link the app's Profile > Customer Support row opens.
 * The value lives in platform settings (validated and audit-logged by
 * PlatformSettingsService); the app reads it from GET /api/v1/app-config.
 */
#[Layout('components.layouts.admin')]
class CustomerSupportSettings extends Component
{
    public string $supportUrl = '';

    public bool $supportUrlEnabled = true;

    public ?string $savedUrl = null;

    public function mount(PlatformSettingsService $settings): void
    {
        $this->savedUrl = $settings->get('support_url');
        $this->supportUrl = (string) $this->savedUrl;
        $this->supportUrlEnabled = (bool) $settings->get('support_url_enabled');
    }

    public function save(PlatformSettingsService $settings): void
    {
        $actor = Auth::guard('staff')->user();
        abort_unless($actor->hasPermission('settings.manage'), 403);

        $this->resetErrorBag();

        try {
            $settings->setMany([
                'support_url' => $this->supportUrl,
                'support_url_enabled' => $this->supportUrlEnabled,
            ], $actor);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $key => $messages) {
                $this->addError($key === 'support_url' ? 'supportUrl' : $key, $messages[0]);
            }

            return;
        }

        $this->savedUrl = $settings->get('support_url');
        $this->supportUrl = (string) $this->savedUrl;
        $this->supportUrlEnabled = (bool) $settings->get('support_url_enabled');

        session()->flash('status', $this->supportUrlEnabled && $this->savedUrl ? 'Support link saved. The app uses it from now on.' : 'Saved. The app now says support is not available yet.');
    }

    public function render()
    {
        return view('livewire.admin.customer-support-settings');
    }
}
