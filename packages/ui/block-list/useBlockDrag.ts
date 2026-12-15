import {onBeforeUnmount, Ref} from "vue";
import {BlockListContext} from "./context";
import {BlockNode, DropTarget} from "./types";
import {Minimap} from "./useMinimap";

const THRESHOLD = 4;
const EDGE = 48;
const MAX_SPEED = 18;
/** Half of the gap between two blocks, where the drop line is drawn */
const LINE_OFFSET = 6;

/**
 * Moves blocks by pointer, from the drag handle in the list or from a label in the minimap.
 * Both use the same drop logic: a point of the minimap is converted into the list first.
 */
export function useBlockDrag(context: BlockListContext, scroller: Ref<HTMLElement | undefined>, minimap: Minimap)
{
    let start = {x: 0, y: 0};
    let pointer = {x: 0, y: 0};
    let pending: BlockNode | null = null;
    let click: (() => void) | undefined;
    let frame = 0;

    function startDrag(node: BlockNode, event: PointerEvent, onClick?: () => void): void
    {
        if (event.button !== 0) {
            return;
        }
        event.preventDefault();
        pending = node;
        click = onClick;
        start = pointer = {x: event.clientX, y: event.clientY};
        window.addEventListener('pointermove', onMove);
        window.addEventListener('pointerup', onUp);
        window.addEventListener('pointercancel', cancel);
        window.addEventListener('keydown', onKey, true);
    }

    function onMove(event: PointerEvent): void
    {
        pointer = {x: event.clientX, y: event.clientY};
        if (!context.drag.active) {
            if (Math.hypot(pointer.x - start.x, pointer.y - start.y) < THRESHOLD) {
                return;
            }
            context.drag.active = true;
            context.drag.node = pending;
            document.documentElement.classList.add('is-block-dragging');
            frame = requestAnimationFrame(autoScroll);
        }
        context.drag.x = pointer.x;
        context.drag.y = pointer.y;
        updateTarget();
    }

    function onUp(): void
    {
        const {active, node, target} = context.drag;
        const onClick = click;
        cleanup();
        if (active && node && target) {
            context.moveTo(node, target.list, target.index);
        } else if (!active) {
            onClick?.();
        }
    }

    function onKey(event: KeyboardEvent): void
    {
        if (event.key === 'Escape') {
            event.preventDefault();
            event.stopPropagation();
            cancel();
        }
    }

    function cancel(): void
    {
        cleanup();
    }

    function cleanup(): void
    {
        window.removeEventListener('pointermove', onMove);
        window.removeEventListener('pointerup', onUp);
        window.removeEventListener('pointercancel', cancel);
        window.removeEventListener('keydown', onKey, true);
        cancelAnimationFrame(frame);
        document.documentElement.classList.remove('is-block-dragging');
        Object.assign(context.drag, {active: false, node: null, target: null});
        pending = null;
        click = undefined;
    }

    /** Scroll the list while the pointer is near its upper or lower edge */
    function autoScroll(): void
    {
        const element = scroller.value;
        if (!context.drag.active || !element) {
            return;
        }
        const rect = element.getBoundingClientRect();
        const insideX = pointer.x >= rect.left && pointer.x <= rect.right;
        let speed = 0;
        if (insideX && pointer.y < rect.top + EDGE) {
            speed = -MAX_SPEED * Math.min(1, (rect.top + EDGE - pointer.y) / EDGE);
        } else if (insideX && pointer.y > rect.bottom - EDGE) {
            speed = MAX_SPEED * Math.min(1, (pointer.y - rect.bottom + EDGE) / EDGE);
        }
        if (speed !== 0) {
            element.scrollTop += speed;
            updateTarget();
        }
        frame = requestAnimationFrame(autoScroll);
    }

    function updateTarget(): void
    {
        const element = scroller.value;
        const node = context.drag.node;
        if (!element || !node) {
            return;
        }
        const point = minimap.toContent(pointer.x, pointer.y) ?? toScrollContent(element, pointer.x, pointer.y);
        context.drag.target = targetAt(context, element, node, point.x, point.y);
    }

    onBeforeUnmount(cleanup);

    return {startDrag};
}

function toScrollContent(element: HTMLElement, clientX: number, clientY: number): {x: number, y: number}
{
    const rect = element.getBoundingClientRect();
    return {
        x: Math.max(0, Math.min(rect.width, clientX - rect.left)),
        y: Math.max(0, Math.min(rect.height, clientY - rect.top)) + element.scrollTop,
    };
}

function relative(element: Element, origin: DOMRect, scrollTop: number)
{
    const rect = element.getBoundingClientRect();
    return {top: rect.top - origin.top + scrollTop, bottom: rect.bottom - origin.top + scrollTop, left: rect.left - origin.left, right: rect.right - origin.left};
}

/**
 * The deepest list under the point which accepts the block, and the index between its blocks.
 * Lists inside of the dragged block are skipped.
 */
function targetAt(context: BlockListContext, element: HTMLElement, node: BlockNode, x: number, y: number): DropTarget | null
{
    const origin = element.getBoundingClientRect();
    const scrollTop = element.scrollTop;
    const dragged = element.querySelector(`[data-block-uuid="${node.uuid}"]`);
    const lists = Array.from(element.querySelectorAll<HTMLElement>('[data-block-list]'))
        .filter((list) => !dragged?.contains(list))
        .map((list) => ({element: list, rect: relative(list, origin, scrollTop)}));

    const containing = lists.filter(({rect}) => x >= rect.left && x <= rect.right && y >= rect.top && y <= rect.bottom).reverse();
    // The root list catches points outside of all lists
    const candidates = [...containing, lists[0]].filter(Boolean);

    for (const candidate of candidates) {
        const list = context.nodeOf(candidate.element.dataset.blockList);
        if (!list || !context.isAllowed(list, node.name ?? '')) {
            continue;
        }

        const items = Array.from(candidate.element.querySelectorAll<HTMLElement>(':scope > .block-list-items > [data-block-uuid]'));
        const rects = items.map((item) => relative(item, origin, scrollTop));
        const index = rects.filter((rect) => (rect.top + rect.bottom) / 2 < y).length;

        const current = items.findIndex((item) => item === dragged);
        if (current >= 0 && (index === current || index === current + 1)) {
            // Would stay where it is
            return null;
        }

        let top: number;
        if (rects.length === 0) {
            top = candidate.rect.top + LINE_OFFSET;
        } else if (index < rects.length) {
            top = rects[index].top - LINE_OFFSET;
        } else {
            top = rects[rects.length - 1].bottom + LINE_OFFSET;
        }
        return {list, index, top, left: candidate.rect.left, width: candidate.rect.right - candidate.rect.left};
    }
    return null;
}
