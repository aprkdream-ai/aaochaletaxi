<?php

namespace App\Support;

use App\Models\Booking;
use App\Models\Tenant;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

/** UPI payment link and QR of the taxi business: the money goes straight to its own bank account. */
class Upi
{
    public const PATTERN = '/^[a-zA-Z0-9.\-_]{2,100}@[a-zA-Z][a-zA-Z0-9]{1,60}$/';

    public static function id(Tenant $tenant): ?string
    {
        $id = $tenant->settings['upi_id'] ?? null;

        return is_string($id) && preg_match(self::PATTERN, $id) ? $id : null;
    }

    /** upi://pay link that opens GPay / PhonePe / Paytm with the name and amount filled in. */
    public static function link(Tenant $tenant, ?string $amount = null, ?Booking $booking = null): ?string
    {
        if (! $id = self::id($tenant)) {
            return null;
        }

        return 'upi://pay?'.str_replace('%40', '@', http_build_query(array_filter([
            'pa' => $id, 'pn' => mb_substr($tenant->name, 0, 50), 'am' => $amount, 'cu' => 'INR', 'tn' => $booking?->booking_number,
        ]), '', '&', PHP_QUERY_RFC3986)); // some UPI apps do not read an encoded @
    }

    /** QR as an image source (data URI), made on the server so it needs no outside service. */
    public static function qr(string $link): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(320, 2), new SvgImageBackEnd)))->writeString($link);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
