export interface Time
{
    hour: number;
    minute: number;
}

export function pad(value: number, length = 2): string
{
    return String(value).padStart(length, '0');
}

export function today(): Date
{
    const now = new Date();
    return new Date(now.getFullYear(), now.getMonth(), now.getDate());
}

export function createDate(year: number, month: number, day: number): Date | null
{
    const date = new Date(year, month - 1, day);
    // new Date() moves overflowing parts, e.g. 31.02. to 03.03.
    if (date.getFullYear() !== year || date.getMonth() !== month - 1 || date.getDate() !== day) {
        return null;
    }
    return date;
}

export function addDays(date: Date, days: number): Date
{
    return new Date(date.getFullYear(), date.getMonth(), date.getDate() + days);
}

/** Keeps the day inside the target month, e.g. 31.01. + 1 month = 28.02. */
export function addMonths(date: Date, months: number): Date
{
    const target = new Date(date.getFullYear(), date.getMonth() + months, 1);
    const lastDay = new Date(target.getFullYear(), target.getMonth() + 1, 0).getDate();
    return new Date(target.getFullYear(), target.getMonth(), Math.min(date.getDate(), lastDay));
}

export function startOfMonth(date: Date): Date
{
    return new Date(date.getFullYear(), date.getMonth(), 1);
}

export function startOfWeek(date: Date, firstDay: number): Date
{
    return addDays(date, -((date.getDay() - firstDay + 7) % 7));
}

export function isSameDay(a: Date | null, b: Date | null): boolean
{
    return !!a && !!b && a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
}

export function formatDate(date: Date): string
{
    return `${pad(date.getFullYear(), 4)}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

export function parseDate(value: string): Date | null
{
    const match = /^(\d{4})-(\d{2})-(\d{2})/.exec(value);
    return match ? createDate(+match[1], +match[2], +match[3]) : null;
}

export function formatTime(time: Time): string
{
    return `${pad(time.hour)}:${pad(time.minute)}`;
}

export function parseTime(value: string): Time | null
{
    const match = /(?:^|T)(\d{2}):(\d{2})/.exec(value);
    return match ? createTime(+match[1], +match[2]) : null;
}

export function createTime(hour: number, minute: number): Time | null
{
    if (!Number.isInteger(hour) || !Number.isInteger(minute) || hour < 0 || hour > 23 || minute < 0 || minute > 59) {
        return null;
    }
    return {hour, minute};
}

export function isoWeek(date: Date): {year: number, week: number}
{
    // The thursday decides to which year a week belongs
    const thursday = addDays(date, 3 - (date.getDay() + 6) % 7);
    // UTC is free of daylight saving gaps
    const dayOfYear = (Date.UTC(thursday.getFullYear(), thursday.getMonth(), thursday.getDate()) - Date.UTC(thursday.getFullYear(), 0, 1)) / 86400000;
    return {year: thursday.getFullYear(), week: 1 + Math.floor(dayOfYear / 7)};
}

/** Monday of the week */
export function fromIsoWeek(year: number, week: number): Date | null
{
    const monday = addDays(startOfWeek(new Date(year, 0, 4), 1), (week - 1) * 7);
    const check = isoWeek(monday);
    return check.year === year && check.week === week ? monday : null;
}

export function formatWeek(date: Date): string
{
    const {year, week} = isoWeek(date);
    return `${pad(year, 4)}-W${pad(week)}`;
}

export function parseWeek(value: string): Date | null
{
    const match = /^(\d{4})-W(\d{2})$/.exec(value);
    return match ? fromIsoWeek(+match[1], +match[2]) : null;
}
