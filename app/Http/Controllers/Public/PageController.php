<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use App\Support\Content;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('public.home', ['startingPrice' => $this->startingPrice(), 'prices' => $this->prices()]);
    }

    /** Software pages: route name => link text (footer and "More from AaoChaleTaxi"). */
    public static function solutions(): array
    {
        return [
            'solutions.taxi' => __('Taxi booking software'),
            'solutions.billing' => __('Taxi billing software'),
            'solutions.fleet' => __('Company fleet software'),
            'solutions.contract' => __('Vehicles on company contract'),
            'solutions.truck' => __('Truck and tipper management'),
            'solutions.jcb' => __('JCB and machine management'),
            'solutions.expense' => __('Vehicle expense management'),
            'solutions.drivers' => __('Driver management'),
            'solutions.driver' => __('Driver app'),
        ];
    }

    /** @return list<float> monthly prices of the plans on sale */
    private function prices(): array
    {
        return SubscriptionPlan::query()->active()->pluck('price_monthly')->map(fn ($p) => (float) $p)->filter()->values()->all();
    }

    private function startingPrice(): ?string
    {
        $min = SubscriptionPlan::query()->active()->min('price_monthly');

        return $min !== null ? Money::format($min, 0) : null;
    }

    public function about(): View
    {
        return view('public.about');
    }

    public function services(): View
    {
        return view('public.services');
    }

    public function partner(): View
    {
        return view('public.partner', ['plans' => SubscriptionPlan::query()->active()->get()]);
    }

    public function contact(): View
    {
        return view('public.contact');
    }

    public function app(): View
    {
        return view('public.app', ['apk' => self::apk()]);
    }

    /** Start URL of the Android app: straight to the right panel, or to login. */
    public function open(Request $request): RedirectResponse
    {
        // app=1 pre-ticks "Keep me logged in": people expect an app to remember them.
        return $request->user() ? redirect()->route($request->user()->homeRoute()) : redirect()->route('login', ['app' => 1]);
    }

    public function solution(string $page): View
    {
        return view('public.solution', ['page' => $page, 'c' => Content::get("solutions.$page"), 'startingPrice' => $this->startingPrice(), 'prices' => $this->prices()]);
    }

    /** @return array{url:string, size:string}|null null until the APK is published */
    public static function apk(): ?array
    {
        $file = public_path('downloads/aaochaletaxi.apk');

        return is_file($file) ? ['url' => asset('downloads/aaochaletaxi.apk'), 'size' => number_format(filesize($file) / 1048576, 1).' MB'] : null;
    }

    public function legal(string $page): View
    {
        return view('public.legal.'.$page);
    }
}
