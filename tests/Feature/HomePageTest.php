<?php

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

test('signed-in users see their initials, their name and whether they are an administrator in the menu', function (string $locale, bool $isAdmin) {
    $user = User::factory()->state(['is_admin' => $isAdmin])->create(['name' => 'Ada Lovelace']);

    $response = $this->actingAs($user)
        ->get(route('home'), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSeeInOrder(['>AL<', 'Ada Lovelace', __('ui.common.auth.sign_out', locale: $locale)], false)
        ->assertSee(route('logout'), false)
        ->assertDontSee(__('ui.common.auth.sign_in', locale: $locale));

    $administratorBadge = __('ui.common.administrator', locale: $locale);

    if ($isAdmin) {
        $response->assertSeeInOrder(['Ada Lovelace', $administratorBadge]);
    } else {
        $response->assertDontSee($administratorBadge);
    }
})->with([
    'English, not an administrator' => ['en', false],
    'English, administrator' => ['en', true],
    'French, administrator' => ['fr', true],
]);

test('only administrators see the administration section of the menu', function (bool $isAdmin) {
    $this->actingAs(User::factory()->state(['is_admin' => $isAdmin])->create())
        ->get(route('home'), ['Accept-Language' => 'en'])
        ->assertOk()
        ->{$isAdmin ? 'assertSee' : 'assertDontSee'}(['Administration', route('admin.users'), route('admin.workspaces')], false);
})->with([
    'administrator' => [true],
    'not an administrator' => [false],
]);
