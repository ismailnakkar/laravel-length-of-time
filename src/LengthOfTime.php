<?php

declare(strict_types=1);

namespace LengthOfTime;

use Carbon\AbstractTranslator;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Carbon\CarbonInterval;
use InvalidArgumentException;
use RoundingMode;

/**
 * A length of time a person reads, in Carbon's words in their language: its two largest units joined ("1 hour and
 * 30 minutes", "1 heure et 30 minutes"), with each language's plurals, Arabic's dual included. Put in the sentence as
 * `:time`. A length counted in fixed units is said in days at most, so it stays exact ("30 days", never "4 weeks and
 * 2 days" or Carbon's 4-week month); the time left to a date counts calendar months and years.
 */
final class LengthOfTime
{
    /** How many units a length is said in. */
    private const int PARTS = 2;

    /** Carbon's own language, read when no fallback locale is set. */
    private const string FALLBACK_LOCALE = 'en';

    /**
     * The units a fixed length is said in, largest first, each in seconds, keyed by CarbonInterval's constructor
     * parameter: days at most.
     */
    private const array FIXED_UNITS = [
        'days'    => 86_400,
        'hours'   => 3_600,
        'minutes' => 60,
        'seconds' => 1,
    ];

    private function __construct() {}

    /**
     * A life (expires in, valid for): its largest unit and the one after it, the rest cut off, so it is never said
     * longer than it is.
     *
     * @param  string|null  $locale  Carbon's current locale when null (in Laravel, the app's).
     *
     * @throws InvalidArgumentException when the length holds years or months, which have no fixed size.
     */
    public static function life(CarbonInterval $length, ?string $locale = null): string
    {
        return self::say(self::largest(self::fixedUnits(self::seconds($length, RoundingMode::NegativeInfinity))), $locale);
    }

    /**
     * A wait (try again in, resend in): rounded up at the unit after its largest, so it is never said shorter than it
     * is.
     *
     * @param  string|null  $locale  Carbon's current locale when null (in Laravel, the app's).
     *
     * @throws InvalidArgumentException when the length holds years or months, which have no fixed size.
     */
    public static function wait(CarbonInterval $length, ?string $locale = null): string
    {
        $seconds = self::seconds($length, RoundingMode::PositiveInfinity);
        $units = array_keys(self::largest(self::fixedUnits($seconds)));

        // Rounding up at the second unit can carry into a larger one, but only onto its boundary: never a third unit.
        if (isset($units[self::PARTS - 1])) {
            $step = self::FIXED_UNITS[$units[self::PARTS - 1]];
            $seconds = (int)round($seconds / $step, 0, RoundingMode::PositiveInfinity) * $step;
        }

        return self::say(self::fixedUnits($seconds), $locale);
    }

    /**
     * The time left until a date, from now or from $from: the calendar difference (Carbon's, in UTC, so a day is always
     * 24 hours), its largest unit and the one after it, the rest cut off, so it is never said longer than is left. A
     * date already reached is "0 seconds".
     *
     * @param  string|null  $locale  Carbon's current locale when null (in Laravel, the app's).
     */
    public static function until(CarbonInterface $end, ?CarbonInterface $from = null, ?string $locale = null): string
    {
        $from = ($from ?? CarbonImmutable::now())->toImmutable()->utc();
        $end = $end->toImmutable()->utc();

        if ($end <= $from) {
            return self::say([], $locale);
        }

        $left = $from->diff($end);

        return self::say(self::largest([
            'years'   => $left->y,
            'months'  => $left->m,
            'days'    => $left->d,
            'hours'   => $left->h,
            'minutes' => $left->i,
            'seconds' => $left->s,
        ]), $locale);
    }

    /** A fixed length in whole seconds, rounded the given way; a negative length is 0. */
    private static function seconds(CarbonInterval $length, RoundingMode $rounding): int
    {
        if ($length->y !== 0 || $length->m !== 0) {
            throw new InvalidArgumentException(
                'A length with years or months has no fixed size: say the time left to a date with until().',
            );
        }

        return max(0, (int)round($length->totalSeconds, 0, $rounding));
    }

    /**
     * Whole seconds as days, hours, minutes and seconds.
     *
     * @return array<string, int>
     */
    private static function fixedUnits(int $seconds): array
    {
        $counts = [];

        foreach (self::FIXED_UNITS as $unit => $size) {
            $counts[$unit] = intdiv($seconds, $size);
            $seconds %= $size;
        }

        return $counts;
    }

    /**
     * The largest unit that is not zero and the one right after it, even when that one is zero ("2 hours", never
     * "2 hours and 30 seconds"); the rest cut off. None at all when every count is zero.
     *
     * @param  array<string, int>  $counts  Largest unit first.
     * @return array<string, int>
     */
    private static function largest(array $counts): array
    {
        foreach ($counts as $unit => $count) {
            if ($count !== 0) {
                break;
            }

            unset($counts[$unit]);
        }

        return array_slice($counts, 0, self::PARTS, true);
    }

    /**
     * Carbon's words for the counts; none at all is "0 seconds". A locale Carbon has no words for reads in Carbon's
     * fallback locale (in Laravel, the app's fallback), else English, never Carbon's bare keys ("day").
     *
     * @param  array<string, int>  $counts  Keyed by CarbonInterval's constructor parameters.
     */
    private static function say(array $counts, ?string $locale): string
    {
        $interval = new CarbonInterval(...$counts);

        // Not Carbon's locale($locale, $fallback): it adds the fallback's words to Carbon's shared translator again on
        // every call, so a long-running worker slows down and grows.
        $interval->locale($locale ?? CarbonInterval::getLocale());
        $translator = $interval->getLocalTranslator();

        if ($translator instanceof AbstractTranslator && $translator->getMessages() === []) {
            $interval->locale(CarbonInterval::getFallbackLocale() ?? self::FALLBACK_LOCALE);
        }

        // Weeks are skipped: Carbon would say 20 days as "2 weeks and 6 days".
        return $interval->forHumans(['parts' => self::PARTS, 'join' => true, 'skip' => ['week']]);
    }
}
