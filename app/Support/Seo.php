<?php

namespace App\Support;

/** Public addresses for search engines: English at the plain URL, Hindi at ?lang=hi. */
class Seo
{
    public static function url(string $url, ?string $locale = null): string
    {
        if (! parse_url($url, PHP_URL_PATH)) {
            $url .= '/';
        }

        return ($locale ?? app()->getLocale()) === 'hi' ? $url.(str_contains($url, '?') ? '&' : '?').'lang=hi' : $url;
    }

    /** Link to a public page in the language being read, so crawlers find the Hindi pages through normal links. */
    public static function route(string $name, mixed $parameters = []): string
    {
        return self::url(route($name, $parameters));
    }

    /** "Who runs this site", referred to by @id from the other structured data. */
    public static function organization(): array
    {
        return ['@id' => self::url(route('home'), 'en').'#organization'];
    }

    /** The product, with the real price range of the active plans. */
    public static function software(?array $prices = null, array $extra = []): array
    {
        return array_filter($extra + [
            '@context' => 'https://schema.org', '@type' => 'SoftwareApplication', '@id' => self::url(route('home'), 'en').'#software',
            'name' => 'AaoChaleTaxi', 'url' => self::url(route('home')), 'image' => asset('og-image.png'),
            'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web, Android', 'inLanguage' => ['en-IN', 'hi-IN'],
            'description' => __('Manage taxi bookings, drivers, vehicles, GST invoices and fleet expenses with AaoChaleTaxi. Easy taxi and fleet management software for Indian operators.'),
            'publisher' => self::organization(),
            'offers' => $prices ? ['@type' => 'AggregateOffer', 'priceCurrency' => 'INR', 'lowPrice' => min($prices), 'highPrice' => max($prices), 'offerCount' => count($prices), 'url' => self::route('partner')] : null,
        ]);
    }
}
