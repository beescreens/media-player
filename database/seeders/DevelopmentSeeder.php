<?php

namespace Database\Seeders;

use App\Models\Slide;
use App\Models\Slideshow;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Fake data for local development, run by `composer setup`. These users cannot
 * sign in (they have no real edu-ID or GitHub account): sign in with your own
 * account, then manage them from the users page. Each user has a personal
 * workspace (created by the factory); a few shared workspaces are added, each
 * with a slideshow of one-colour images (one per visibility).
 */
class DevelopmentSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the database with development data.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The development seeder must not run in production.');
        }

        $this->call(DatabaseSeeder::class);

        User::factory()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        User::factory()->admin()->count(2)->create();
        User::factory()->count(25)->create();
        User::factory()->withGitHub()->count(10)->create();

        // A GitHub account sharing its email with an edu-ID account: they are separate users.
        User::factory()->withGitHub()->create(['name' => 'Test User', 'email' => 'test@example.com']);

        // Users whose name or email edu-ID did not release.
        User::factory()->create(['name' => null]);
        User::factory()->create(['name' => null, 'email' => null]);

        $this->seedWorkspaces();
        $this->seedSlideshows();
    }

    /**
     * Seed shared workspaces with owners, members and pending join requests.
     */
    private function seedWorkspaces(): void
    {
        $users = User::orderBy('id')->get();

        foreach (['BeeScreens Lab', 'Campus Screens', 'Library Displays'] as $index => $name) {
            $workspace = Workspace::factory()
                ->withOwner($users[$index])
                ->when($index === 0, fn ($factory) => $factory->withInvitationLink())
                ->create(['name' => $name]);

            foreach ($users->slice(3 + $index * 5, 5) as $member) {
                $workspace->members()->attach($member, ['role' => 'member']);
            }
        }

        $invitingWorkspace = Workspace::firstWhere('name', 'BeeScreens Lab');

        foreach ($users->slice(-4, 2) as $user) {
            $invitingWorkspace->joinRequests()->create(['user_id' => $user->id]);
        }
    }

    /**
     * Seed a slideshow in each shared workspace, one of each visibility.
     */
    private function seedSlideshows(): void
    {
        $visibilities = ['private', 'link', 'public'];

        Workspace::whereNull('personal_user_id')->orderBy('name')->get()->each(function (Workspace $workspace, int $index) use ($visibilities): void {
            $slideshow = Slideshow::factory()
                ->for($workspace)
                ->create(['name' => 'Welcome screens', 'visibility' => $visibilities[$index % 3]]);

            Slide::factory()
                ->for($slideshow)
                ->count(4)
                ->sequence(fn ($sequence): array => ['position' => $sequence->index])
                ->create();
        });
    }
}
