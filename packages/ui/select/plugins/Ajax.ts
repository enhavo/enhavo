import {SelectPlugin, SelectQuery, SelectResult} from "../types";

export interface AjaxOptions
{
    /** Required unless `request` is set */
    url?: string;
    delay: number;
    minimumInputLength: number;
    /** Keep successful responses in memory */
    cache: boolean;
    /** Query parameters */
    data(query: SelectQuery): Record<string, string | number>;
    /** Replaces fetch, must return the decoded response */
    request?(query: SelectQuery, signal: AbortSignal): Promise<any>;
    /** Convert the response, default is the format of the enhavo auto complete endpoint */
    processResults(response: any): SelectResult;
    fetchOptions: RequestInit;
}

const defaultOptions: AjaxOptions = {
    delay: 300,
    minimumInputLength: 0,
    cache: true,
    data: ({term, page}) => ({q: term, page}),
    processResults: (response) => ({
        results: response.results.map((entry: any) => ({
            id: String(entry.id),
            text: entry.text,
            disabled: entry.disabled,
            group: entry.group,
            data: entry,
        })),
        more: !!response.more,
    }),
    fetchOptions: {},
};

export function Ajax(userOptions: Partial<AjaxOptions>): SelectPlugin
{
    const options: AjaxOptions = {...defaultOptions, ...userOptions};
    const cache = new Map<string, SelectResult>();

    async function load(query: SelectQuery, signal: AbortSignal): Promise<SelectResult>
    {
        const response = options.request ? await options.request(query, signal) : await fetchJson(query, signal);
        const result = options.processResults(response);
        if (options.cache) {
            cache.set(cacheKey(query), result);
        }
        return result;
    }

    async function fetchJson(query: SelectQuery, signal: AbortSignal): Promise<any>
    {
        const url = new URL(options.url, document.baseURI);
        for (const [key, value] of Object.entries(options.data(query))) {
            url.searchParams.set(key, String(value));
        }

        const response = await fetch(url, {
            ...options.fetchOptions,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                ...options.fetchOptions.headers as Record<string, string>,
            },
            signal,
        });
        if (!response.ok) {
            throw new Error(`Select: Request failed with status ${response.status}`);
        }
        return response.json();
    }

    function cacheKey(query: SelectQuery): string
    {
        return JSON.stringify([query.term, query.page]);
    }

    return {
        name: 'ajax',
        init(api)
        {
            api.setSource({
                delay: options.delay,
                minimumInputLength: options.minimumInputLength,
                load: (query, signal) => cache.get(cacheKey(query)) ?? load(query, signal),
            });
        },
        destroy()
        {
            cache.clear();
        },
    };
}
