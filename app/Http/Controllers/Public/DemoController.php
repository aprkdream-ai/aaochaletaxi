<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Middleware\DemoReadOnly;
use App\Services\DemoDataService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/** Public live demo: one click opens the demo operator's panel or driver app in read-only mode. */
class DemoController extends Controller
{
    public function show(DemoDataService $demo): View|RedirectResponse
    {
        // Without demo data old links (posts, messages) lead to the video instead of a dead page.
        return $demo->available() ? view('public.demo') : $this->toVideo();
    }

    public function start(Request $request, DemoDataService $demo, string $role): RedirectResponse
    {
        $inDemo = (bool) $request->session()->get(DemoReadOnly::SESSION_KEY);
        if ($request->user() && ! $inDemo) {
            return redirect()->route($request->user()->homeRoute())->with('info', __('You are already logged in to your own account. Log out first to open the demo.'));
        }

        $user = $demo->user($role);
        if (! $user) {
            return $this->toVideo();
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(DemoReadOnly::SESSION_KEY, true);

        return redirect()->route($user->homeRoute());
    }

    private function toVideo(): RedirectResponse
    {
        return redirect()->to(route('home').'#video');
    }
}
