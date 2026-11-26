# Remove Folio and route Livewire pages directly

<!-- plan-id: 848f6163-e302-4806-a55e-284dcfae4b8b -->

- Date: 2026-11-25 16:26 UTC
- Agent: Claude Code
- Status: approved

## Initial request

> It seems Folio is a bit overkill/unnecessary in this context. If every page
> only has a few lines such as:
>
> ```php
>
> <pasted_content id="a607">
> <?php
>
> use function Laravel\Folio\name;
>
> name('home');
>
> ?>
>
> <x-layouts::app title="Home">
>     <livewire:home />
> </x-layouts::app>
> </pasted_content id="a607">
>
> ```
>
> to initialize a Livewire component, we don't gain much from the
> `routes/web.php` page.
>
> What do you think? Is removing Folio a good idea? Am I missing something?

## Discussion

**Comment on the plan:**

> [Re: "Do not restore the // comment in boost.json: it is invalid JSON and
> breaks Boost."] You can remove this from the plan. It was a mistake on my
> part.

## Final plan

<!-- final-plan -->

# Remove Folio and route Livewire pages directly

## Context

With Folio, each page is a short wrapper around one Livewire component. Livewire
4's `Route::livewire()` provides the URL, name, layout, parameters, model
binding and middleware in one line, and Folio and Livewire's `pages::` namespace
compete for `resources/views/pages`. Folio adds a dependency and a file per page
for little benefit, so it is removed. Its loss (URLs derived from file names)
matters mainly for sites with many static pages; `Route::view()` covers a few of
those.

All Folio changes are uncommitted, so the target is mostly the state of commit
`3266dc1`, except that the page title assertion in the test is kept and
`boost.json` remains valid JSON.

## Steps

1. **Unregister Folio first**, as the provider would break Artisan once the
   package is gone: `git restore bootstrap/providers.php` and delete
   `app/Providers/FolioServiceProvider.php` (check `git diff` first to confirm
   only Folio changes are there).
2. **Page**: delete `resources/views/pages/index.blade.php`, `git mv`
   `resources/views/components/⚡home.blade.php` back to
   `resources/views/pages/⚡home.blade.php`, and restore `#[Title('Home')]` and
   its import. The layout is unchanged.
3. **Route**: `git restore routes/web.php`, which brings back
   `Route::livewire('/', 'pages::home')->name('home')`.
4. **Package**: `composer remove laravel/folio`. Afterwards
   `git diff composer.json composer.lock` must be empty; if it is not, review
   before changing anything.
5. **Boost**: run `php artisan boost:update --no-discover --no-interaction` if
   Composer did not. Confirm that the `folio-routing` skill, its `boost.json`
   entry and the Folio section of `AGENTS.md` are gone; remove leftovers by
   hand.
6. **Tests**: in `tests/Feature/HomePageTest.php`, use `pages::home` again and
   keep the title assertion.
7. **Format**: `vendor/bin/pint --dirty --format agent`.

Plan archives in `docs/plans/` are kept, including the Folio one, as the record
of the decision. No commit unless requested.

## Verification

- `php artisan test --compact`
- `grep -ri folio` outside `vendor`, `node_modules`, `.git` and `docs/plans`
  finds only mentions unrelated to the package being installed
- `php artisan route:list --name=home` shows `/`
- `npm run build` succeeds
- Serve the app: `/` returns 200 with title, component and scripts; unknown URL
  returns 404; `/` also works with `route:cache` (cleared afterwards)
- `git diff HEAD --stat` shows only `boost.json`, the test and the plan archives

## Outcome

<!-- outcome -->

> Folio is gone, and the home page is a directly routed Livewire page again. I
> haven't clicked the button in a browser.
>
> ## What changed
>
> - **Page:** the component is back at
>   [⚡home.blade.php](resources/views/pages/⚡home.blade.php) and sets its own
>   title. [web.php](routes/web.php) routes it with
>   `Route::livewire('/', 'pages::home')->name('home')`.
> - **Removed:** the Folio package, its service provider, its page file, and its
>   Boost skill and guidelines. The Composer files match your last commit.
> - **New pages:** create them with `php artisan make:livewire pages::<name>`
>   and add a line to [web.php](routes/web.php). My earlier warning against
>   `pages::` no longer applies.
>
> ## What is left to commit
>
> - [boost.json](boost.json): the comment is removed.
> - [HomePageTest.php](tests/Feature/HomePageTest.php): it now also checks the
>   page title.
> - [docs/plans/](docs/plans/): archives of the plans to add and remove Folio,
>   kept as a record of the decision.
>
> ## What I checked
>
> - All 4 tests pass and `npm run build` succeeds.
> - On a local server, `/` returns 200 with the title, the component and the
>   Livewire and Flux scripts. Unknown URLs return 404. Both hold with and
>   without route caching.
> - No Folio mentions remain in the project outside the plan archives
>   (dependencies and generated files excluded).
>
> My first server check gave wrong results because it hit a test server I had
> left running on port 8765. I stopped that server and repeated the check on a
> fresh one. Your own `artisan dev` processes were left alone.
>
> Composer also reported an error in Folio's pre-uninstall event, but carried on
> and removed the package.
