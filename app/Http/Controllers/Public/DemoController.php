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
    public function show(DemoDataService $demo): View
    {
        return view('public.demo', ['available' => $demo->user('owner') !== null]);
    }

    public function start(Request $request, DemoDataService $demo, string $role): RedirectResponse
    {
        $inDemo = (bool) $request->session()->get(DemoReadOnly::SESSION_KEY);
        if ($request->user() && ! $inDemo) {
            return redirect()->route($request->user()->homeRoute())->with('info', __('You are already logged in to your own account. Log out first to open the demo.'));
        }

        $user = $demo->user($role);
        if (! $user) {
            return redirect()->route('demo')->with('warning', __('The live demo is being updated. Please watch the video or ask us for a call.'));
        }

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(DemoReadOnly::SESSION_KEY, true);

        return redirect()->route($user->homeRoute());
    }
}
