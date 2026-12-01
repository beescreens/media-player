<?php

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

test('every table has a header row before its rows', function () {
    $tablesWithoutHeader = collect(File::allFiles(resource_path('views')))
        ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php'))
        ->flatMap(function (SplFileInfo $file): array {
            preg_match_all('/<flux:table[\s>].*?<\/flux:table>/s', File::get($file->getPathname()), $tables);

            return collect($tables[0])
                ->reject(fn (string $table): bool => preg_match('/<flux:table\.columns[\s>].*<flux:table\.rows[\s>]/s', $table) === 1)
                ->map(fn (): string => str($file->getPathname())->after(base_path().'/')->toString())
                ->all();
        })
        ->values()
        ->all();

    expect($tablesWithoutHeader)->toBe([], 'Start every <flux:table> with <flux:table.columns> so each column has a header.');
});

test('the members table has a header for each column', function () {
    $owner = User::factory()->create();
    $workspace = Workspace::factory()->withOwner($owner)->create();
    $this->actingAs($owner);

    Livewire::test('pages::workspaces.settings.members', ['workspace' => $workspace])
        ->assertSeeInOrder(['Name', 'Role', 'Actions', $owner->displayName()])
        ->assertDontSeeHtml('sr-only');
});
