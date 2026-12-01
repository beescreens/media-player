<?php

use App\Enums\Role;
use App\Models\User;
use Livewire\Livewire;

test('the home page is rendered in the requested language', function (string $locale, string $title, string $description, string $introduction, string $themeSwitcher) {
    $response = $this->get(route('home'), ['Accept-Language' => $locale]);

    $response
        ->assertOk()
        ->assertSee("<html lang=\"{$locale}\">", false)
        ->assertSee('<title>'.e($title.' - '.config('app.name')).'</title>', false)
        ->assertSee("<meta name=\"description\" content=\"{$description}\"", false)
        ->assertSee($introduction)
        ->assertSee("aria-label=\"{$themeSwitcher}\"", false)
        ->assertSeeLivewire('pages::home')
        ->assertSeeLivewire('locale-switcher');
})->with([
    'English' => ['en', 'Home', 'A media player built with Laravel, Livewire and Flux.', 'This page is built with Livewire and Flux.', 'Change theme'],
    'French' => ['fr', 'Accueil', 'Un lecteur multimédia construit avec Laravel, Livewire et Flux.', 'Cette page est construite avec Livewire et Flux.', 'Changer de thème'],
]);

test('the message is shown and then hidden when toggled', function () {
    Livewire::test('pages::home')
        ->assertDontSee('Livewire is up and running.')
        ->call('toggleMessage')
        ->assertSee('Livewire is up and running.')
        ->call('toggleMessage')
        ->assertDontSee('Livewire is up and running.');
});

test('guests are offered to sign in', function () {
    $this->get(route('home'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('Sign in')
        ->assertSee(route('login'), false)
        ->assertDontSee('Sign out');
});

test('signed-in users see their initials, and their name and role in the menu', function (string $locale, ?Role $role, ?string $roleLabel) {
    $user = User::factory()->state(['role' => $role])->create(['name' => 'Ada Lovelace']);

    $response = $this->actingAs($user)
        ->get(route('home'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSeeInOrder(['>AL<', 'Ada Lovelace', __('ui.common.auth.sign_out', locale: $locale)], false)
        ->assertSee(route('logout'), false)
        ->assertDontSee(__('ui.common.auth.sign_in', locale: $locale));

    foreach (Role::cases() as $otherRole) {
        if ($otherRole !== $role) {
            $response->assertDontSee(__("ui.common.roles.{$otherRole->value}", locale: $locale));
        }
    }

    if ($roleLabel !== null) {
        $response->assertSeeInOrder(['Ada Lovelace', $roleLabel]);
    }
})->with([
    'English, no role' => ['en', null, null],
    'English, manager' => ['en', Role::Manager, 'Manager'],
    'French, administrator' => ['fr', Role::Administrator, 'Administrateur'],
]);

test('only administrators see the link to the users page', function (?Role $role, bool $seesLink) {
    $this->actingAs(User::factory()->state(['role' => $role])->create())
        ->get(route('home'))
        ->assertOk()
        ->{$seesLink ? 'assertSee' : 'assertDontSee'}(route('admin.users'), false);
})->with([
    'administrator' => [Role::Administrator, true],
    'manager' => [Role::Manager, false],
    'no role' => [null, false],
]);
