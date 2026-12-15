/**
 * date: one day, value `YYYY-MM-DD` or `YYYY-MM-DDTHH:mm` with `time`
 * week: one ISO calendar week, value `YYYY-Www`
 * time: a time of day, value `HH:mm`
 *
 * The values are the formats of the native inputs date, datetime-local, week and time.
 * A range joins start and end with a slash like ISO 8601 intervals, e.g. `2026-12-01/2026-12-07`,
 * or uses two inputs inside the root node, the first for the start, the second for the end.
 */
export type DatepickerType = 'date' | 'week' | 'time';

export interface DatepickerMessages
{
    previous: string;
    next: string;
    chooseMonth: string;
    today: string;
    thisWeek: string;
    now: string;
    clear: string;
    /** Header of the week number column */
    weekShort: string;
    hours: string;
    minutes: string;
    /** Labels of the ends of a range with time */
    start: string;
    end: string;
    /** Marks an overnight end on the next day, e.g. 22:00 – 06:00 +1 */
    nextDay: string;
    /** Text of a selected week in the input */
    week(week: number, year: number): string;
}

export interface DatepickerOptions
{
    /** Default: inferred from the type of the native input, otherwise date */
    type?: DatepickerType;
    /** Pick a time as well, only for type date */
    time: boolean;
    /** Pick a start and an end */
    range: boolean;
    /**
     * Only for a time range: the end may lie before the start, it is on the next day then.
     * min and max may wrap midnight as well, e.g. min 22:00 and max 06:00
     */
    overnight: boolean;
    minuteStep: number;
    /** Time used when a day is picked before a time */
    defaultTime: string;
    /** Earliest value in the value format, default: min attribute of the native input */
    min?: string;
    /** Latest value in the value format, default: max attribute of the native input */
    max?: string;
    /** Return true to make a day unselectable */
    disabledDate?(date: Date): boolean;
    /** 0 = Sunday, 1 = Monday, default: from the locale. Weeks always start on Monday */
    firstDayOfWeek?: number;
    /** Default: true for week */
    weekNumbers?: boolean;
    /** Default: lang of the document, otherwise the browser language */
    locale?: string;
    /** Default: placeholder attribute of the native input */
    placeholder?: string;
    clearable: boolean;
    /** Close as soon as the value is complete */
    closeOnSelect: boolean;
    /** Show the calendar always in place of the input and the popup */
    inline: boolean;
    messages: DatepickerMessages;
}

export type DatepickerOptionsInput = Partial<Omit<DatepickerOptions, 'messages'>> & { messages?: Partial<DatepickerMessages> };

export type DatepickerEvent = 'init' | 'reInit' | 'destroy' | 'open' | 'close' | 'change';

export type DatepickerEventHandler = (api: DatepickerApi, event: DatepickerEvent, payload?: any) => void;

export interface DatepickerApi
{
    on(event: DatepickerEvent, handler: DatepickerEventHandler): DatepickerApi;
    off(event: DatepickerEvent, handler: DatepickerEventHandler): DatepickerApi;
    open(): void;
    close(): void;
    toggle(): void;
    isOpen(): boolean;
    /** Value in the format of the type, empty string clears. A range also takes [start, end] */
    setValue(value: string | string[] | null): void;
    value(): string;
    /** Start and end of a range, empty strings for missing ends */
    range(): [string, string];
    /** Selected day or the start of a range, for weeks the Monday, for times null */
    date(): Date | null;
    /** End of a range */
    endDate(): Date | null;
    clear(): void;
    /** Sync with the native input, if its value was changed from outside without change event */
    refresh(): void;
    rootNode(): HTMLElement;
    /** The native input, for a range with two inputs the one of the start */
    inputNode(): HTMLInputElement;
    reInit(options?: DatepickerOptionsInput): void;
    destroy(): void;
}
