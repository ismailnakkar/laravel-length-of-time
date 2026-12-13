# laravel-length-of-time

A length of time a person reads ("The code expires in :time.", "Try again in :time."), in Carbon's words in the reader's
language: its two largest units joined ("1 hour and 30 minutes", "1 heure et 30 minutes", "ساعة و 30 دقيقة"), with
each language's plurals, Arabic's dual included. A life is never said longer than it is, a wait never shorter, and the
time left to a date never more than is left. Pure logic over Carbon: no service provider, config, routes, storage or
translations of its own.

Stable: from 1.0 it grows only by addition. Every output below is a promise, pinned by a test in English, French,
Spanish and Arabic: a change to one is a major release. The words are Carbon's, so a Carbon release that rewords a unit
rewords it here too.

## Install

Needs PHP 8.4+ and Carbon 3.11+.

```bash
composer require ismailnakkar/laravel-length-of-time
```

## The rule

`LengthOfTime\LengthOfTime`, three static methods, each giving a string to put in the sentence as `:time`:

| Method                                                                               | For                                          | Rounding                                |
|--------------------------------------------------------------------------------------|----------------------------------------------|-----------------------------------------|
| `life(CarbonInterval $length, ?string $locale = null)`                               | a life: expires in, valid for                | the units after the two largest cut off |
| `wait(CarbonInterval $length, ?string $locale = null)`                               | a wait: try again in, resend in              | rounded up at the second unit           |
| `until(CarbonInterface $end, ?CarbonInterface $from = null, ?string $locale = null)` | the time left to a date, from now or `$from` | the units after the two largest cut off |

| Length          | `life()`                  | `wait()`                  |
|-----------------|---------------------------|---------------------------|
| 59.2 seconds    | 59 seconds                | 1 minute                  |
| 61 seconds      | 1 minute and 1 second     | 1 minute and 1 second     |
| 3,661 seconds   | 1 hour and 1 minute       | 1 hour and 2 minutes      |
| 86,399 seconds  | 23 hours and 59 minutes   | 1 day                     |
| 20 days         | 20 days                   | 20 days                   |
| 400 days        | 400 days                  | 400 days                  |
| 0, or negative  | 0 seconds                 | 0 seconds                 |

- **Two units side by side.** The second unit is the one right after the largest, even when it is zero: 7,230 seconds
  (2 hours and 30 seconds) is "2 hours" as a life and "2 hours and 1 minute" as a wait, never "2 hours and 30 seconds";
  1 month, 0 days and 5 hours left is "1 month".
- **Days at most.** `life()` and `wait()` say a length in days, hours, minutes and seconds, so it stays exact: "20 days",
  never "2 weeks and 6 days"; "30 days", never Carbon's 4-week "1 month and 2 days"; "400 days", never a year. The
  interval may be built in any fixed units (`CarbonInterval::weeks(3)` is "21 days", `hours(30)->minutes(90)` is read
  by its total); one holding years or months throws an `InvalidArgumentException`, as those have no fixed size: say the
  time left to a date with `until()`. The rounding is the package's own: Carbon's `CEIL` rounds through the calendar of
  1 January 2000 and would say a 40-day wait as "42 days".
- **Calendar months for a date.** `until()` takes Carbon's calendar difference, in years, months, days, hours, minutes
  and seconds (never weeks): 1 February to 2 March 2027 is "1 month and 1 day", 1 to 30 January "29 days". A month is
  counted only once its day of the month comes round, so 31 January to 1 March 2027 is "29 days", never "1 month".
  Both dates are read in UTC, so a day is always 24 hours: noon to noon across a clock change forward is "23 hours".
  The dates passed are left as they are. An end already reached, or less than a second away, is "0 seconds".
- **The reader's language.** With no `$locale`, Carbon's current locale. In Laravel that is the app's: Carbon's own
  service provider, discovered with `nesbot/carbon`, follows `App::setLocale()`, so a notification sent with a
  `preferredLocale()` reads in the member's language. A regional locale reads its language (`fr_CA` is French). A
  locale Carbon has no words for reads in Carbon's fallback locale (in Laravel, `app.fallback_locale`), else English,
  never Carbon's bare unit keys.

## Use

```php
use Carbon\CarbonInterval;
use LengthOfTime\LengthOfTime;

__('The code expires in :time.', ['time' => LengthOfTime::life(CarbonInterval::minutes(15))]);
__('Try again in :time.', ['time' => LengthOfTime::wait(CarbonInterval::seconds($limiter->availableIn($key)))]);
__('Your plan ends in :time.', ['time' => LengthOfTime::until($subscription->ends_at)]);
```

Never a translation key per unit (`:count minute|:count minutes`), a unit picked by hand or a `forHumans()` call of
one's own. A point in time is a date formatter's, "ago" `diffForHumans()`'s, a counted noun that is no length of time
("every :count days") a plural key.

## Upgrading

### From 1.0

Nothing to change. 1.0.1 makes the second unit the one right after the largest, as this README always said, where
1.0.0 skipped a zero unit and said a smaller one. Only a length whose unit after the largest is zero, with something
below it, reads differently: 7,230 seconds was "2 hours and 30 seconds" as a life and a wait, and is now "2 hours" and
"2 hours and 1 minute"; 3,601 seconds was "1 hour and 1 second", now "1 hour" and "1 hour and 1 minute"; `until()` with
1 month, 0 days and 5 hours left was "1 month and 5 hours", now "1 month". Every output in [the rule](#the-rule)'s
table reads as before. Update a test that pins one of the changed words, and require `^1.0.1` where yours rely on it.

## Licence

MIT.
