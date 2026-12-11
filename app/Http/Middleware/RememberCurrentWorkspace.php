<?php

namespace App\Http\Middleware;

use App\Models\Slideshow;
use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RememberCurrentWorkspace
{
    /**
     * Make the workspace of the page, or of its slideshow, the signed-in user's
     * current one, so the account menu always matches the page.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $slideshow = $request->route('slideshow');
        $workspace = $slideshow instanceof Slideshow ? $slideshow->workspace : $request->route('workspace');

        if ($workspace instanceof Workspace) {
            $request->user()?->switchToWorkspace($workspace);
        }

        return $next($request);
    }
}
