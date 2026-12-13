<?php

declare(strict_types=1);

namespace LengthOfTime\Tests;

use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterval;
use Carbon\Translator;
use InvalidArgumentException;
use LengthOfTime\LengthOfTime;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class LengthOfTimeTest extends TestCase
{
    protected function setUp(): void
    {
        CarbonInterval::setLocale('en');
    }

    protected function tearDown(): void
    {
        CarbonInterval::setLocale('en');
        CarbonInterval::getTranslator()->setFallbackLocales([]);
        CarbonImmutable::setTestNow();
    }

    /** @return iterable<string, array{int, string, string, string}> seconds, locale, life, wait; each row en, fr, es, ar */
    public static function fixedLengths(): iterable
    {
        $table = [
            1          => [['1 second', '1 second'], ['1 seconde', '1 seconde'], ['1 segundo', '1 segundo'], ['ثانية', 'ثانية']],
            2          => [['2 seconds', '2 seconds'], ['2 secondes', '2 secondes'], ['2 segundos', '2 segundos'], ['ثانيتين', 'ثانيتين']],
            59         => [['59 seconds', '59 seconds'], ['59 secondes', '59 secondes'], ['59 segundos', '59 segundos'], ['59 ثانية', '59 ثانية']],
            61         => [['1 minute and 1 second', '1 minute and 1 second'], ['1 minute et 1 seconde', '1 minute et 1 seconde'], ['1 minuto y 1 segundo', '1 minuto y 1 segundo'], ['دقيقة و ثانية', 'دقيقة و ثانية']],
            90         => [['1 minute and 30 seconds', '1 minute and 30 seconds'], ['1 minute et 30 secondes', '1 minute et 30 secondes'], ['1 minuto y 30 segundos', '1 minuto y 30 segundos'], ['دقيقة و 30 ثانية', 'دقيقة و 30 ثانية']],
            300        => [['5 minutes', '5 minutes'], ['5 minutes', '5 minutes'], ['5 minutos', '5 minutos'], ['5 دقائق', '5 دقائق']],
            3_600      => [['1 hour', '1 hour'], ['1 heure', '1 heure'], ['1 hora', '1 hora'], ['ساعة', 'ساعة']],
            3_601      => [['1 hour', '1 hour and 1 minute'], ['1 heure', '1 heure et 1 minute'], ['1 hora', '1 hora y 1 minuto'], ['ساعة', 'ساعة و دقيقة']],
            5_400      => [['1 hour and 30 minutes', '1 hour and 30 minutes'], ['1 heure et 30 minutes', '1 heure et 30 minutes'], ['1 hora y 30 minutos', '1 hora y 30 minutos'], ['ساعة و 30 دقيقة', 'ساعة و 30 دقيقة']],
            3_661      => [['1 hour and 1 minute', '1 hour and 2 minutes'], ['1 heure et 1 minute', '1 heure et 2 minutes'], ['1 hora y 1 minuto', '1 hora y 2 minutos'], ['ساعة و دقيقة', 'ساعة و دقيقتين']],
            7_230      => [['2 hours', '2 hours and 1 minute'], ['2 heures', '2 heures et 1 minute'], ['2 horas', '2 horas y 1 minuto'], ['ساعتين', 'ساعتين و دقيقة']],
            11_400     => [['3 hours and 10 minutes', '3 hours and 10 minutes'], ['3 heures et 10 minutes', '3 heures et 10 minutes'], ['3 horas y 10 minutos', '3 horas y 10 minutos'], ['3 ساعات و 10 دقائق', '3 ساعات و 10 دقائق']],
            36_000     => [['10 hours', '10 hours'], ['10 heures', '10 heures'], ['10 horas', '10 horas'], ['10 ساعات', '10 ساعات']],
            86_399     => [['23 hours and 59 minutes', '1 day'], ['23 heures et 59 minutes', '1 jour'], ['23 horas y 59 minutos', '1 día'], ['23 ساعة و 59 دقيقة', 'يوم']],
            86_400     => [['1 day', '1 day'], ['1 jour', '1 jour'], ['1 día', '1 día'], ['يوم', 'يوم']],
            86_460     => [['1 day', '1 day and 1 hour'], ['1 jour', '1 jour et 1 heure'], ['1 día', '1 día y 1 hora'], ['يوم', 'يوم و ساعة']],
            93_600     => [['1 day and 2 hours', '1 day and 2 hours'], ['1 jour et 2 heures', '1 jour et 2 heures'], ['1 día y 2 horas', '1 día y 2 horas'], ['يوم و ساعتين', 'يوم و ساعتين']],
            172_800    => [['2 days', '2 days'], ['2 jours', '2 jours'], ['2 días', '2 días'], ['يومين', 'يومين']],
            259_200    => [['3 days', '3 days'], ['3 jours', '3 jours'], ['3 días', '3 días'], ['3 أيام', '3 أيام']],
            1_728_000  => [['20 days', '20 days'], ['20 jours', '20 jours'], ['20 días', '20 días'], ['20 يوم', '20 يوم']],
            2_592_000  => [['30 days', '30 days'], ['30 jours', '30 jours'], ['30 días', '30 días'], ['30 يوم', '30 يوم']],
            34_560_000 => [['400 days', '400 days'], ['400 jours', '400 jours'], ['400 días', '400 días'], ['400 يوم', '400 يوم']],
        ];

        foreach ($table as $seconds => $byLocale) {
            foreach (['en', 'fr', 'es', 'ar'] as $index => $locale) {
                yield "{$seconds} s in {$locale}" => [$seconds, $locale, ...$byLocale[$index]];
            }
        }
    }

    #[DataProvider('fixedLengths')]
    public function test_a_fixed_length_is_said_in_two_units_at_most_and_days_at_most(int $seconds, string $locale, string $life, string $wait): void
    {
        $this->assertSame($life, LengthOfTime::life(CarbonInterval::seconds($seconds), $locale));
        $this->assertSame($wait, LengthOfTime::wait(CarbonInterval::seconds($seconds), $locale));
    }

    public function test_a_life_is_never_said_longer_and_a_wait_never_shorter_in_two_units_side_by_side_at_most(): void
    {
        // Every 7 s up to a little over two days, a spread up to 400 days, then the edges of each unit and lengths
        // whose unit after the largest is zero.
        $lengths = [...range(0, 180_000, 7), ...range(0, 34_560_000, 9_973), 59, 3_599, 3_601, 3_661, 7_230, 86_399, 86_401, 86_460, 172_799, 90_061];

        foreach ($lengths as $seconds) {
            $this->assertLessThanOrEqual($seconds, $this->said(LengthOfTime::life(CarbonInterval::seconds($seconds))), "life of {$seconds} s");
            $this->assertGreaterThanOrEqual($seconds, $this->said(LengthOfTime::wait(CarbonInterval::seconds($seconds))), "wait of {$seconds} s");
        }
    }

    public function test_the_time_left_is_never_said_as_more_than_is_left_nor_in_weeks(): void
    {
        foreach (['2027-01-28', '2027-01-29', '2027-01-30', '2027-01-31', '2028-02-29', '2027-12-31 23:59:59'] as $start) {
            $from = CarbonImmutable::parse($start);

            foreach ([1, 59, 3_661, 86_399, 2_419_200, 2_505_600, 2_592_000, 5_270_400, 31_536_000, 63_158_400] as $seconds) {
                $end = $from->addSeconds($seconds);
                $said = LengthOfTime::until($end, $from);
                $this->assertSame(1, preg_match('/^(\d+) (year|month|day|hour|minute|second)s?(?: and (\d+) (year|month|day|hour|minute|second)s?)?$/', $said, $match), $said);

                $reached = $from;
                foreach (array_chunk(array_slice($match, 1), 2) as [$count, $unit]) {
                    $reached = match ($unit) {
                        'year'  => $reached->addYearsNoOverflow((int)$count),
                        'month' => $reached->addMonthsNoOverflow((int)$count),
                        default => $reached->add($unit, (int)$count),
                    };
                }

                $this->assertLessThanOrEqual($end, $reached, "{$start} + {$seconds} s: {$said}");
            }
        }
    }

    public function test_a_life_is_cut_down_and_a_wait_rounded_up_to_whole_seconds(): void
    {
        $this->assertSame('59 seconds', LengthOfTime::life(CarbonInterval::make('59.2 seconds')));
        $this->assertSame('1 minute', LengthOfTime::wait(CarbonInterval::make('59.2 seconds')));
        $this->assertSame('0 seconds', LengthOfTime::life(CarbonInterval::make('0.2 seconds')));
        $this->assertSame('1 second', LengthOfTime::wait(CarbonInterval::make('0.2 seconds')));
    }

    public function test_any_fixed_units_are_read_by_their_total(): void
    {
        $this->assertSame('21 days', LengthOfTime::life(CarbonInterval::weeks(3)));
        $this->assertSame('1 day and 7 hours', LengthOfTime::life(CarbonInterval::hours(30)->minutes(90)));
        $this->assertSame('1 day and 8 hours', LengthOfTime::wait(CarbonInterval::hours(30)->minutes(90)));
    }

    /** Carbon's own CEIL rounds through 2000-01-01's calendar and would say this as "42 days". */
    public function test_a_wait_over_a_month_is_rounded_up_in_days(): void
    {
        $this->assertSame('40 days and 2 hours', LengthOfTime::wait(CarbonInterval::days(40)->hours(1)->seconds(1)));
    }

    public function test_a_zero_or_negative_length_is_zero(): void
    {
        $this->assertSame('0 seconds', LengthOfTime::life(CarbonInterval::seconds(0)));
        $this->assertSame('0 seconds', LengthOfTime::wait(CarbonInterval::seconds(0)));
        $this->assertSame('0 seconds', LengthOfTime::life(CarbonInterval::seconds(-90)));
        $this->assertSame('0 seconds', LengthOfTime::wait(CarbonInterval::make('-1 minute')));
        $this->assertSame('0 seconde', LengthOfTime::wait(CarbonInterval::seconds(0), 'fr'));
        $this->assertSame('0 segundos', LengthOfTime::wait(CarbonInterval::seconds(0), 'es'));
        $this->assertSame('0 ثانية', LengthOfTime::wait(CarbonInterval::seconds(0), 'ar'));
    }

    public function test_a_fixed_length_refuses_years(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LengthOfTime::life(CarbonInterval::years(1));
    }

    public function test_a_fixed_length_refuses_months(): void
    {
        $this->expectException(InvalidArgumentException::class);

        LengthOfTime::wait(CarbonInterval::months(1)->days(2));
    }

    /** @return iterable<string, array{string, string, string, string, string, string}> from, end, en, fr, es, ar */
    public static function datesAhead(): iterable
    {
        yield 'a month end into a short February' => ['2027-01-31', '2027-03-01', '29 days', '29 jours', '29 días', '29 يوم'];
        yield 'from the 30th' => ['2027-01-30', '2027-03-01', '30 days', '30 jours', '30 días', '30 يوم'];
        yield '29 days, never weeks' => ['2027-01-01', '2027-01-30', '29 days', '29 jours', '29 días', '29 يوم'];
        yield 'a calendar month and a day' => ['2027-02-01', '2027-03-02', '1 month and 1 day', '1 mois et 1 jour', '1 mes y 1 día', 'شهر و يوم'];
        yield 'a month and some days' => ['2027-01-15', '2027-03-01', '1 month and 14 days', '1 mois et 14 jours', '1 mes y 14 días', 'شهر و 14 يوم'];
        yield 'two months' => ['2027-01-15', '2027-03-15', '2 months', '2 mois', '2 meses', 'شهرين'];
        yield 'a month, no days, the hours cut off' => ['2027-01-15', '2027-02-15 05:00', '1 month', '1 mois', '1 mes', 'شهر'];
        yield 'days and hours' => ['2027-01-31', '2027-03-01 12:30', '29 days and 12 hours', '29 jours et 12 heures', '29 días y 12 horas', '29 يوم و 12 ساعة'];
        yield 'a year and a month, the days cut off' => ['2027-01-31', '2028-03-06', '1 year and 1 month', '1 an et 1 mois', '1 año y 1 mes', 'سنة و شهر'];
        yield 'under a second' => ['2027-01-31', '2027-01-31 00:00:00.5', '0 seconds', '0 seconde', '0 segundos', '0 ثانية'];
        yield 'reached' => ['2027-01-31', '2027-01-31', '0 seconds', '0 seconde', '0 segundos', '0 ثانية'];
        yield 'passed' => ['2027-01-31', '2027-01-01', '0 seconds', '0 seconde', '0 segundos', '0 ثانية'];
    }

    #[DataProvider('datesAhead')]
    public function test_the_time_left_to_a_date_counts_calendar_months_and_is_never_more_than_is_left(string $from, string $end, string ...$byLocale): void
    {
        foreach (['en', 'fr', 'es', 'ar'] as $index => $locale) {
            $this->assertSame($byLocale[$index], LengthOfTime::until(CarbonImmutable::parse($end), CarbonImmutable::parse($from), $locale), $locale);
        }
    }

    public function test_the_time_left_counts_from_now_by_default(): void
    {
        CarbonImmutable::setTestNow('2027-01-31 00:00');

        $this->assertSame('29 days', LengthOfTime::until(CarbonImmutable::parse('2027-03-01')));
    }

    public function test_the_time_left_is_counted_in_utc_so_a_day_is_24_hours_and_the_dates_are_left_alone(): void
    {
        // Paris moves its clocks forward on 28 March 2027: noon to noon is 23 hours.
        $from = Carbon::parse('2027-03-27 12:00', 'Europe/Paris');
        $end = Carbon::parse('2027-03-28 12:00', 'Europe/Paris');

        $this->assertSame('23 hours', LengthOfTime::until($end, $from));
        $this->assertSame('2027-03-27 12:00 Europe/Paris', $from->format('Y-m-d H:i e'));
        $this->assertSame('2027-03-28 12:00 Europe/Paris', $end->format('Y-m-d H:i e'));
    }

    public function test_no_locale_reads_carbons_current_locale(): void
    {
        CarbonInterval::setLocale('fr');

        $this->assertSame('1 heure et 2 minutes', LengthOfTime::wait(CarbonInterval::seconds(3_661)));
        $this->assertSame('1 heure et 1 minute', LengthOfTime::life(CarbonInterval::seconds(3_661)));
        $this->assertSame('29 jours', LengthOfTime::until(CarbonImmutable::parse('2027-03-01'), CarbonImmutable::parse('2027-01-31')));
    }

    public function test_a_given_locale_wins_over_carbons_current_locale(): void
    {
        CarbonInterval::setLocale('fr');

        $this->assertSame('2 días', LengthOfTime::life(CarbonInterval::days(2), 'es'));
    }

    public function test_a_regional_locale_reads_its_language(): void
    {
        $this->assertSame('2 jours', LengthOfTime::life(CarbonInterval::days(2), 'fr_CA'));
        $this->assertSame('يومين', LengthOfTime::life(CarbonInterval::days(2), 'ar_SA'));
    }

    public function test_a_locale_carbon_has_no_words_for_reads_english_never_bare_keys(): void
    {
        $this->assertSame('2 days and 1 hour', LengthOfTime::life(CarbonInterval::days(2)->hours(1), 'zz'));
    }

    public function test_a_locale_carbon_has_no_words_for_reads_carbons_fallback_locale_when_one_is_set(): void
    {
        CarbonInterval::setFallbackLocale('fr');

        $this->assertSame('2 jours et 1 heure', LengthOfTime::life(CarbonInterval::days(2)->hours(1), 'zz'));
    }

    /** Each change to them would pile up: a long-running worker would slow down and grow with every call. */
    public function test_a_given_locale_leaves_carbons_shared_translators_alone(): void
    {
        LengthOfTime::life(CarbonInterval::days(2), 'fr');
        LengthOfTime::life(CarbonInterval::days(2), 'zz');

        $this->assertSame([], Translator::get('fr')->getFallbackLocales());
        $this->assertSame([], Translator::get('zz')->getMessages());
    }

    /** Never the fallback locale's join word, which Carbon reads before the locale's own ("1日 and 1時間"). */
    public function test_a_given_locale_joins_its_units_in_its_own_words(): void
    {
        $this->assertSame('1日、1時間', LengthOfTime::life(CarbonInterval::days(1)->hours(1), 'ja'));
    }

    /** Laravel gives Carbon's current locale the app's fallback, whose join word Carbon would read first. */
    public function test_no_locale_says_the_same_words_as_carbons_current_locale_given(): void
    {
        CarbonInterval::setLocale('ja');
        CarbonInterval::setFallbackLocale('en');

        $this->assertSame('1日、1時間', LengthOfTime::life(CarbonInterval::days(1)->hours(1)));
    }

    /** An English length read back in seconds, once it is seen said in two units side by side at most. */
    private function said(string $length): int
    {
        $this->assertSame(1, preg_match('/^(\d+) (day|hour|minute|second)s?(?: and (\d+) (day|hour|minute|second)s?)?$/', $length, $match), $length);
        $size = ['day' => 86_400, 'hour' => 3_600, 'minute' => 60, 'second' => 1];
        $parts = array_chunk(array_slice($match, 1), 2);

        // The second unit, if any, is the one right after the first: never "2 hours and 30 seconds".
        $units = array_column($parts, 1);
        $order = array_keys($size);
        $this->assertSame(array_slice($order, (int)array_search($units[0], $order, true), count($units)), $units, $length);

        return array_sum(array_map(fn (array $part): int => (int)$part[0] * $size[$part[1]], $parts));
    }
}
