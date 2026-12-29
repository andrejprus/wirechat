<script setup lang="ts">
/**
 * Twin of x-wirechat::dropdown with the behaviour of wirechatDropdown, for a menu or a list of
 * choices that hangs from its trigger. A message's menu in the top layer is not one of them.
 * Attributes go to the panel. With "match-trigger" the panel is one box with its trigger.
 */
import { nextTick, onBeforeUnmount, onMounted, ref, useTemplateRef, watch } from 'vue';
import type { Stop } from '../../wirechat/alpine';
import { focusInPlace } from '../../wirechat/dom';
import { followLayer } from '../../wirechat/layers';
import { followViewport, roomBeside } from '../../wirechat/place';

defineOptions({ inheritAttrs: false });

const props = withDefaults(defineProps<{ matchTrigger?: boolean; triggerClass?: string }>(), { matchTrigger: false, triggerClass: '' });

defineSlots<{
    trigger(props: { open: boolean; openChoices: () => void }): unknown;
    content(): unknown;
}>();

/** Kept from the edges of what the panel is seen in. */
const EDGE = 5;

const root = useTemplateRef<HTMLElement>('root');
const trigger = useTemplateRef<HTMLElement>('trigger');
const panel = useTemplateRef<HTMLElement>('panel');
const open = ref(false);
let layer: ReturnType<typeof followLayer> | undefined;
let unfollow: Stop | undefined;

/** The viewport, cut down by every box around the element that hides or scrolls what sticks out. */
function seen(element: Element) {
    const bounds = { top: 0, left: 0, right: document.documentElement.clientWidth, bottom: document.documentElement.clientHeight };
    for (let box = element.parentElement; box && box !== document.documentElement; box = box.parentElement) {
        const { overflowX, overflowY } = getComputedStyle(box);
        if (overflowX === 'visible' && overflowY === 'visible') continue;
        const rect = box.getBoundingClientRect();
        bounds.top = Math.max(bounds.top, rect.top);
        bounds.left = Math.max(bounds.left, rect.left);
        bounds.right = Math.min(bounds.right, rect.right);
        bounds.bottom = Math.min(bounds.bottom, rect.bottom);
    }

    return bounds;
}

/** No taller than the room beside the trigger, below it unless only the room above holds more of it. */
function place() {
    const anchor = root.value;
    const menu = panel.value;
    if (!open.value || !anchor || !menu || !trigger.value) return;

    const room = roomBeside(trigger.value);
    menu.style.maxHeight = Math.max(120, Math.max(room.above, room.below)) + 'px';

    const box = anchor.getBoundingClientRect();
    const bounds = seen(anchor);
    const height = menu.offsetHeight;
    const over = box.top - bounds.top - height;
    const under = bounds.bottom - box.bottom - height;
    const above = under < 0 && over > under;
    const centred = props.matchTrigger ? 0 : (box.width - menu.offsetWidth) / 2;
    const left = Math.max(bounds.left + EDGE - box.left, Math.min(centred, bounds.right - EDGE - box.left - menu.offsetWidth));

    Object.assign(menu.style, {
        position: 'absolute',
        left: (props.matchTrigger ? 0 : left) + 'px',
        top: (above ? -height : box.height) + 'px',
    });
    // The joined corners follow the side.
    if (props.matchTrigger) anchor.dataset.wcSide = above ? 'top' : 'bottom';
}

watch(open, async shown => {
    layer?.set(shown);
    unfollow?.();
    unfollow = undefined;
    if (!shown) return;
    // Once the panel is shown: a hidden one has no size to place.
    await nextTick();
    if (!open.value) return;
    place();
    unfollow ??= followViewport(place);
});

function focusTrigger() {
    focusInPlace(trigger.value?.querySelector<HTMLElement>('button, a[href], [tabindex]'));
}

function toggle() {
    open.value = !open.value;
    // WebKit does not focus a clicked button. Escape has to start inside the dropdown,
    // or the widget around it takes the key and closes the chat.
    if (open.value) focusTrigger();
}

/** Opens a list of choices from its trigger, on the chosen one. */
function openChoices() {
    open.value = true;
    void nextTick(() => requestAnimationFrame(() => {
        root.value?.querySelector<HTMLElement>('[role="radio"][tabindex="0"]')?.focus();
    }));
}

function escape(event: KeyboardEvent) {
    if (!open.value) return;
    open.value = false;
    focusTrigger();
    event.stopPropagation();
}

/*
 * Before the choice itself is told: what it starts may disable the trigger, which could then no
 * longer take the focus. A keyboard click has no detail, and the trigger is where a window that
 * the choice opens returns the focus to.
 */
function select(event: MouseEvent) {
    open.value = false;
    if (event.detail === 0) focusTrigger();
}

function outside(event: MouseEvent) {
    const element = root.value;
    const target = event.target;
    if (!element || !(target instanceof Node) || element.contains(target) || !target.isConnected) return;
    if (element.offsetWidth || element.offsetHeight) open.value = false;
}

onMounted(() => {
    layer = followLayer(root.value!, () => { open.value = false; });
    document.addEventListener('click', outside);
});
onBeforeUnmount(() => {
    document.removeEventListener('click', outside);
    unfollow?.();
    layer?.stop();
});
</script>

<template>
    <div ref="root" data-wc-menu-anchor class="relative" @keydown.escape="escape" @close.stop="open = false">
        <div ref="trigger" class="flex items-center justify-center" :class="triggerClass" @click="toggle">
            <slot name="trigger" :open="open" :open-choices="openChoices" />
        </div>

        <div v-show="open" ref="panel" v-bind="$attrs" :data-wc-attached="matchTrigger ? '' : null"
            class="wc-dropdown-panel wc-popup absolute z-50 origin-top border-zinc-200 bg-white p-1 wc-shadow-raised dark:border-zinc-700 dark:bg-zinc-900"
            :class="matchTrigger ? 'w-full' : 'mt-2 w-max max-w-[calc(100vw-2rem)] min-w-48 rounded-xl border'"
            @click.capture="select">
            <div>
                <slot name="content" />
            </div>
        </div>
    </div>
</template>
