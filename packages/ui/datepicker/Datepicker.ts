import {
    addDays, addMonths, createDate, createTime, formatDate, formatTime, formatWeek, fromIsoWeek, isoWeek, isSameDay,
    pad, parseDate, parseTime, parseWeek, startOfMonth, startOfWeek, Time, today
} from "./dates";
import {
    DatepickerApi, DatepickerEvent, DatepickerEventHandler, DatepickerMessages, DatepickerOptions, DatepickerOptionsInput,
    DatepickerType
} from "./types";

const GAP = 4;
const VIEWPORT_MARGIN = 8;
const START = 0;
const END = 1;
/** Separates start and end in a value */
const RANGE_SEPARATOR = '/';
/** Separates start and end in the input: a dash with spaces, an en or em dash, "to" or "bis" */
const TYPED_RANGE_SEPARATOR = /\s+-\s+|\s*[–—]\s*|\s+(?:to|bis)\s+/i;

const defaultMessages: DatepickerMessages = {
    previous: 'Previous',
    next: 'Next',
    chooseMonth: 'Choose month and year',
    today: 'Today',
    thisWeek: 'This week',
    now: 'Now',
    clear: 'Clear',
    weekShort: 'Wk',
    hours: 'Hour',
    minutes: 'Min',
    start: 'Start',
    end: 'End',
    nextDay: '+1',
    week: (week, year) => `Week ${week}, ${year}`,
};

const defaultOptions: Omit<DatepickerOptions, 'messages'> = {
    time: false,
    range: false,
    minuteStep: 5,
    defaultTime: '00:00',
    clearable: false,
    closeOnSelect: true,
    inline: false,
    overnight: false,
};

let instanceCount = 0;

type View = 'days' | 'months' | 'years';
type DatePart = 'day' | 'month' | 'year';

interface State
{
    date: Date | null;
    time: Time | null;
}

export function Datepicker(root: HTMLElement, userOptions: DatepickerOptionsInput = {}): DatepickerApi
{
    const doc = root.ownerDocument;
    const win = doc.defaultView;
    const uid = `e-datepicker-${++instanceCount}`;
    const handlers = new Map<DatepickerEvent, Set<DatepickerEventHandler>>();

    /** One input, or two for start and end of a range */
    let natives: HTMLInputElement[] = [];
    let nativeTabIndexes: number[] = [];
    let options: DatepickerOptions;
    let cleanups: (() => void)[] = [];
    let destroyed = false;

    let type: DatepickerType;
    let range: boolean;
    /** A time range may end on the next day, e.g. 22:00 – 06:00 */
    let overnight: boolean;
    let withTime: boolean;
    let withCalendar: boolean;
    let withWeekNumbers: boolean;
    let firstDay: number;
    let dateFormat: Intl.DateTimeFormat;
    let monthFormat: Intl.DateTimeFormat;
    let monthShortFormat: Intl.DateTimeFormat;
    let weekdayFormat: Intl.DateTimeFormat;
    let dateOrder: DatePart[];
    let minDay = '';
    let maxDay = '';
    let minStamp = '';
    let maxStamp = '';

    let widget: HTMLElement;
    let control: HTMLElement;
    let input: HTMLInputElement;
    let clearButton: HTMLButtonElement;
    let popup: HTMLElement;
    let segmentButtons: HTMLButtonElement[] = [];
    let titleButton: HTMLButtonElement;
    let body: HTMLElement;
    let hourList: HTMLElement;
    let minuteList: HTMLElement;
    let nowButton: HTMLButtonElement;
    let resetButton: HTMLButtonElement;

    let opened = false;
    let view: View = 'days';
    /** Day which is shown and moved by the keyboard */
    let cursor = today();
    let cursorTime: Time = {hour: 0, minute: 0};
    /** Start and end, without range only the start is used */
    let states: State[] = [empty(), empty()];
    /** Which end the next day click sets */
    let active = START;
    /** Which end the time columns change */
    let timeActive = START;
    /** Day under the mouse, previews the range */
    let hoverDay: Date | null = null;
    /** The user typed into the input and did not commit yet */
    let dirty = false;
    let scrollTime: ScrollLogicalPosition | null = null;

    // ---- lifecycle

    function activate(): void
    {
        options = {
            ...defaultOptions,
            ...withoutUndefined(userOptions),
            messages: {...defaultMessages, ...withoutUndefined(userOptions.messages ?? {})},
        };
        range = options.range;

        natives = Array.from(root.querySelectorAll<HTMLInputElement>('input:not(.datepicker-input)')).slice(0, range ? 2 : 1);
        if (natives.length === 0) {
            throw new Error('Datepicker: The root node must contain an <input> element');
        }

        type = options.type ?? inferType();
        overnight = range && type === 'time' && options.overnight;
        withTime = type === 'time' || (type === 'date' && (options.time || natives[0].type === 'datetime-local'));
        withCalendar = type !== 'time';
        withWeekNumbers = options.weekNumbers ?? type === 'week';

        let locale = options.locale ?? (doc.documentElement.lang || win.navigator.language || 'en');
        try {
            dateFormat = new Intl.DateTimeFormat(locale, {day: '2-digit', month: '2-digit', year: 'numeric'});
        } catch {
            locale = 'en';
            dateFormat = new Intl.DateTimeFormat(locale, {day: '2-digit', month: '2-digit', year: 'numeric'});
        }
        monthFormat = new Intl.DateTimeFormat(locale, {month: 'long', year: 'numeric'});
        monthShortFormat = new Intl.DateTimeFormat(locale, {month: 'short'});
        weekdayFormat = new Intl.DateTimeFormat(locale, {weekday: 'short'});
        dateOrder = dateFormat.formatToParts(new Date(2000, 0, 2))
            .map((part) => part.type)
            .filter((part): part is DatePart => part === 'day' || part === 'month' || part === 'year');
        // ISO weeks start on Monday
        firstDay = type === 'week' ? 1 : (options.firstDayOfWeek ?? localeFirstDay(locale)) % 7;

        initBounds();
        buildDom();
        bindEvents();
        if (options.inline) {
            open();
        }
        refresh();
    }

    function deactivate(): void
    {
        close();
        opened = false;
        cleanups.forEach((cleanup) => cleanup());
        cleanups = [];
        widget.remove();
        segmentButtons = [];
        natives.forEach((native, i) => {
            native.removeAttribute('data-datepicker-native');
            native.removeAttribute('aria-hidden');
            native.tabIndex = nativeTabIndexes[i];
        });
    }

    function reInit(newOptions?: DatepickerOptionsInput): void
    {
        if (destroyed) {
            return;
        }
        deactivate();
        userOptions = {...userOptions, ...newOptions};
        activate();
        emit('reInit');
    }

    function destroy(): void
    {
        if (destroyed) {
            return;
        }
        deactivate();
        destroyed = true;
        emit('destroy');
        handlers.clear();
    }

    function inferType(): DatepickerType
    {
        const nativeType = natives[0].type;
        if (nativeType === 'week' || nativeType === 'time') {
            return nativeType;
        }
        return 'date';
    }

    function initBounds(): void
    {
        const min = options.min ?? natives[0].min ?? '';
        const max = options.max ?? natives[0].max ?? '';
        minDay = maxDay = minStamp = maxStamp = '';

        if (type === 'time') {
            minStamp = parseTime(min) ? min.slice(0, 5) : '';
            maxStamp = parseTime(max) ? max.slice(0, 5) : '';
        } else if (type === 'week') {
            const minWeek = parseWeek(min) ?? parseDate(min);
            const maxWeek = parseWeek(max) ?? parseDate(max);
            minDay = minWeek ? formatDate(startOfWeek(minWeek, 1)) : '';
            maxDay = maxWeek ? formatDate(addDays(startOfWeek(maxWeek, 1), 6)) : '';
        } else {
            minDay = parseDate(min) ? min.slice(0, 10) : '';
            maxDay = parseDate(max) ? max.slice(0, 10) : '';
            if (withTime) {
                minStamp = parseTime(min) ? min.slice(0, 16) : '';
                maxStamp = parseTime(max) ? max.slice(0, 16) : '';
            }
        }
    }

    // ---- dom

    function buildDom(): void
    {
        nativeTabIndexes = natives.map((native) => native.tabIndex);
        natives.forEach((native) => {
            native.tabIndex = -1;
            native.setAttribute('aria-hidden', 'true');
            native.setAttribute('data-datepicker-native', '');
        });

        widget = element('div', `datepicker-widget is-${type}`);
        widget.classList.toggle('has-time', withTime);
        widget.classList.toggle('has-week-numbers', withWeekNumbers);
        widget.classList.toggle('is-inline', options.inline);
        widget.classList.toggle('is-range', range);

        control = element('div', 'datepicker-control', widget);
        // Inline there is nothing to type, the calendar takes the focus itself
        control.hidden = options.inline;
        input = element('input', 'datepicker-input', control);
        input.type = 'text';
        input.autocomplete = 'off';
        input.spellcheck = false;
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-haspopup', 'dialog');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-controls', `${uid}-popup`);
        clearButton = button('datepicker-clear', control, options.messages.clear);
        element('span', 'datepicker-icon', control).setAttribute('aria-hidden', 'true');

        popup = element('div', 'datepicker-popup', widget);
        popup.id = `${uid}-popup`;
        popup.hidden = !options.inline;
        if (options.inline) {
            popup.setAttribute('role', 'group');
        } else {
            popup.setAttribute('role', 'dialog');
            if (supportsPopover()) {
                // The top layer keeps the popup from being clipped by its ancestors
                popup.setAttribute('popover', 'manual');
            }
            Object.assign(popup.style, {position: 'fixed', margin: '0', right: 'auto', boxSizing: 'border-box'});
        }

        if (range && withTime) {
            // Shows both ends and which of them the time columns change
            const segments = element('div', 'datepicker-segments', popup);
            segmentButtons = [options.messages.start, options.messages.end].map((label, i) => {
                const segment = button('datepicker-segment', segments);
                segment.dataset.segment = String(i);
                element('span', 'datepicker-segment-label', segment).textContent = label;
                element('span', 'datepicker-segment-value', segment);
                return segment;
            });
        }

        const panels = element('div', 'datepicker-panels', popup);

        if (withCalendar) {
            const calendar = element('div', 'datepicker-calendar', panels);
            const header = element('div', 'datepicker-header', calendar);
            button('datepicker-prev', header, options.messages.previous);
            titleButton = button('datepicker-title', header);
            titleButton.title = options.messages.chooseMonth;
            button('datepicker-next', header, options.messages.next);
            body = element('div', 'datepicker-body', calendar);
        }

        if (withTime) {
            const panel = element('div', 'datepicker-time', panels);
            const header = element('div', 'datepicker-time-header', panel);
            element('span', 'datepicker-time-label', header).textContent = options.messages.hours;
            element('span', 'datepicker-time-label', header).textContent = options.messages.minutes;
            const columns = element('div', 'datepicker-columns', panel);

            hourList = element('div', 'datepicker-hours', columns);
            hourList.setAttribute('role', 'listbox');
            hourList.setAttribute('aria-label', options.messages.hours);
            for (let hour = 0; hour < 24; hour++) {
                const item = element('div', 'datepicker-time-option', hourList);
                item.setAttribute('role', 'option');
                item.dataset.hour = String(hour);
                item.textContent = pad(hour);
            }

            minuteList = element('div', 'datepicker-minutes', columns);
            minuteList.setAttribute('role', 'listbox');
            minuteList.setAttribute('aria-label', options.messages.minutes);
            for (let minute = 0; minute < 60; minute += step()) {
                const item = element('div', 'datepicker-time-option', minuteList);
                item.setAttribute('role', 'option');
                item.dataset.minute = String(minute);
                item.textContent = pad(minute);
            }
        }

        const footer = element('div', 'datepicker-footer', popup);
        nowButton = button('datepicker-now', footer);
        nowButton.textContent = type === 'week' ? options.messages.thisWeek : (withTime ? options.messages.now : options.messages.today);
        // Inline the clear button of the input is missing
        resetButton = button('datepicker-reset', footer);
        resetButton.textContent = options.messages.clear;
        resetButton.hidden = !options.inline || !options.clearable;

        applyLabel();
        root.appendChild(widget);
    }

    function applyLabel(): void
    {
        const native = natives[0];
        const label = native.getAttribute('aria-label');
        const labelledBy = native.getAttribute('aria-labelledby')
            ?? Array.from(native.labels ?? []).map((node, i) => node.id ||= `${uid}-label-${i}`).join(' ');

        if (labelledBy) {
            input.setAttribute('aria-labelledby', labelledBy);
            popup.setAttribute('aria-labelledby', labelledBy);
        } else if (label) {
            input.setAttribute('aria-label', label);
            popup.setAttribute('aria-label', label);
        }
    }

    function element<K extends keyof HTMLElementTagNameMap>(tag: K, className: string, parent?: HTMLElement): HTMLElementTagNameMap[K]
    {
        const node = doc.createElement(tag);
        node.className = className;
        parent?.appendChild(node);
        return node;
    }

    function button(className: string, parent: HTMLElement, label?: string): HTMLButtonElement
    {
        const node = element('button', className, parent);
        node.type = 'button';
        node.tabIndex = -1;
        if (label) {
            node.setAttribute('aria-label', label);
        }
        return node;
    }

    function listen(target: EventTarget, eventType: string, handler: (event: any) => void, listenerOptions?: AddEventListenerOptions): void
    {
        target.addEventListener(eventType, handler, listenerOptions);
        cleanups.push(() => target.removeEventListener(eventType, handler, listenerOptions));
    }

    function bindEvents(): void
    {
        listen(control, 'mousedown', (event: MouseEvent) => {
            if (event.target !== input) {
                event.preventDefault();
            }
        });
        listen(control, 'click', onControlClick);
        listen(input, 'input', onInput);
        listen(input, 'keydown', onKeydown);

        // Keep focus inside the input, or inline on the calendar
        listen(popup, 'mousedown', (event: MouseEvent) => {
            event.preventDefault();
            if (options.inline && !isDisabled()) {
                popup.focus({preventScroll: true});
            }
        });
        if (options.inline) {
            listen(popup, 'keydown', onKeydown);
        }
        listen(popup, 'click', onPopupClick);
        if (range && withCalendar) {
            listen(body, 'mouseover', onHover);
            listen(body, 'mouseleave', () => setHover(null));
        }

        listen(widget, 'focusout', (event: FocusEvent) => {
            // Switching the window blurs the input as well, but should not close the popup
            if (doc.hasFocus() && !widget.contains(event.relatedTarget as Node)) {
                commitTyped();
                close();
            }
        });

        natives.forEach((native) => {
            // Labels and the form validation focus the native input
            listen(native, 'focus', () => focusNode().focus());
            listen(native, 'change', refresh);
        });
        if (natives[0].form) {
            // The form resets its fields after the event
            listen(natives[0].form, 'reset', () => win.setTimeout(() => !destroyed && refresh()));
        }

        listen(win, 'resize', position);
        listen(win, 'scroll', (event: Event) => {
            if (event.target !== hourList && event.target !== minuteList) {
                position();
            }
        }, {capture: true, passive: true});

        const resizeObserver = new ResizeObserver(position);
        resizeObserver.observe(control);
        cleanups.push(() => resizeObserver.disconnect());
    }

    // ---- value

    function empty(): State
    {
        return {date: null, time: null};
    }

    function step(): number
    {
        return Math.min(60, Math.max(1, Math.floor(options.minuteStep)));
    }

    function defaultTime(): Time
    {
        return parseTime(options.defaultTime) ?? {hour: 0, minute: 0};
    }

    function serialize(state: State): string
    {
        if (type === 'time') {
            return state.time ? formatTime(state.time) : '';
        }
        if (!state.date) {
            return '';
        }
        if (type === 'week') {
            return formatWeek(state.date);
        }
        return withTime ? `${formatDate(state.date)}T${formatTime(state.time ?? defaultTime())}` : formatDate(state.date);
    }

    function deserialize(value: string): State
    {
        if (type === 'time') {
            return {date: null, time: parseTime(value)};
        }
        if (type === 'week') {
            const day = parseWeek(value) ?? parseDate(value);
            return {date: day ? startOfWeek(day, 1) : null, time: null};
        }
        const day = parseDate(value);
        return {date: day, time: withTime && day ? parseTime(value) ?? defaultTime() : null};
    }

    function serializeAll(list: State[] = states): string
    {
        if (!range) {
            return serialize(list[START]);
        }
        const [start, end] = list.map(serialize);
        return start === '' && end === '' ? '' : `${start}${RANGE_SEPARATOR}${end}`;
    }

    function deserializeAll(value: string): State[]
    {
        return range ? splitRange(value).map(deserialize) : [deserialize(value), empty()];
    }

    function splitRange(value: string): [string, string]
    {
        const index = value.indexOf(RANGE_SEPARATOR);
        return index < 0 ? [value, ''] : [value.slice(0, index), value.slice(index + 1)];
    }

    function readNative(): string
    {
        if (natives.length === 2) {
            const [start, end] = natives.map((native) => native.value);
            return start === '' && end === '' ? '' : `${start}${RANGE_SEPARATOR}${end}`;
        }
        return natives[0].value;
    }

    function writeNative(newValue: string): boolean
    {
        if (readNative() === newValue) {
            return false;
        }
        if (natives.length === 2) {
            splitRange(newValue).forEach((part, i) => natives[i].value = part);
        } else {
            natives[0].value = newValue;
        }
        // Dispatch after all inputs got their value
        natives.forEach((native) => {
            native.dispatchEvent(new Event('input', {bubbles: true}));
            native.dispatchEvent(new Event('change', {bubbles: true}));
        });
        return true;
    }

    function value(): string
    {
        return readNative();
    }

    function hasValue(): boolean
    {
        return serializeAll() !== '';
    }

    function isComplete(): boolean
    {
        return range ? serialize(states[START]) !== '' && serialize(states[END]) !== '' : hasValue();
    }

    function isDisabled(): boolean
    {
        return natives[0].matches(':disabled');
    }

    /** The end must not lie before the start, ISO values compare as strings */
    function normalize(list: State[]): State[]
    {
        const [start, end] = list.map(serialize);
        if (range && !overnight && start !== '' && end !== '' && end < start) {
            return [list[END], list[START]];
        }
        return [list[START], list[END] ?? empty()];
    }

    /** Set the value as the user did */
    function commit(newStates: State[]): void
    {
        states = normalize(newStates);
        if (!range && states[START].date) {
            cursor = states[START].date;
        }
        dirty = false;

        const newValue = serializeAll();
        if (writeNative(newValue)) {
            emit('change', newValue);
        }
        refresh();
    }

    function withState(index: number, state: State): State[]
    {
        const copy = [...states];
        copy[index] = state;
        return copy;
    }

    function setValue(newValue: string | string[] | null): void
    {
        const text = Array.isArray(newValue)
            ? (newValue.every((part) => !part) ? '' : newValue.slice(0, 2).map((part) => part ?? '').join(RANGE_SEPARATOR))
            : newValue ?? '';
        commit(deserializeAll(text));
    }

    function clear(): void
    {
        active = timeActive = START;
        commit([empty(), empty()]);
    }

    function displayState(state: State): string
    {
        if (type === 'time') {
            return state.time ? formatTime(state.time) : '';
        }
        if (!state.date) {
            return '';
        }
        if (type === 'week') {
            const {week, year} = isoWeek(state.date);
            return options.messages.week(week, year);
        }
        return dateFormat.format(state.date) + (withTime ? ` ${formatTime(state.time ?? defaultTime())}` : '');
    }

    function display(): string
    {
        if (!range) {
            return displayState(states[START]);
        }
        const [start, end] = states.map(displayState);
        if (start === '' && end === '') {
            return '';
        }
        return `${start} – ${end}${isNextDay() ? ` ${options.messages.nextDay}` : ''}`.trim();
    }

    function placeholder(): string
    {
        if (options.placeholder !== undefined) {
            return options.placeholder;
        }
        if (natives[0].placeholder) {
            return natives[0].placeholder;
        }
        const datePattern = dateFormat.formatToParts(new Date(2000, 0, 2)).map((part) => ({day: 'dd', month: 'mm', year: 'yyyy'}[part.type] ?? part.value)).join('');
        let pattern = '';
        if (type === 'time') {
            pattern = 'hh:mm';
        } else if (type === 'date') {
            pattern = withTime ? `${datePattern} hh:mm` : datePattern;
        }
        return range && pattern !== '' ? `${pattern} – ${pattern}` : pattern;
    }

    // ---- bounds

    function isDayDisabled(day: Date): boolean
    {
        const stamp = formatDate(day);
        return (minDay !== '' && stamp < minDay) || (maxDay !== '' && stamp > maxDay) || !!options.disabledDate?.(day);
    }

    function isWeekDisabled(monday: Date): boolean
    {
        for (let i = 0; i < 7; i++) {
            if (!isDayDisabled(addDays(monday, i))) {
                return false;
            }
        }
        return true;
    }

    function isPickDisabled(day: Date): boolean
    {
        return type === 'week' ? isWeekDisabled(day) : isDayDisabled(day);
    }

    /** -1 before min or before the start of the range, 1 after max, 0 inside */
    function compareTime(value: Time, day: Date | null, index = START): number
    {
        if (type !== 'time' && !day) {
            return 0;
        }
        const stamp = type === 'time' ? formatTime(value) : `${formatDate(day)}T${formatTime(value)}`;
        if (overnight && minStamp !== '' && maxStamp !== '' && minStamp > maxStamp) {
            // The allowed window wraps midnight, e.g. 22:00 – 06:00
            return stamp >= minStamp || stamp <= maxStamp ? 0 : -1;
        }
        // Overnight the end may lie before the start, it is on the next day then
        const lower = range && !overnight && index === END ? serialize(states[START]) : '';
        if ((minStamp !== '' && stamp < minStamp) || (lower !== '' && stamp < lower)) {
            return -1;
        }
        if (maxStamp !== '' && stamp > maxStamp) {
            return 1;
        }
        return 0;
    }

    /** An hour is selectable if any of its minutes is */
    function isHourDisabled(hour: number, day: Date | null, index: number): boolean
    {
        for (let minute = 0; minute < 60; minute += step()) {
            if (compareTime({hour, minute}, day, index) === 0) {
                return false;
            }
        }
        return true;
    }

    /** Overnight an end before the start lies on the next day */
    function isNextDay(list: State[] = states): boolean
    {
        const [start, end] = list.map(serialize);
        return overnight && start !== '' && end !== '' && end < start;
    }

    function isValid(state: State): boolean
    {
        if (state.date && isPickDisabled(state.date)) {
            return false;
        }
        return !state.time || compareTime(state.time, state.date) === 0;
    }

    /** Today or the nearest selectable day */
    function initialCursor(): Date
    {
        const day = today();
        if (minDay !== '' && formatDate(day) < minDay) {
            return parseDate(minDay);
        }
        if (maxDay !== '' && formatDate(day) > maxDay) {
            return parseDate(maxDay);
        }
        return day;
    }

    function nowTime(): Time
    {
        const now = new Date();
        const minutes = Math.round((now.getHours() * 60 + now.getMinutes()) / step()) * step();
        return {hour: Math.floor(minutes / 60) % 24, minute: minutes % 60};
    }

    function nowState(): State
    {
        if (type === 'time') {
            return {date: null, time: nowTime()};
        }
        if (type === 'week') {
            return {date: startOfWeek(today(), 1), time: null};
        }
        return {date: today(), time: withTime ? nowTime() : null};
    }

    /** Day the time columns refer to */
    function timeDay(index: number): Date | null
    {
        if (type === 'time') {
            return null;
        }
        // An end without day lies on the day of the start
        return states[index].date ?? (index === END ? states[START].date : null) ?? cursor;
    }

    // ---- typing

    /** null for invalid input */
    function parseInput(text: string, index = START): State | null
    {
        text = text.trim();
        if (text === '') {
            return empty();
        }

        if (type === 'time') {
            const parsed = parseTypedTime(text);
            return parsed ? {date: null, time: parsed} : null;
        }

        if (type === 'week') {
            const monday = parseTypedWeek(text);
            return monday ? {date: monday, time: null} : null;
        }

        const [datePart, ...timeParts] = withTime ? text.split(/[\sT,]+/) : [text];
        const day = parseTypedDate(datePart);
        if (!day) {
            return null;
        }
        if (!withTime) {
            return {date: day, time: null};
        }
        const timeText = timeParts.join('');
        const parsedTime = timeText === '' ? (states[index].time ?? defaultTime()) : parseTypedTime(timeText);
        return parsedTime ? {date: day, time: parsedTime} : null;
    }

    function parseInputAll(text: string): State[] | null
    {
        if (!range) {
            const parsed = parseInput(text);
            return parsed ? [parsed, empty()] : null;
        }
        const nextDay = options.messages.nextDay.trim();
        if (overnight && nextDay !== '' && text.trimEnd().endsWith(nextDay)) {
            // The marker of the display, the end is on the next day anyway
            text = text.trimEnd().slice(0, -nextDay.length);
        }
        const parts = text.split(TYPED_RANGE_SEPARATOR);
        if (parts.length > 2) {
            return null;
        }
        const parsed = [parseInput(parts[0], START), parseInput(parts[1] ?? '', END)];
        return parsed.every((state) => state !== null) ? parsed : null;
    }

    function parseTypedDate(text: string): Date | null
    {
        const relative = /^([+-]\d+)$/.exec(text);
        if (relative) {
            return addDays(today(), +relative[1]);
        }

        let groups = text.split(/\D+/).filter((group) => group !== '');
        let order = dateOrder;

        if (groups.length === 1 && [4, 6, 8].includes(groups[0].length)) {
            // Digits only, e.g. 0812, 081226 or 08122026
            const digits = groups[0];
            if (digits.length === 4) {
                order = dateOrder.filter((part) => part !== 'year');
            }
            groups = [];
            let offset = 0;
            for (const part of order) {
                const length = part === 'year' ? digits.length - 4 : 2;
                groups.push(digits.slice(offset, offset + length));
                offset += length;
            }
        } else if (groups.length === 3 && groups[0].length === 4) {
            order = ['year', 'month', 'day'];
        } else if (groups.length === 2) {
            order = dateOrder.filter((part) => part !== 'year');
        } else if (groups.length !== 3) {
            return null;
        }

        const parts: Record<DatePart, number> = {day: 0, month: 0, year: today().getFullYear()};
        order.forEach((part, i) => parts[part] = +groups[i]);
        if (order.includes('year') && groups[order.indexOf('year')].length <= 2) {
            parts.year += 2000;
        }
        return createDate(parts.year, parts.month, parts.day);
    }

    function parseTypedTime(text: string): Time | null
    {
        const match = /^(\d{1,2})(?:[:.h](\d{1,2})?)?$/i.exec(text);
        if (match) {
            return createTime(+match[1], +(match[2] ?? 0));
        }
        if (/^\d{3,4}$/.test(text)) {
            return createTime(+text.slice(0, -2), +text.slice(-2));
        }
        return null;
    }

    function parseTypedWeek(text: string): Date | null
    {
        const iso = parseWeek(text.toUpperCase());
        if (iso) {
            return iso;
        }

        const relative = /^([+-]\d+)$/.exec(text);
        if (relative) {
            return startOfWeek(addDays(today(), 7 * +relative[1]), 1);
        }

        const groups = text.split(/\D+/).filter((group) => group !== '');
        if (groups.length >= 3) {
            const day = parseTypedDate(text);
            return day ? startOfWeek(day, 1) : null;
        }
        if (groups.length === 1 && groups[0].length <= 2) {
            return fromIsoWeek(isoWeek(today()).year, +groups[0]);
        }
        if (groups.length === 2) {
            const yearIndex = groups.findIndex((group) => group.length === 4);
            if (yearIndex >= 0) {
                return fromIsoWeek(+groups[yearIndex], +groups[1 - yearIndex]);
            }
        }
        return null;
    }

    function onInput(): void
    {
        dirty = true;
        if (!opened) {
            open();
        }
        // Preview the typed value in the popup
        const parsed = parseInputAll(input.value);
        const last = parsed?.[END].date || parsed?.[END].time ? parsed[END] : parsed?.[START];
        if (last?.date) {
            cursor = last.date;
            view = 'days';
        }
        if (last?.time) {
            cursorTime = last.time;
            scrollTime = 'center';
        }
        render();
    }

    function commitTyped(): void
    {
        if (!dirty) {
            return;
        }
        dirty = false;
        const parsed = parseInputAll(input.value);
        const isEmpty = parsed?.every((state) => !state.date && !state.time);
        if (parsed && parsed.every(isValid) && (!isEmpty || options.clearable)) {
            commit(parsed);
        } else {
            refresh();
        }
    }

    // ---- rendering

    function refresh(): void
    {
        if (readNative() !== serializeAll()) {
            states = deserializeAll(readNative());
            dirty = false;
        }

        const disabled = isDisabled();
        widget.classList.toggle('is-disabled', disabled);
        widget.classList.toggle('has-value', hasValue());
        input.disabled = disabled;
        input.placeholder = placeholder();
        if (!dirty) {
            input.value = display();
        }
        clearButton.hidden = !options.clearable || disabled || !hasValue();
        resetButton.disabled = disabled || !hasValue();
        if (options.inline) {
            popup.tabIndex = disabled ? -1 : 0;
        }

        if (disabled) {
            close();
        }
        render();
    }

    function render(): void
    {
        if (!opened) {
            return;
        }
        segmentButtons.forEach((segment, i) => {
            segment.classList.toggle('is-active', i === timeActive);
            segment.setAttribute('aria-pressed', String(i === timeActive));
            const nextDay = i === END && isNextDay() ? ` ${options.messages.nextDay}` : '';
            segment.querySelector('.datepicker-segment-value').textContent = (displayState(states[i]) || '–') + nextDay;
        });
        if (withCalendar) {
            renderCalendar();
        }
        if (withTime) {
            renderTime();
        }
        nowButton.disabled = isDisabled() || !isValid(nowState());
        position();
    }

    function renderCalendar(): void
    {
        widget.dataset.view = view;
        if (view === 'months') {
            renderMonths();
        } else if (view === 'years') {
            renderYears();
        } else {
            renderDays();
        }
    }

    /** Start and end of the shown range, the end may be previewed by the mouse or the keyboard */
    function shownRange(): [Date | null, Date | null, boolean]
    {
        const start = states[START].date;
        const end = states[END].date;
        if (!range || !start) {
            return [start, null, false];
        }
        if (end) {
            return [start, end, false];
        }
        const preview = hoverDay ?? (active === END ? (type === 'week' ? startOfWeek(cursor, 1) : cursor) : null);
        return preview && formatDate(preview) > formatDate(start) ? [start, preview, true] : [start, null, false];
    }

    /** Selection classes for a day, or for the monday of a week row */
    function markSelection(node: HTMLElement, day: Date, rangeStart: Date | null, rangeEnd: Date | null, preview: boolean): void
    {
        const selected = isSameDay(day, states[START].date) || (range && isSameDay(day, states[END].date));
        const stamp = formatDate(day);
        node.setAttribute('aria-selected', String(selected));
        node.classList.toggle('is-selected', selected);
        if (range) {
            const hasEnd = !!rangeEnd;
            node.classList.toggle('is-range-start', hasEnd && isSameDay(day, rangeStart));
            node.classList.toggle('is-range-end', hasEnd && isSameDay(day, rangeEnd));
            node.classList.toggle('is-in-range', hasEnd && stamp > formatDate(rangeStart) && stamp < formatDate(rangeEnd));
            node.classList.toggle('is-preview', preview && isSameDay(day, rangeEnd));
        }
    }

    function renderDays(): void
    {
        titleButton.textContent = monthFormat.format(cursor);

        const grid = element('div', 'datepicker-days');
        grid.setAttribute('role', 'grid');
        grid.classList.toggle('has-week-numbers', withWeekNumbers);

        const weekdays = element('div', 'datepicker-weekdays', grid);
        weekdays.setAttribute('role', 'row');
        if (withWeekNumbers) {
            element('span', 'datepicker-week-number', weekdays).textContent = options.messages.weekShort;
        }
        for (let i = 0; i < 7; i++) {
            // 07.01.2024 is a sunday
            const name = weekdayFormat.format(new Date(2024, 0, 7 + (firstDay + i) % 7)).replace(/\.$/, '').slice(0, 2);
            const cell = element('span', 'datepicker-weekday', weekdays);
            cell.setAttribute('role', 'columnheader');
            cell.textContent = name;
        }

        const now = today();
        const start = startOfWeek(startOfMonth(cursor), firstDay);
        const [rangeStart, rangeEnd, preview] = shownRange();
        let activeId = '';

        // Always six rows, so the height does not jump between months
        for (let row = 0; row < 6; row++) {
            const rowStart = addDays(start, row * 7);
            const monday = addDays(rowStart, (8 - firstDay) % 7);
            const week = element('div', 'datepicker-week', grid);
            week.setAttribute('role', 'row');

            if (type === 'week') {
                week.id = `${uid}-week-${row}`;
                week.dataset.date = formatDate(rowStart);
                week.classList.toggle('is-disabled', isWeekDisabled(rowStart));
                markSelection(week, rowStart, rangeStart, rangeEnd, preview);
                if (isSameDay(startOfWeek(cursor, 1), rowStart)) {
                    week.classList.add('is-cursor');
                    activeId = week.id;
                }
            }

            if (withWeekNumbers) {
                element('span', 'datepicker-week-number', week).textContent = String(isoWeek(monday).week);
            }

            for (let i = 0; i < 7; i++) {
                const day = addDays(rowStart, i);
                const cell = element('span', 'datepicker-day', week);
                cell.textContent = String(day.getDate());
                cell.classList.toggle('is-outside', day.getMonth() !== cursor.getMonth());
                cell.classList.toggle('is-today', isSameDay(day, now));
                cell.classList.toggle('is-weekend', day.getDay() === 0 || day.getDay() === 6);
                cell.classList.toggle('is-disabled', isDayDisabled(day));

                if (type === 'date') {
                    cell.id = `${uid}-day-${row}-${i}`;
                    cell.dataset.date = formatDate(day);
                    cell.setAttribute('role', 'gridcell');
                    markSelection(cell, day, rangeStart, rangeEnd, preview);
                    if (isSameDay(day, cursor)) {
                        cell.classList.add('is-cursor');
                        activeId = cell.id;
                    }
                }
            }
        }

        body.replaceChildren(grid);
        setActive(activeId);
    }

    function renderMonths(): void
    {
        const year = cursor.getFullYear();
        const selected = states.slice(0, range ? 2 : 1).map((state) => state.date).filter(Boolean);
        titleButton.textContent = String(year);

        const grid = element('div', 'datepicker-months');
        grid.setAttribute('role', 'grid');
        let activeId = '';

        for (let month = 0; month < 12; month++) {
            const cell = element('span', 'datepicker-month', grid);
            const first = formatDate(new Date(year, month, 1));
            const last = formatDate(new Date(year, month + 1, 0));
            cell.id = `${uid}-month-${month}`;
            cell.dataset.month = String(month);
            cell.setAttribute('role', 'gridcell');
            cell.textContent = monthShortFormat.format(new Date(year, month, 1)).replace(/\.$/, '');
            cell.classList.toggle('is-selected', selected.some((date) => date.getFullYear() === year && date.getMonth() === month));
            cell.classList.toggle('is-today', today().getFullYear() === year && today().getMonth() === month);
            cell.classList.toggle('is-disabled', (minDay !== '' && last < minDay) || (maxDay !== '' && first > maxDay));
            if (cursor.getMonth() === month) {
                cell.classList.add('is-cursor');
                activeId = cell.id;
            }
        }

        body.replaceChildren(grid);
        setActive(activeId);
    }

    function renderYears(): void
    {
        const start = cursor.getFullYear() - cursor.getFullYear() % 12;
        const selected = states.slice(0, range ? 2 : 1).map((state) => state.date).filter(Boolean);
        titleButton.textContent = `${start} – ${start + 11}`;

        const grid = element('div', 'datepicker-years');
        grid.setAttribute('role', 'grid');
        let activeId = '';

        for (let year = start; year < start + 12; year++) {
            const cell = element('span', 'datepicker-year', grid);
            cell.id = `${uid}-year-${year}`;
            cell.dataset.year = String(year);
            cell.setAttribute('role', 'gridcell');
            cell.textContent = String(year);
            cell.classList.toggle('is-selected', selected.some((date) => date.getFullYear() === year));
            cell.classList.toggle('is-today', today().getFullYear() === year);
            cell.classList.toggle('is-disabled', (minDay !== '' && `${pad(year, 4)}-12-31` < minDay) || (maxDay !== '' && `${pad(year, 4)}-01-01` > maxDay));
            if (cursor.getFullYear() === year) {
                cell.classList.add('is-cursor');
                activeId = cell.id;
            }
        }

        body.replaceChildren(grid);
        setActive(activeId);
    }

    function renderTime(): void
    {
        const index = range ? timeActive : START;
        const day = timeDay(index);
        const selected = states[index].time;
        const hour = (selected ?? cursorTime).hour;

        hourList.querySelectorAll<HTMLElement>('[data-hour]').forEach((item) => {
            const value = +item.dataset.hour;
            item.classList.toggle('is-selected', value === selected?.hour);
            item.classList.toggle('is-cursor', value === cursorTime.hour);
            item.classList.toggle('is-disabled', isHourDisabled(value, day, index));
            item.setAttribute('aria-selected', String(value === selected?.hour));
        });
        minuteList.querySelectorAll<HTMLElement>('[data-minute]').forEach((item) => {
            const value = +item.dataset.minute;
            item.classList.toggle('is-selected', value === selected?.minute);
            item.classList.toggle('is-cursor', value === cursorTime.minute);
            item.classList.toggle('is-disabled', compareTime({hour, minute: value}, day, index) !== 0);
            item.setAttribute('aria-selected', String(value === selected?.minute));
        });

        if (scrollTime) {
            scrollToItem(hourList, hourList.querySelector('.is-cursor'), scrollTime);
            scrollToItem(minuteList, minuteList.querySelector('.is-cursor') ?? nearestMinute(), scrollTime);
            scrollTime = null;
        }
    }

    function nearestMinute(): HTMLElement | null
    {
        const items = Array.from(minuteList.querySelectorAll<HTMLElement>('[data-minute]'));
        return items.reverse().find((item) => +item.dataset.minute <= cursorTime.minute) ?? null;
    }

    function scrollToItem(list: HTMLElement, item: HTMLElement | null, mode: ScrollLogicalPosition): void
    {
        if (!item) {
            return;
        }
        // Scroll only the list, never the page
        const top = item.offsetTop;
        const bottom = top + item.offsetHeight;
        if (mode === 'center') {
            list.scrollTop = top - (list.clientHeight - item.offsetHeight) / 2;
        } else if (top < list.scrollTop) {
            list.scrollTop = top;
        } else if (bottom > list.scrollTop + list.clientHeight) {
            list.scrollTop = bottom - list.clientHeight;
        }
    }

    function setActive(id: string): void
    {
        if (id) {
            focusNode().setAttribute('aria-activedescendant', id);
        } else {
            focusNode().removeAttribute('aria-activedescendant');
        }
    }

    /** The node which has the focus and receives the keys */
    function focusNode(): HTMLElement
    {
        return options.inline ? popup : input;
    }

    function position(): void
    {
        if (!opened || options.inline) {
            return;
        }

        const rect = control.getBoundingClientRect();
        const viewportWidth = doc.documentElement.clientWidth;
        const viewportHeight = doc.documentElement.clientHeight;
        const below = viewportHeight - rect.bottom - GAP - VIEWPORT_MARGIN;
        const above = rect.top - GAP - VIEWPORT_MARGIN;
        const onTop = below < popup.offsetHeight && above > below;
        const left = Math.max(VIEWPORT_MARGIN, Math.min(rect.left, viewportWidth - popup.offsetWidth - VIEWPORT_MARGIN));

        widget.classList.toggle('is-top', onTop);
        Object.assign(popup.style, {
            left: `${left}px`,
            top: onTop ? 'auto' : `${rect.bottom + GAP}px`,
            bottom: onTop ? `${viewportHeight - rect.top + GAP}px` : 'auto',
        });
    }

    // ---- interaction

    function open(): void
    {
        if (opened || destroyed || (isDisabled() && !options.inline)) {
            return;
        }
        opened = true;
        view = 'days';
        hoverDay = null;
        if (options.inline) {
            // The value is not read yet on the first call
            states = deserializeAll(readNative());
        }
        // Continue with the end, if only the start is set
        active = timeActive = range && serialize(states[START]) !== '' && serialize(states[END]) === '' ? END : START;
        cursor = states[START].date ?? initialCursor();
        cursorTime = states[timeActive].time ?? (type === 'time' ? nowTime() : defaultTime());
        scrollTime = 'center';

        if (options.inline) {
            return;
        }

        popup.hidden = false;
        if (supportsPopover()) {
            popup.showPopover();
        }
        widget.classList.add('is-open');
        input.setAttribute('aria-expanded', 'true');
        input.focus();
        render();
        emit('open');
    }

    function close(): void
    {
        if (!opened || options.inline) {
            return;
        }
        opened = false;
        if (supportsPopover()) {
            popup.hidePopover();
        }
        popup.hidden = true;
        widget.classList.remove('is-open', 'is-top');
        input.setAttribute('aria-expanded', 'false');
        setActive('');
        emit('close');
    }

    function toggle(): void
    {
        opened ? close() : open();
    }

    /** Close if the value is complete */
    function finish(): void
    {
        if (options.closeOnSelect && isComplete()) {
            close();
        }
    }

    function pickDay(day: Date): void
    {
        if (isPickDisabled(day)) {
            return;
        }
        cursor = day;
        hoverDay = null;

        if (!range) {
            if (withTime) {
                const newTime = states[START].time ?? cursorTime;
                commit([{date: day, time: compareTime(newTime, day) === 0 ? newTime : firstValidTime(day, START)}, empty()]);
                // The time is still to be chosen
                return;
            }
            commit([{date: day, time: null}, empty()]);
            finish();
            return;
        }

        const start = states[START];
        // A day before the start begins the range again
        const index = active === END && start.date && formatDate(day) >= formatDate(start.date) ? END : START;

        if (!withTime) {
            if (index === START) {
                active = END;
                commit([{date: day, time: null}, empty()]);
            } else {
                active = START;
                commit(withState(END, {date: day, time: null}));
                finish();
            }
            return;
        }

        let newTime = states[index].time ?? (index === END && start.time && isSameDay(day, start.date) ? start.time : defaultTime());
        const newState = {date: day, time: newTime};
        let newStates = withState(index, newState);
        if (index === START && serialize(newStates[END]) !== '' && serialize(newStates[END]) < serialize(newState)) {
            // The end would lie before the new start
            newStates = [newState, empty()];
        }
        states = newStates;
        if (compareTime(newTime, day, index) !== 0) {
            newState.time = newTime = firstValidTime(day, index);
        }
        active = index === START ? END : START;
        timeActive = index;
        cursorTime = newTime;
        scrollTime = 'center';
        // The time is still to be chosen
        commit(newStates);
    }

    function firstValidTime(day: Date | null, index: number, hour?: number): Time
    {
        const from = hour === undefined ? 0 : hour * 60;
        const to = hour === undefined ? 1440 : from + 60;
        for (let minutes = from; minutes < to; minutes += step()) {
            const candidate = {hour: Math.floor(minutes / 60), minute: minutes % 60};
            if (compareTime(candidate, day, index) === 0) {
                return candidate;
            }
        }
        return defaultTime();
    }

    function pickTime(newTime: Time, complete: boolean): void
    {
        const index = range ? timeActive : START;
        const day = timeDay(index);
        if (day && isDayDisabled(day)) {
            return;
        }
        if (!complete && compareTime(newTime, day, index) !== 0) {
            // An hour is selectable if any of its minutes is, take the first of them
            newTime = firstValidTime(day, index, newTime.hour);
        }
        if (compareTime(newTime, day, index) !== 0) {
            return;
        }

        const newState = {date: day, time: newTime};
        let newStates = withState(index, newState);
        if (range && !overnight && index === START && serialize(newStates[END]) !== '' && serialize(newStates[END]) < serialize(newState)) {
            // The end would lie before the new start
            newStates = [newState, empty()];
        }
        cursorTime = newTime;

        if (range && complete && index === START) {
            // Continue with the end
            timeActive = END;
            if (withCalendar) {
                active = END;
            }
            commit(newStates);
            cursorTime = states[END].time ?? newTime;
            scrollTime = 'center';
            render();
            return;
        }

        commit(newStates);
        if (complete) {
            finish();
        }
    }

    function pickNow(): void
    {
        const state = nowState();
        if (!isValid(state)) {
            return;
        }
        if (range) {
            if (state.date) {
                pickDay(state.date);
            }
            if (state.time) {
                pickTime(state.time, true);
            }
            return;
        }
        commit([state, empty()]);
        close();
    }

    function pickSegment(index: number): void
    {
        active = timeActive = index;
        const state = states[index];
        if (state.date) {
            cursor = state.date;
            view = 'days';
        }
        cursorTime = state.time ?? cursorTime;
        scrollTime = 'center';
        render();
    }

    function pickCursor(): void
    {
        if (view !== 'days') {
            view = view === 'years' ? 'months' : 'days';
            render();
            return;
        }
        if (type === 'time') {
            pickTime(cursorTime, true);
            return;
        }
        const day = type === 'week' ? startOfWeek(cursor, 1) : cursor;
        if (range) {
            pickDay(day);
            return;
        }
        const state = {date: day, time: withTime ? cursorTime : null};
        if (isValid(state)) {
            commit([state, empty()]);
            close();
        }
    }

    function moveCursor(units: number): void
    {
        if (type === 'time') {
            moveTime(units * step());
            return;
        }
        if (view === 'days') {
            cursor = addDays(cursor, units);
        } else if (view === 'months') {
            cursor = addMonths(cursor, units);
        } else {
            cursor = addMonths(cursor, units * 12);
        }
        hoverDay = null;
        render();
    }

    function movePage(direction: number, large: boolean): void
    {
        if (type === 'time') {
            moveTime(direction * 60);
            return;
        }
        const months = view === 'days' ? (large ? 12 : 1) : (view === 'months' ? 12 : 144);
        cursor = addMonths(cursor, direction * months);
        render();
    }

    function moveTime(minutes: number): void
    {
        const current = cursorTime.hour * 60 + cursorTime.minute;
        // Snap to the step, e.g. 14:07 + 5 = 14:10 and 14:07 - 5 = 14:05
        const snapped = minutes > 0 ? Math.floor(current / step()) * step() : Math.ceil(current / step()) * step();
        const total = (((snapped + minutes) % 1440) + 1440) % 1440;
        cursorTime = {hour: Math.floor(total / 60), minute: total % 60};
        scrollTime = 'nearest';
        render();
    }

    function onHover(event: MouseEvent): void
    {
        const node = (event.target as HTMLElement).closest<HTMLElement>('[data-date]');
        setHover(node && !node.classList.contains('is-disabled') ? parseDate(node.dataset.date) : null);
    }

    function setHover(day: Date | null): void
    {
        if (isSameDay(day, hoverDay) || (!day && !hoverDay)) {
            return;
        }
        hoverDay = day;
        // Only a range waiting for its end shows a preview
        if (states[START].date && !states[END].date && active === END) {
            render();
        }
    }

    function onControlClick(event: MouseEvent): void
    {
        if (isDisabled()) {
            return;
        }
        const target = event.target as HTMLElement;
        if (target.closest('.datepicker-clear')) {
            clear();
        } else if (!opened) {
            open();
            return;
        } else if (target !== input) {
            commitTyped();
            close();
        }
        input.focus();
    }

    function onPopupClick(event: MouseEvent): void
    {
        if (isDisabled()) {
            return;
        }
        const target = event.target as HTMLElement;
        const disabled = target.closest('.is-disabled');
        const closest = (selector: string) => target.closest<HTMLElement>(selector);

        if (closest('.datepicker-prev, .datepicker-next')) {
            movePage(closest('.datepicker-prev') ? -1 : 1, false);
        } else if (closest('.datepicker-title')) {
            view = view === 'days' ? 'months' : 'years';
            render();
        } else if (closest('[data-segment]')) {
            pickSegment(+closest('[data-segment]').dataset.segment);
        } else if (closest('.datepicker-reset')) {
            clear();
        } else if (closest('.datepicker-now')) {
            pickNow();
        } else if (disabled) {
            return;
        } else if (closest('[data-date]')) {
            pickDay(parseDate(closest('[data-date]').dataset.date));
        } else if (closest('[data-month]')) {
            cursor = addMonths(cursor, +closest('[data-month]').dataset.month - cursor.getMonth());
            view = 'days';
            render();
        } else if (closest('[data-year]')) {
            cursor = addMonths(cursor, (+closest('[data-year]').dataset.year - cursor.getFullYear()) * 12);
            view = 'months';
            render();
        } else if (closest('[data-hour]')) {
            const current = states[range ? timeActive : START].time ?? cursorTime;
            pickTime({hour: +closest('[data-hour]').dataset.hour, minute: current.minute}, false);
        } else if (closest('[data-minute]')) {
            const current = states[range ? timeActive : START].time ?? cursorTime;
            pickTime({hour: current.hour, minute: +closest('[data-minute]').dataset.minute}, true);
        }
    }

    function onKeydown(event: KeyboardEvent): void
    {
        if (event.isComposing || isDisabled()) {
            return;
        }

        const handled = () => event.preventDefault();
        // While typing, the arrows left and right move the caret
        const calendarKeys = opened && !dirty;

        switch (event.key) {
            case 'ArrowDown':
            case 'ArrowUp':
                handled();
                if (!opened) {
                    open();
                } else if (event.altKey && event.key === 'ArrowUp') {
                    close();
                } else {
                    const direction = event.key === 'ArrowDown' ? 1 : -1;
                    moveCursor(direction * (type === 'time' ? 1 : (view === 'days' ? 7 : 3)));
                }
                return;
            case 'ArrowLeft':
            case 'ArrowRight':
                if (calendarKeys && type !== 'time' && (type !== 'week' || view !== 'days')) {
                    handled();
                    moveCursor(event.key === 'ArrowRight' ? 1 : -1);
                }
                return;
            case 'PageDown':
            case 'PageUp':
                if (opened) {
                    handled();
                    movePage(event.key === 'PageDown' ? 1 : -1, event.shiftKey);
                }
                return;
            case 'Home':
            case 'End':
                if (calendarKeys && type === 'date' && view === 'days') {
                    handled();
                    const start = startOfWeek(cursor, firstDay);
                    cursor = event.key === 'Home' ? start : addDays(start, 6);
                    render();
                }
                return;
            case 'Enter':
                handled();
                if (dirty) {
                    commitTyped();
                    close();
                } else if (opened) {
                    pickCursor();
                } else {
                    open();
                }
                return;
            case 'Escape':
                // Inline only the month and year views can be left, a dialog around should still close
                if (opened && (!options.inline || view !== 'days')) {
                    handled();
                    event.stopPropagation();
                    if (view !== 'days') {
                        view = view === 'years' ? 'months' : 'days';
                        render();
                    } else {
                        dirty = false;
                        refresh();
                        close();
                    }
                }
                return;
            case 'Tab':
                commitTyped();
                close();
                return;
        }
    }

    // ---- events

    function on(event: DatepickerEvent, handler: DatepickerEventHandler): DatepickerApi
    {
        if (!handlers.has(event)) {
            handlers.set(event, new Set());
        }
        handlers.get(event).add(handler);
        return api;
    }

    function off(event: DatepickerEvent, handler: DatepickerEventHandler): DatepickerApi
    {
        handlers.get(event)?.delete(handler);
        return api;
    }

    function emit(event: DatepickerEvent, payload?: any): void
    {
        Array.from(handlers.get(event) ?? []).forEach((handler) => handler(api, event, payload));
    }

    const api: DatepickerApi = {
        on, off, open, close, toggle, setValue, value, clear, refresh, reInit, destroy,
        isOpen: () => opened,
        range: () => splitRange(range ? value() : ''),
        date: () => states[START].date ? new Date(states[START].date) : null,
        endDate: () => range && states[END].date ? new Date(states[END].date) : null,
        rootNode: () => root,
        inputNode: () => natives[0],
    };

    activate();
    // Give the caller the chance to register handlers
    win.setTimeout(() => !destroyed && emit('init'));

    return api;
}

function localeFirstDay(locale: string): number
{
    try {
        const info = (Intl as any).Locale ? new (Intl as any).Locale(locale) : null;
        const weekInfo = info?.getWeekInfo?.() ?? info?.weekInfo;
        if (weekInfo?.firstDay) {
            // Intl counts 1 = Monday … 7 = Sunday
            return weekInfo.firstDay % 7;
        }
    } catch {
        // Unknown locale
    }
    return 1;
}

function supportsPopover(): boolean
{
    return 'showPopover' in HTMLElement.prototype;
}

function withoutUndefined<T extends object>(object: T): T
{
    return Object.fromEntries(Object.entries(object).filter(([, entry]) => entry !== undefined)) as T;
}
