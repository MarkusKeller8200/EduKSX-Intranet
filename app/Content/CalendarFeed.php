<?php

namespace App\Content;

use App\Models\CalendarEvent;
use App\Support\Today;
use Illuminate\Support\Carbon;

/**
 * Termine für alle als iCalendar (RFC 5545) zum Abonnieren. Termine mit Zielgruppe und Beschreibungen fehlen bewusst:
 * Die Adresse gilt ohne Anmeldung.
 */
final class CalendarFeed
{
    public static function render(): string
    {
        $from = Carbon::parse(Today::date())->subMonths(3)->toDateString();
        $events = CalendarEvent::query()->whereJsonLength('audience', 0)->where('ends_on', '>=', $from)->orderBy('starts_on')->orderBy('id')->limit(2000)->get();
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//EduKSX//Intranet//DE', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:Schule', 'REFRESH-INTERVAL;VALUE=DURATION:PT4H', 'X-PUBLISHED-TTL:PT4H'];
        foreach ($events as $event) {
            array_push($lines, ...self::event($event));
        }

        return implode('', array_map(self::fold(...), [...$lines, 'END:VCALENDAR']));
    }

    /** @return list<string> */
    private static function event(CalendarEvent $event): array
    {
        $lines = ['BEGIN:VEVENT', "UID:{$event->id}@eduksx-intranet", 'DTSTAMP:'.self::utc($event->updated_at ?? now()), 'SUMMARY:'.self::escape($event->title)];
        if ($event->start_time === null) {
            // Ganztägig: Das Ende ist der Tag danach
            $lines[] = 'DTSTART;VALUE=DATE:'.str_replace('-', '', $event->starts_on);
            $lines[] = 'DTEND;VALUE=DATE:'.Carbon::parse($event->ends_on)->addDay()->format('Ymd');
        } else {
            $lines[] = 'DTSTART:'.self::utc(Carbon::parse("{$event->starts_on} {$event->start_time}", Today::ZONE));
            if ($event->end_time !== null || $event->ends_on !== $event->starts_on) {
                $lines[] = 'DTEND:'.self::utc(Carbon::parse("{$event->ends_on} ".($event->end_time ?? '23:59'), Today::ZONE));
            }
        }
        if ($event->place !== null) {
            $lines[] = 'LOCATION:'.self::escape($event->place);
        }

        return [...$lines, 'END:VEVENT'];
    }

    private static function utc(Carbon $time): string
    {
        return $time->copy()->utc()->format('Ymd\THis\Z');
    }

    private static function escape(string $text): string
    {
        return (string) preg_replace('/\R/u', '\n', addcslashes($text, '\\;,'));
    }

    /** Zeilen nach höchstens 75 Byte umbrechen, ohne Umlaute zu zerteilen. */
    private static function fold(string $line): string
    {
        $folded = '';
        while (strlen($line) > 74) {
            $part = mb_strcut($line, 0, 74);
            $folded .= $part."\r\n ";
            $line = substr($line, strlen($part));
        }

        return $folded.$line."\r\n";
    }
}
