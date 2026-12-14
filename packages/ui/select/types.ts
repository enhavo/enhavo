export interface SelectItem
{
    id: string;
    text: string;
    disabled?: boolean;
    group?: string;
    /** Original data of the source, e.g. the entry of an ajax response */
    data?: any;
}

export interface SelectResult
{
    results: SelectItem[];
    more: boolean;
}

export interface SelectQuery
{
    term: string;
    page: number;
}

export interface SelectSource
{
    /** Milliseconds to wait after the last keystroke */
    delay?: number;
    minimumInputLength?: number;
    load(query: SelectQuery, signal: AbortSignal): SelectResult | Promise<SelectResult>;
}

export interface SelectMessages
{
    noResults: string;
    loading: string;
    error: string;
    clear: string;
    minimumInput(missing: number): string;
    remove(item: SelectItem): string;
}

export interface SelectOptions
{
    /** Default: first option with an empty value */
    placeholder?: string;
    clearable: boolean;
    search: boolean;
    /** Default: true for single, false for multiple */
    closeOnSelect?: boolean;
    /** Max height of the dropdown in pixels */
    maxHeight: number;
    /** Strings are inserted as text, use a node for markup */
    renderOption(item: SelectItem): string | Node;
    renderSelection(item: SelectItem): string | Node;
    /** Matcher for options of the native select */
    match(item: SelectItem, term: string): boolean;
    messages: SelectMessages;
}

export type SelectOptionsInput = Partial<Omit<SelectOptions, 'messages'>> & { messages?: Partial<SelectMessages> };

export type SelectEvent =
    | 'init' | 'reInit' | 'destroy'
    | 'open' | 'close'
    | 'search' | 'load' | 'error' | 'highlight'
    | 'select' | 'deselect' | 'change';

export type SelectEventHandler = (api: SelectApi, event: SelectEvent, payload?: any) => void;

export interface SelectPlugin
{
    name: string;
    init(api: SelectApi): void;
    destroy(): void;
}

export interface SelectApi
{
    on(event: SelectEvent, handler: SelectEventHandler): SelectApi;
    off(event: SelectEvent, handler: SelectEventHandler): SelectApi;
    open(): void;
    close(): void;
    toggle(): void;
    isOpen(): boolean;
    search(term: string): void;
    /** Select by id or add an unknown item */
    select(item: string | SelectItem): void;
    deselect(id: string): void;
    clear(): void;
    setValue(items: (string | SelectItem)[]): void;
    value(): string[];
    selected(): SelectItem[];
    /** Items currently loaded into the list */
    items(): SelectItem[];
    /** Replace where items come from, null resets to the native select */
    setSource(source: SelectSource | null): void;
    /** Sync with the native select, if its selection was changed from outside without change event */
    refresh(): void;
    plugins(): Record<string, SelectPlugin>;
    rootNode(): HTMLElement;
    selectNode(): HTMLSelectElement;
    reInit(options?: SelectOptionsInput, plugins?: SelectPlugin[]): void;
    destroy(): void;
}
