<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Livewire\Livewire;

/**
 * @return array{0: Workspace, 1: User}
 */
function workspaceWithOwner(): array
{
    $owner = User::factory()->create(['name' => 'Olivia Owner']);

    return [Workspace::factory()->withOwner($owner)->create(['name' => 'Campus Screens']), $owner];
}

test('members see the members but cannot manage the workspace', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $member = User::factory()->create(['name' => 'Mia Member']);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);
    $this->actingAs($member);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSee(['Mia Member', 'Olivia Owner'])
        ->assertDontSee('Invitation link');

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertDontSee('Details')
        ->assertSee('Leave the workspace');

    foreach (['rename', 'delete'] as $action) {
        Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])->call($action)->assertForbidden();
    }

    foreach ([
        ['enableInvitationLink'],
        ['disableInvitationLink'],
        ['updateRole', $owner->id, 'member'],
        ['removeMember', $owner->id],
    ] as $call) {
        Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])->call(...$call)->assertForbidden();
    }

    expect($workspace->fresh()->name)->toBe('Campus Screens')
        ->and($workspace->members()->count())->toBe(2);
});

test('the settings page is titled after the workspace and has breadcrumbs back to it', function (string $locale, string $title) {
    [$workspace, $owner] = workspaceWithOwner();

    $this->actingAs($owner)->get(route('workspaces.settings', $workspace), ['Accept-Language' => $locale])
        ->assertOk()
        ->assertSee('<title>'.e($title), escape: false)
        ->assertSee('href="'.route('workspaces.index').'"', escape: false)
        ->assertSee('href="'.route('workspaces.show', $workspace).'"', escape: false)
        ->assertSeeInOrder([
            __('ui.workspaces.index.title', locale: $locale),
            'Campus Screens',
            __('ui.workspaces.settings.title', locale: $locale),
            $title,
        ]);
})->with([
    'English' => ['en', 'Settings of Campus Screens'],
    'French' => ['fr', "Paramètres de l'espace Campus Screens"],
]);

test('owners can rename the workspace, which reloads the page to show the new name everywhere', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertSet('name', 'Campus Screens')
        ->set('name', 'Library Displays')
        ->call('rename')
        ->assertHasNoErrors()
        ->assertRedirect(route('workspaces.settings', $workspace));

    expect($workspace->fresh()->name)->toBe('Library Displays');
});

test('owners enable, regenerate and disable the invitation link', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $this->actingAs($owner);

    $component = Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSee('The invitation link is disabled.')
        ->call('enableInvitationLink');

    $firstToken = $workspace->fresh()->invitation_token;
    $component->assertSee(route('workspaces.join', $firstToken))->call('enableInvitationLink');
    $secondToken = $workspace->fresh()->invitation_token;

    expect($secondToken)->not->toBeNull()->not->toBe($firstToken);

    $component->call('disableInvitationLink')->assertSee('The invitation link is disabled.');

    expect($workspace->fresh()->invitation_token)->toBeNull();
});

test('owners approve or reject join requests', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $ada = User::factory()->create(['name' => 'Ada Lovelace']);
    $alan = User::factory()->create(['name' => 'Alan Turing']);
    $adaRequest = $workspace->joinRequests()->create(['user_id' => $ada->id]);
    $alanRequest = $workspace->joinRequests()->create(['user_id' => $alan->id]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSeeInOrder(['Join requests', 'Ada Lovelace', 'Alan Turing'])
        ->call('approve', $adaRequest->id)
        ->call('reject', $alanRequest->id)
        ->assertDontSee('Join requests');

    expect($workspace->roleOf($ada))->toBe(WorkspaceRole::Member)
        ->and($workspace->hasMember($alan))->toBeFalse()
        ->and($workspace->joinRequests()->count())->toBe(0);
});

test('a join request of another workspace cannot be approved', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $otherRequest = Workspace::factory()->create()->joinRequests()->create(['user_id' => User::factory()->create()->id]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('approve', $otherRequest->id)
        ->assertNotFound();

    expect($otherRequest->fresh())->not->toBeNull();
});

test('owners change roles and remove members', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $member = User::factory()->create();
    $leaver = User::factory()->create();
    $workspace->members()->attach([$member->id, $leaver->id], ['role' => WorkspaceRole::Member]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('updateRole', $member->id, 'owner')
        ->assertHasNoErrors()
        ->call('removeMember', $leaver->id);

    expect($workspace->roleOf($member))->toBe(WorkspaceRole::Owner)
        ->and($workspace->hasMember($leaver))->toBeFalse();
});

test('an unknown role is rejected', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $member = User::factory()->create();
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('updateRole', $member->id, 'administrator')
        ->assertHasErrors(['role']);

    expect($workspace->roleOf($member))->toBe(WorkspaceRole::Member);
});

test('the last owner cannot be demoted, removed or leave', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $otherOwner = User::factory()->create();
    $workspace->members()->attach($otherOwner, ['role' => WorkspaceRole::Owner]);
    $this->actingAs($otherOwner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('removeMember', $owner->id)
        ->assertHasNoErrors();

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertSee('Make another member an owner before leaving.')
        ->call('leave')
        ->assertForbidden();

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('removeMember', $otherOwner->id)
        ->assertForbidden();

    $this->actingAs(User::factory()->admin()->create());

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->call('updateRole', $otherOwner->id, 'member')
        ->assertHasErrors(['members'])
        ->call('removeMember', $otherOwner->id)
        ->assertHasErrors(['members']);

    expect($workspace->roleOf($otherOwner))->toBe(WorkspaceRole::Owner);
});

test('members can leave the workspace', function () {
    [$workspace] = workspaceWithOwner();
    $member = User::factory()->create();
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);
    $this->actingAs($member);

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->call('leave')
        ->assertRedirect(route('workspaces.index'));

    expect($workspace->hasMember($member))->toBeFalse();
});

test('owners can delete the workspace', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $workspace->joinRequests()->create(['user_id' => User::factory()->create()->id]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->call('delete')
        ->assertRedirect(route('workspaces.index'));

    expect(Workspace::find($workspace->id))->toBeNull();
});

test('a personal workspace has no settings page and no settings button', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->get(route('workspaces.settings', $user->personalWorkspace))->assertForbidden();
    $this->get(route('workspaces.settings.members', $user->personalWorkspace))->assertForbidden();

    $this->get(route('workspaces.show', $user->personalWorkspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('Only for you')
        ->assertDontSee(['Settings', '1 member']);
});

test('a personal workspace cannot be renamed, shared, left or deleted', function () {
    $user = User::factory()->create();

    foreach (['update', 'delete', 'leave', 'requestToJoin'] as $ability) {
        expect($user->can($ability, $user->personalWorkspace))->toBeFalse();
    }
});

test('the workspace page has breadcrumbs back to the workspaces', function () {
    [$workspace, $owner] = workspaceWithOwner();

    $this->actingAs($owner)->get(route('workspaces.show', $workspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee('href="'.route('workspaces.index').'"', escape: false)
        ->assertSeeInOrder(['Workspaces', 'Campus Screens', 'Campus Screens']);
});

test('the settings button is shown on shared workspaces', function () {
    [$workspace, $owner] = workspaceWithOwner();

    $this->actingAs($owner)->get(route('workspaces.show', $workspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee(['Settings', '1 member']);
});

test('renaming to the name of another of my workspaces warns but is allowed', function () {
    [$workspace, $owner] = workspaceWithOwner();
    Workspace::factory()->withMember($owner)->create(['name' => 'Library Displays']);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertDontSee('You are already a member of a workspace named')
        ->set('name', 'library displays')
        ->assertSee('You are already a member of a workspace named library displays.')
        ->call('rename')
        ->assertHasNoErrors();

    expect($workspace->fresh()->name)->toBe('library displays');
});

test('the settings are split into general and members pages', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $this->actingAs($owner);

    $this->get(route('workspaces.settings', $workspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee(['Details', 'Danger zone', 'Delete the workspace'])
        ->assertDontSee('Invitation link')
        ->assertSee('href="'.route('workspaces.settings.members', $workspace).'"', escape: false);

    $this->get(route('workspaces.settings.members', $workspace), ['Accept-Language' => 'en'])
        ->assertOk()
        ->assertSee(['Invitation link', 'Olivia Owner'])
        ->assertDontSee(['Danger zone', 'Join requests'])
        ->assertSeeInOrder(['Settings', 'Members', 'Settings of Campus Screens']);
});

test('pending join requests are counted on the settings button and in the settings navigation', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $member = User::factory()->create();
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);
    $workspace->joinRequests()->create(['user_id' => User::factory()->create()->id]);
    $workspace->joinRequests()->create(['user_id' => User::factory()->create()->id]);

    $this->actingAs($owner);

    Livewire::test('pages::workspaces.show', ['workspace' => $workspace])
        ->assertSeeHtml('href="'.route('workspaces.settings.members', $workspace).'"')
        ->assertSeeHtml('aria-label="Settings, 2 pending join requests"');

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertSeeHtmlInOrder(['href="'.route('workspaces.settings.members', $workspace).'"', 'Members', '2']);

    $this->actingAs($member);

    Livewire::test('pages::workspaces.show', ['workspace' => $workspace])
        ->assertSeeHtml('href="'.route('workspaces.settings', $workspace).'"')
        ->assertDontSeeHtml('pending join request');
});

test('generating a new invitation link asks for confirmation first', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $workspace->enableInvitationLink();
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSeeHtml('data-modal="regenerate-invitation-link"')
        ->assertSeeInOrder(['Generate a new link?', 'The current link will stop working']);
});

test('the leave and delete confirmations have a heading naming the workspace', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $workspace->members()->attach(User::factory()->create(), ['role' => WorkspaceRole::Owner]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.general', ['workspace' => $workspace])
        ->assertSeeInOrder(['Leave Campus Screens?', 'You will need a new invitation to come back.'])
        ->assertSeeInOrder(['Delete Campus Screens?', 'Everything in it will be deleted for all its members.']);
});

test('owners and administrators see the email of members, members do not', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $member = User::factory()->withGitHub()->create(['name' => 'Mia Member', 'email' => 'mia@example.ch']);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);

    foreach ([$owner, User::factory()->admin()->create()] as $viewer) {
        $this->actingAs($viewer);

        Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
            ->assertSeeInOrder(['Mia Member', 'mia@example.ch'])
            ->assertDontSee(['Signs in with', 'GitHub']);
    }

    $this->actingAs($member);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSee('Mia Member')
        ->assertDontSee(['mia@example.ch', 'GitHub']);
});

test('join requests show the email of the person asking, not how they sign in', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $workspace->joinRequests()->create([
        'user_id' => User::factory()->withGitHub()->create(['name' => 'Ada Lovelace', 'email' => 'ada@example.ch'])->id,
    ]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSeeInOrder(['Ada Lovelace', 'ada@example.ch'])
        ->assertDontSee('GitHub');
});

test('removing a member asks for confirmation first', function () {
    [$workspace, $owner] = workspaceWithOwner();
    $member = User::factory()->create(['name' => 'Mia Member']);
    $workspace->members()->attach($member, ['role' => WorkspaceRole::Member]);
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSeeHtml('data-modal="remove-member-'.$member->id.'"')
        ->assertSeeInOrder(['Remove Mia Member?', 'They will lose access to this workspace'])
        ->assertDontSeeHtml('data-modal="remove-member-'.$owner->id.'"')
        ->call('removeMember', $member->id)
        ->assertDispatched('modal-close', name: 'remove-member-'.$member->id);

    expect($workspace->hasMember($member))->toBeFalse();
});
