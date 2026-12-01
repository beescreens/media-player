<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

test('guests are sent to sign in and come back to the invitation', function () {
    $workspace = Workspace::factory()->withInvitationLink()->create();
    $invitationUrl = route('workspaces.join', $workspace->invitation_token);

    $this->get($invitationUrl)->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe($invitationUrl);
});

test('a signed-in user can ask to join once', function () {
    $workspace = Workspace::factory()->withInvitationLink()->create(['name' => 'Campus Screens']);
    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::workspaces.join', ['token' => $workspace->invitation_token])
        ->assertSee(['Join Campus Screens', 'Ask to join this workspace. An owner will review your request.'])
        ->call('requestToJoin')
        ->assertSee('Your request to join this workspace is waiting for an owner')
        ->call('requestToJoin')
        ->assertForbidden();

    expect($workspace->joinRequests()->where('user_id', $user->id)->count())->toBe(1)
        ->and($workspace->hasMember($user))->toBeFalse();
});

test('members are told they already belong to the workspace', function () {
    $member = User::factory()->create();
    $workspace = Workspace::factory()->withInvitationLink()->withMember($member)->create(['name' => 'Campus Screens']);
    $this->actingAs($member);

    Livewire::test('pages::workspaces.join', ['token' => $workspace->invitation_token])
        ->assertSee('You are already a member of this workspace.')
        ->call('requestToJoin')
        ->assertForbidden();
});

test('a disabled, replaced or unknown link is not found', function (Closure $tokenFor) {
    $workspace = Workspace::factory()->withInvitationLink()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('workspaces.join', $tokenFor($workspace)))
        ->assertNotFound();
})->with([
    'disabled' => [function (Workspace $workspace): string {
        $token = $workspace->invitation_token;
        $workspace->disableInvitationLink();

        return $token;
    }],
    'replaced' => [function (Workspace $workspace): string {
        $token = $workspace->invitation_token;
        $workspace->enableInvitationLink();

        return $token;
    }],
    'unknown' => [fn (): string => 'unknown-token'],
]);

test('a link disabled while the page is open no longer accepts requests', function () {
    $workspace = Workspace::factory()->withInvitationLink()->create();
    $this->actingAs(User::factory()->create());

    $component = Livewire::test('pages::workspaces.join', ['token' => $workspace->invitation_token]);
    $workspace->enableInvitationLink();

    $component->call('requestToJoin')->assertNotFound();

    expect($workspace->joinRequests()->count())->toBe(0);
});

test('personal workspaces can never be joined', function () {
    $owner = User::factory()->create();
    $personal = $owner->personalWorkspace;
    $personal->forceFill(['invitation_token' => 'personal-token'])->save();

    $this->actingAs(User::factory()->create())
        ->get(route('workspaces.join', 'personal-token'))
        ->assertNotFound();

    expect($personal->roleOf($owner))->toBe(WorkspaceRole::Owner)
        ->and($personal->members()->count())->toBe(1);
});

test('the join page is titled after the workspace and says who owns it', function (string $locale, string $title, string $invitation) {
    $workspace = Workspace::factory()
        ->withInvitationLink()
        ->withOwner(User::factory()->create(['name' => 'Alan Turing']))
        ->withOwner(User::factory()->create(['name' => 'Ada Lovelace']))
        ->withMember(User::factory()->create(['name' => 'Grace Hopper']))
        ->create(['name' => 'Campus Screens']);
    $this->actingAs(User::factory()->create());

    $this->get(route('workspaces.join', $workspace->invitation_token), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee('<title>'.e($title), escape: false)
        ->assertSeeInOrder([$title, $invitation])
        ->assertDontSee('Grace Hopper');
})->with([
    'English' => ['en', 'Join Campus Screens', 'Ask to join this workspace, owned by Ada Lovelace and Alan Turing. An owner will review your request.'],
    'French' => ['fr', 'Rejoindre Campus Screens', 'Demandez à rejoindre cet espace de travail, géré par Ada Lovelace et Alan Turing. Un propriétaire examinera votre demande.'],
]);

test('the join page never reveals the email of an owner without a name', function () {
    $workspace = Workspace::factory()
        ->withInvitationLink()
        ->withOwner(User::factory()->create(['name' => null, 'email' => 'secret@example.ch']))
        ->create(['name' => 'Campus Screens']);
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::workspaces.join', ['token' => $workspace->invitation_token])
        ->assertSee('Ask to join this workspace. An owner will review your request.')
        ->assertDontSee(['secret@example.ch', 'owned by']);
});
