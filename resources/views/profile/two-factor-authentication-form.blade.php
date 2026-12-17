@php
    // showingQrCode e showingRecoveryCodes são propriedades públicas do Livewire: o navegador pode alterá-las.
    $senhaConfirmada = (time() - session('auth.password_confirmed_at', 0)) < config('auth.password_timeout', 900);
@endphp
<x-action-section>
    <x-slot name="content">
        <h3 class="text-lg font-medium text-gray-900 ">
            @if ($this->enabled)
            {{ __('You have enabled two factor authentication.') }}
            @else
            {{ __('You have not enabled two factor authentication.') }}
            @endif
        </h3>

        <div class="max-w-xl mt-3 text-sm text-gray-600 ">
            <p>
                {{ __('When two factor authentication is enabled, you will be prompted for a secure, random token during authentication. You may retrieve this token from your phone\'s Google Authenticator application.') }}
            </p>
        </div>

        @if ($this->enabled)
        @if ($showingQrCode && $senhaConfirmada)
        <div class="max-w-xl mt-4 text-sm text-gray-600 ">
            <p class="font-semibold">
                {{ __('Two factor authentication is now enabled. Scan the following QR code using your phone\'s authenticator application.') }}
            </p>
        </div>

        <div class="mt-4">
            {!! $this->user->twoFactorQrCodeSvg() !!}
        </div>
        @endif

        @if ($showingRecoveryCodes && $senhaConfirmada)
        <div class="max-w-xl mt-4 text-sm text-gray-600 ">
            <p class="font-semibold">
                {{ __('Store these recovery codes in a secure password manager. They can be used to recover access to your account if your two factor authentication device is lost.') }}
            </p>
        </div>

        <div class="grid max-w-xl gap-1 px-4 py-4 mt-4 font-mono text-sm bg-gray-100 rounded-lg">
            @foreach (json_decode(decrypt($this->user->two_factor_recovery_codes), true) as $code)
            <div>{{ $code }}</div>
            @endforeach
        </div>
        @endif
        @endif

        <div class="mt-5">
            @if (! $this->enabled)
            <x-confirms-password wire:then="enableTwoFactorAuthentication">
                <x-button type="button" wire:loading.attr="disabled">
                    {{ __('Enable') }}
                </x-button>
            </x-confirms-password>
            @else
            @if ($showingRecoveryCodes && $senhaConfirmada)
            <x-confirms-password wire:then="regenerateRecoveryCodes">
                <x-secondary-button class="mr-3">
                    {{ __('Regenerate Recovery Codes') }}
                </x-secondary-button>
            </x-confirms-password>
            @else
            <x-confirms-password wire:then="showRecoveryCodes">
                <x-secondary-button class="mr-3">
                    {{ __('Show Recovery Codes') }}
                </x-secondary-button>
            </x-confirms-password>
            @endif

            <x-confirms-password wire:then="disableTwoFactorAuthentication">
                <x-danger-button wire:loading.attr="disabled">
                    {{ __('Disable') }}
                </x-danger-button>
            </x-confirms-password>
            @endif
        </div>
    </x-slot>
</x-action-section>