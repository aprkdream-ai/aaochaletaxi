<?php

namespace App\Enums;

enum BookingType: string
{
    case Local = 'local';
    case OutstationOneway = 'outstation_oneway';
    case OutstationRound = 'outstation_round';
    case Airport = 'airport';
    case Railway = 'railway';
    case Hourly = 'hourly';
    case FullDay = 'full_day';
    case Corporate = 'corporate';

    public function label(?string $locale = null): string
    {
        return match ($this) {
            self::Local => __('Local taxi', [], $locale),
            self::OutstationOneway => __('Outstation one-way', [], $locale),
            self::OutstationRound => __('Outstation round trip', [], $locale),
            self::Airport => __('Airport pickup / drop', [], $locale),
            self::Railway => __('Railway station pickup / drop', [], $locale),
            self::Hourly => __('Hourly rental', [], $locale),
            self::FullDay => __('Full-day rental', [], $locale),
            self::Corporate => __('Corporate booking', [], $locale),
        };
    }

    public function isRental(): bool
    {
        return in_array($this, [self::Hourly, self::FullDay], true);
    }

    public function isOutstation(): bool
    {
        return in_array($this, [self::OutstationOneway, self::OutstationRound], true);
    }

    public function needsDrop(): bool
    {
        return ! $this->isRental();
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    }
}
