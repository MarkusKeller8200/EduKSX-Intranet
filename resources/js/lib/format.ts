/** Datum JJJJ-MM-TT als TT.MM.JJJJ, ohne Umweg über Zeitzonen. */
export function day(value: string | null | undefined): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value ?? '');

    return match ? `${match[3]}.${match[2]}.${match[1]}` : (value ?? '');
}

export function plural(count: number, one: string, many: string): string {
    return `${count} ${count === 1 ? one : many}`;
}

/** Suche ohne Rücksicht auf Gross- und Kleinschreibung. */
export function matches(query: string, ...texts: (string | null)[]): boolean {
    const needle = query.trim().toLowerCase();

    return (
        needle === '' ||
        texts.some((text) => text?.toLowerCase().includes(needle))
    );
}

/** Zeitpunkt in Schweizer Zeit. */
export function dateTime(value: string): string {
    return new Intl.DateTimeFormat('de-CH', {
        dateStyle: 'short',
        timeStyle: 'short',
        timeZone: 'Europe/Zurich',
    }).format(new Date(value));
}

export function fileSize(bytes: number): string {
    const units = ['B', 'KB', 'MB', 'GB'];
    let size = bytes;
    let unit = 0;
    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }

    return `${size.toLocaleString('de-CH', { maximumFractionDigits: 1 })} ${units[unit]}`;
}

const WEEKDAYS = ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'];

/** «Mo 04.01.2027», ohne Umweg über Zeitzonen. */
export function weekday(value: string): string {
    return `${WEEKDAYS[new Date(`${value.slice(0, 10)}T00:00:00Z`).getUTCDay()]} ${day(value)}`;
}

/** Tag um Tage verschieben. */
export function addDays(value: string, days: number): string {
    const date = new Date(`${value}T00:00:00Z`);
    date.setUTCDate(date.getUTCDate() + days);

    return date.toISOString().slice(0, 10);
}

/** Uhrzeit «HH:MM» eines Zeitpunkts mit Zeitzone, in Schweizer Zeit. */
export function time(value: string): string {
    return new Intl.DateTimeFormat('de-CH', {
        hour: '2-digit',
        minute: '2-digit',
        timeZone: 'Europe/Zurich',
    }).format(new Date(value));
}

/** Tag JJJJ-MM-TT eines Zeitpunkts in Schweizer Zeit. */
export function dateOf(value: string): string {
    return new Intl.DateTimeFormat('sv-SE', {
        dateStyle: 'short',
        timeZone: 'Europe/Zurich',
    }).format(new Date(value));
}

/** «Mo 04.01.2027, 10:00–11:30» bzw. mit zwei Tagen. */
export function period(from: string, until: string): string {
    const start = `${weekday(dateOf(from))}, ${time(from)}`;

    return dateOf(from) === dateOf(until)
        ? `${start}–${time(until)}`
        : `${start} bis ${weekday(dateOf(until))}, ${time(until)}`;
}

/** Zeit eines Termins: «Mo 04.01.2027, 10:00–11:30 Uhr» oder mehrtägig. */
export function eventTime(event: {
    starts_on: string;
    ends_on: string;
    start_time: string | null;
    end_time: string | null;
}): string {
    const days =
        event.starts_on === event.ends_on
            ? weekday(event.starts_on)
            : `${weekday(event.starts_on)} bis ${weekday(event.ends_on)}`;
    const hours = [event.start_time, event.end_time].filter(Boolean).join('–');

    return hours ? `${days}, ${hours} Uhr` : days;
}
