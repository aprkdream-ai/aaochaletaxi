<?php

namespace App\Support;

/** Option lists for company contracts (values are stored; labels translated). */
class ContractOptions
{
    /** Text printed on bills: the PDF font has no Hindi letters. */
    public const LATIN = 'not_regex:/[\x{0900}-\x{0DFF}]/u';

    public static function rateTypes(): array
    {
        return ['monthly' => __('Fixed per month'), 'day' => __('Per day'), 'hour' => __('Per hour (machine)'), 'km' => __('Per km'), 'ton' => __('Per ton'), 'trip' => __('Per trip')];
    }

    public static function gstModes(): array
    {
        return ['charge' => __('I add GST on the bill'), 'reverse' => __('Company pays GST itself (reverse charge)'), 'none' => __('No GST')];
    }

    public static function statuses(): array
    {
        return ['worked' => __('Worked'), 'idle' => __('Stood idle'), 'breakdown' => __('Broken down')];
    }

    public static function rate(string $rate, string $type): string
    {
        $unit = ['monthly' => __('month'), 'day' => __('day'), 'hour' => __('hour'), 'km' => 'km', 'ton' => __('ton'), 'trip' => __('trip')][$type] ?? '';

        return Money::format($rate, fmod((float) $rate, 1) === 0.0 ? 0 : 2).' / '.$unit;
    }

    /** 12.50 → 12.5, 1240.00 → 1,240 */
    public static function num(string|int|float|null $n): string
    {
        $n = number_format((float) $n, 2, '.', ',');

        return rtrim(rtrim($n, '0'), '.');
    }
}
