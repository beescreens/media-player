<?php

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

test('every modal is built with the shared modal component', function () {
    $sharedModal = resource_path('views/components/modal.blade.php');

    $filesUsingFluxModal = collect(File::allFiles(resource_path('views')))
        ->filter(fn (SplFileInfo $file): bool => str_ends_with($file->getFilename(), '.blade.php'))
        ->reject(fn (SplFileInfo $file): bool => $file->getPathname() === $sharedModal)
        ->filter(fn (SplFileInfo $file): bool => preg_match('/<flux:modal(\s|>)/', File::get($file->getPathname())) === 1)
        ->map(fn (SplFileInfo $file): string => str($file->getPathname())->after(base_path().'/')->toString())
        ->values()
        ->all();

    expect($filesUsingFluxModal)->toBe([], 'Use <x-modal> instead of <flux:modal> so every modal has a heading, a description and its actions in the same place.');
});

test('the shared modal shows a heading, a description, the content and the actions after cancel', function () {
    $html = Blade::render(<<<'BLADE'
        <x-modal name="example" heading="Delete Campus Screens?" description="This cannot be undone." submit="delete">
            <p>Content</p>

            <x-slot:actions>
                <button type="submit">Delete</button>
            </x-slot:actions>
        </x-modal>
        BLADE);

    expect($html)
        ->toContain('data-modal="example"', 'wire:submit="delete"')
        ->and(strip_tags($html))->toMatch('/Delete Campus Screens\?.*This cannot be undone\..*Content.*Cancel.*Delete/s');
});
