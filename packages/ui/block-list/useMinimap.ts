import {onBeforeUnmount, onMounted, reactive, Ref, watch} from "vue";
import {layoutMinimap, MinimapLayoutOptions, MinimapScale} from "./minimap";
import {BlockSkeleton} from "./types";

/** Rectangles in coordinates of the scroll content */
export interface MinimapBlock
{
    uuid: string;
    depth: number;
    top: number;
    /** End of the header, where the name is */
    header: number;
    bottom: number;
    left: number;
    right: number;
}

export interface MinimapField
{
    skeleton: BlockSkeleton;
    top: number;
    bottom: number;
    left: number;
    right: number;
}

export interface MinimapState
{
    blocks: MinimapBlock[];
    fields: MinimapField[];
    scale: MinimapScale;
    /** Size of the scroll content */
    contentWidth: number;
    contentHeight: number;
    /** Size of the minimap */
    width: number;
    height: number;
    /** The minimap scrolls by this when its content is taller than itself */
    offset: number;
    scrollTop: number;
    clientHeight: number;
}

/**
 * Measures the blocks of the list and keeps the minimap in sync with scrolling and resizing.
 */
export function useMinimap(
    scroller: Ref<HTMLElement | undefined>,
    minimap: Ref<HTMLElement | undefined>,
    enabled: () => boolean,
    layoutOptions: Partial<MinimapLayoutOptions> = {},
)
{
    const state = reactive<MinimapState>({
        blocks: [], fields: [], scale: new MinimapScale([0], [0]),
        contentWidth: 1, contentHeight: 1, width: 0, height: 0, offset: 0, scrollTop: 0, clientHeight: 0,
    });
    let frame = 0;
    let resizeObserver: ResizeObserver | null = null;
    let mutationObserver: MutationObserver | null = null;

    function relative(element: Element, origin: DOMRect, scrollTop: number): {top: number, bottom: number, left: number, right: number}
    {
        const rect = element.getBoundingClientRect();
        return {
            top: rect.top - origin.top + scrollTop,
            bottom: rect.bottom - origin.top + scrollTop,
            left: rect.left - origin.left,
            right: rect.right - origin.left,
        };
    }

    function measure(): void
    {
        frame = 0;
        const element = scroller.value;
        const map = minimap.value;
        if (!element || !map || !enabled()) {
            return;
        }

        const origin = element.getBoundingClientRect();
        const scrollTop = element.scrollTop;

        state.blocks = Array.from(element.querySelectorAll<HTMLElement>('[data-block-uuid]')).map((node) => {
            let depth = 0;
            for (let parent = node.parentElement?.closest('[data-block-uuid]'); parent; parent = parent.parentElement?.closest('[data-block-uuid]')) {
                depth++;
            }
            const rect = relative(node, origin, scrollTop);
            const header = node.querySelector(':scope > .block-header');
            return {uuid: node.dataset.blockUuid, depth, ...rect, header: header ? relative(header, origin, scrollTop).bottom : rect.top};
        });
        state.fields = Array.from(element.querySelectorAll<HTMLElement>('[data-block-skeleton]'))
            .filter((node) => node.dataset.blockSkeleton !== 'none')
            .map((node) => ({skeleton: node.dataset.blockSkeleton as BlockSkeleton, ...relative(node, origin, scrollTop)}));

        state.contentWidth = Math.max(1, element.clientWidth);
        state.contentHeight = Math.max(1, element.scrollHeight);
        state.width = map.clientWidth;
        state.height = map.clientHeight;
        state.scale = layoutMinimap(state.blocks, state.contentHeight, state.height, layoutOptions);
        sync();
    }

    /** Only the scroll position changed */
    function sync(): void
    {
        const element = scroller.value;
        if (!element) {
            return;
        }
        state.scrollTop = element.scrollTop;
        state.clientHeight = element.clientHeight;
        const overflow = state.scale.total - state.height;
        const scrollable = element.scrollHeight - element.clientHeight;
        state.offset = overflow > 0 && scrollable > 0 ? overflow * element.scrollTop / scrollable : 0;
    }

    function schedule(): void
    {
        if (!frame) {
            frame = requestAnimationFrame(measure);
        }
    }

    /** Position in the minimap, relative to its visible top */
    function toMinimap(y: number): number
    {
        return state.scale.toMini(y) - state.offset;
    }

    function toMinimapX(x: number): number
    {
        return x / state.contentWidth * state.width;
    }

    /** Position in the scroll content of a point of the viewport, or null if it is outside of the minimap */
    function toContent(clientX: number, clientY: number): {x: number, y: number} | null
    {
        const rect = minimap.value?.getBoundingClientRect();
        if (!rect || !enabled() || clientX < rect.left || clientX > rect.right || clientY < rect.top || clientY > rect.bottom) {
            return null;
        }
        return {
            x: (clientX - rect.left) / Math.max(1, rect.width) * state.contentWidth,
            y: state.scale.toReal(clientY - rect.top + state.offset),
        };
    }

    function observe(): void
    {
        disconnect();
        if (!scroller.value || !enabled()) {
            return;
        }
        resizeObserver = new ResizeObserver(schedule);
        resizeObserver.observe(scroller.value);
        if (scroller.value.firstElementChild) {
            resizeObserver.observe(scroller.value.firstElementChild);
        }
        if (minimap.value) {
            resizeObserver.observe(minimap.value);
        }
        // Reordering may keep the height. Attributes are left out, hovering changes classes all the time
        mutationObserver = new MutationObserver(schedule);
        mutationObserver.observe(scroller.value, {childList: true, subtree: true});
        scroller.value.addEventListener('scroll', sync, {passive: true});
        schedule();
    }

    function disconnect(): void
    {
        resizeObserver?.disconnect();
        mutationObserver?.disconnect();
        scroller.value?.removeEventListener('scroll', sync);
        resizeObserver = mutationObserver = null;
    }

    onMounted(observe);
    watch([scroller, minimap, enabled], observe, {flush: 'post'});
    onBeforeUnmount(() => {
        disconnect();
        cancelAnimationFrame(frame);
    });

    return {state, measure: schedule, toMinimap, toMinimapX, toContent};
}

export type Minimap = ReturnType<typeof useMinimap>;
