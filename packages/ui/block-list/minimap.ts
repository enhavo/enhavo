/**
 * Maps positions of the list to the minimap and back.
 *
 * A plain scale would make the blocks of a long list too small for their names.
 * So the list is cut at the top, the end of the header and the bottom of every block,
 * and the header piece keeps a minimum height. All other pieces shrink by the same
 * factor, chosen so that everything fits into the minimap if possible.
 */
export class MinimapScale
{
    constructor(
        /** Ascending positions in the list */
        readonly real: number[],
        /** Their positions in the minimap */
        readonly mini: number[],
    ) {}

    get total(): number
    {
        return this.mini[this.mini.length - 1] ?? 0;
    }

    toMini(y: number): number
    {
        return interpolate(this.real, this.mini, y);
    }

    toReal(y: number): number
    {
        return interpolate(this.mini, this.real, y);
    }
}

export interface MinimapLayoutOptions
{
    /** Minimum height of the header piece of a block */
    minRow: number;
    /** Short lists are not drawn larger than this */
    maxScale: number;
    /** Below this, the minimap scrolls instead */
    minScale: number;
}

const defaultOptions: MinimapLayoutOptions = {minRow: 14, maxScale: 0.3, minScale: 0.03};

export function layoutMinimap(
    blocks: {top: number, bottom: number, header?: number}[],
    contentHeight: number,
    available: number,
    userOptions: Partial<MinimapLayoutOptions> = {},
): MinimapScale
{
    const options = {...defaultOptions, ...userOptions};
    const round = (value: number) => Math.round(Math.max(0, Math.min(contentHeight, value)) * 10) / 10;
    const tops = new Set(blocks.map((block) => round(block.top)));
    const headers = blocks.filter((block) => block.header !== undefined).map((block) => round(block.header));
    const points = Array.from(new Set([0, round(contentHeight), ...tops, ...headers, ...blocks.map((block) => round(block.bottom))])).sort((a, b) => a - b);

    const lengths = points.slice(1).map((point, i) => point - points[i]);
    const minimums = points.slice(0, -1).map((point) => tops.has(point) ? options.minRow : 0);
    const totalFor = (scale: number) => lengths.reduce((sum, length, i) => sum + Math.max(length * scale, minimums[i]), 0);

    let scale = options.maxScale;
    if (totalFor(scale) > available) {
        let low = options.minScale;
        let high = options.maxScale;
        if (totalFor(low) > available) {
            scale = low;
        } else {
            // The total grows with the scale, find the largest that fits
            for (let i = 0; i < 30; i++) {
                const middle = (low + high) / 2;
                totalFor(middle) > available ? high = middle : low = middle;
            }
            scale = low;
        }
    }

    const mini = [0];
    lengths.forEach((length, i) => mini.push(mini[i] + Math.max(length * scale, minimums[i])));
    return new MinimapScale(points, mini);
}

function interpolate(from: number[], to: number[], value: number): number
{
    const last = from.length - 1;
    if (last < 1) {
        return 0;
    }
    if (value <= from[0]) {
        return to[0];
    }
    if (value >= from[last]) {
        return to[last];
    }
    // Binary search for the piece which contains the value
    let low = 0;
    let high = last;
    while (high - low > 1) {
        const middle = (low + high) >> 1;
        from[middle] <= value ? low = middle : high = middle;
    }
    const length = from[high] - from[low];
    return length === 0 ? to[low] : to[low] + (value - from[low]) / length * (to[high] - to[low]);
}
