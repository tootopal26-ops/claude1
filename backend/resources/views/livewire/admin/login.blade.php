{{-- Main Admin Portal sign-in. --}}
<div class="flex w-full flex-col items-center">
    <x-portal.login-card heading="Main Admin Portal" subtitle="Sign in to manage your administration panel." />

    <p class="mm-rise mt-6 text-center text-xs text-fg-3" style="--mm-delay: 80ms">
        Staff member? <a href="{{ route('staff.login') }}" class="font-medium text-brand-text underline-offset-4 hover:underline">Open the Staff portal</a>
    </p>
</div>
