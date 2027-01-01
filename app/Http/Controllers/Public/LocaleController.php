<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LocaleController extends Controller
{
    public function __invoke(Request $request, string $locale): RedirectResponse
    {
        abort_unless(SetLocale::supported($locale), 404);
        SetLocale::remember($request, $locale);

        // Drop ?lang= from the previous page, otherwise it would switch the language straight back.
        $back = preg_replace(['/([?&])lang=[a-z]*&?/', '/[?&]$/'], ['$1', ''], url()->previous(route('home')));

        return redirect()->to($back);
    }
}
