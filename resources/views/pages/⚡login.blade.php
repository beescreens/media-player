<?php

use App\Enums\AuthProvider;
use App\Listeners\RememberLastSignIn;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    /**
     * Whether this browser was signed in and lost its session by inactivity (it never signed out).
     */
    public bool $sessionExpired = false;

    /**
     * The providers, the one this browser last signed in with first.
     *
     * @var array<int, string>
     */
    public array $providers = [];

    public function mount(): void
    {
        $this->sessionExpired = RememberLastSignIn::sessionExpired(request());

        $lastProvider = RememberLastSignIn::provider(request());

        $this->providers = collect(AuthProvider::cases())
            ->sortBy(fn (AuthProvider $provider): int => $provider === $lastProvider ? 0 : 1)
            ->map(fn (AuthProvider $provider): string => $provider->value)
            ->values()
            ->all();
    }

    public function render(): View
    {
        return $this->view()
            ->title(__('ui.login.title'))
            ->layoutData(['description' => __('ui.login.description')]);
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex flex-col gap-1">
        <flux:heading size="xl" level="1">{{ __('ui.login.title') }}</flux:heading>
        <flux:text>{{ __('ui.login.introduction') }}</flux:text>
    </div>

    @if ($sessionExpired)
        <flux:callout icon="clock" :heading="__('ui.login.session_expired')" class="max-w-xl" />
    @endif

    @php
        $buttons = [
            AuthProvider::EduId->value => ['icon' => 'academic-cap', 'route' => 'eduid.redirect', 'label' => 'ui.login.with_eduid'],
            AuthProvider::GitHub->value => ['icon' => 'code-bracket', 'route' => 'github.redirect', 'label' => 'ui.login.with_github'],
        ];
    @endphp

    {{-- The provider used last comes first, as the main button. --}}
    <div class="flex flex-wrap gap-3">
        @foreach ($providers as $provider)
            <flux:button
                :variant="$loop->first ? 'primary' : 'outline'"
                :icon="$buttons[$provider]['icon']"
                :href="route($buttons[$provider]['route'])"
            >
                {{ __($buttons[$provider]['label']) }}
            </flux:button>
        @endforeach
    </div>
</div>
