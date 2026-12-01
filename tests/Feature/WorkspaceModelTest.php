<?php

use App\Enums\WorkspaceRole;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;

test('workspaces are identified by time-ordered UUIDs', function () {
    $first = Workspace::factory()->create();
    $second = Workspace::factory()->create();

    expect(Str::isUuid($first->id))->toBeTrue()
        ->and(Workspace::orderBy('id')->pluck('id')->take(-2)->all())->toBe([$first->id, $second->id]);
});

test('every user gets exactly one personal workspace, of which they are the only owner', function () {
    $user = User::factory()->create();

    $workspace = $user->ensurePersonalWorkspace();

    expect($user->ensurePersonalWorkspace()->is($workspace))->toBeTrue()
        ->and(Workspace::where('personal_user_id', $user->id)->count())->toBe(1)
        ->and($workspace->isPersonal())->toBeTrue()
        ->and($workspace->members()->pluck('users.id')->all())->toBe([$user->id])
        ->and($workspace->roleOf($user))->toBe(WorkspaceRole::Owner);
});

test('the personal workspace is named in the current language', function (string $locale, string $name) {
    app()->setLocale($locale);

    expect(User::factory()->create()->personalWorkspace->displayName())->toBe($name);
})->with([
    'English' => ['en', 'Personal workspace'],
    'French' => ['fr', 'Espace de travail personnel'],
]);

test('deleting a user deletes their personal workspace, memberships and join requests', function () {
    $user = User::factory()->create();
    $shared = Workspace::factory()->withMember($user)->create();
    $other = Workspace::factory()->withInvitationLink()->create();
    $other->joinRequests()->create(['user_id' => $user->id]);
    $personalWorkspaceId = $user->personalWorkspace->id;

    $user->delete();

    expect(Workspace::find($personalWorkspaceId))->toBeNull()
        ->and($shared->members()->count())->toBe(0)
        ->and($other->joinRequests()->count())->toBe(0);
});

test('the last owner is detected', function () {
    $owner = User::factory()->create();
    $otherOwner = User::factory()->create();
    $workspace = Workspace::factory()->withOwner($owner)->create();

    expect($workspace->isLastOwner($owner))->toBeTrue();

    $workspace->members()->attach($otherOwner, ['role' => WorkspaceRole::Owner]);

    expect($workspace->isLastOwner($owner))->toBeFalse();
});

test('enabling the invitation link again replaces the token', function () {
    $workspace = Workspace::factory()->create();

    $workspace->enableInvitationLink();
    $firstToken = $workspace->invitation_token;
    $workspace->enableInvitationLink();

    expect($firstToken)->toHaveLength(40)
        ->and($workspace->invitation_token)->not->toBe($firstToken);

    $workspace->disableInvitationLink();

    expect($workspace->fresh()->invitation_token)->toBeNull();
});

test('workspace names are stored without extra whitespace', function () {
    expect(Workspace::factory()->create(['name' => "  Campus \t  Screens  "])->fresh()->name)->toBe('Campus Screens');
});

test('the owner names leave out members and owners without a name', function () {
    $workspace = Workspace::factory()
        ->withOwner(User::factory()->create(['name' => 'Alan Turing']))
        ->withOwner(User::factory()->create(['name' => 'Ada Lovelace']))
        ->withOwner(User::factory()->create(['name' => null, 'email' => 'secret@example.ch']))
        ->withMember(User::factory()->create(['name' => 'Grace Hopper']))
        ->create();

    expect($workspace->ownerNames())->toBe(['Ada Lovelace', 'Alan Turing']);
});
