/*
 * The chat list and an open chat are two routes of one application. A route whose screen is not
 * Vue is a page load, and so is every way out: no soft navigation on, from or towards a Vue screen.
 */

import { defineComponent, shallowRef, type App } from 'vue';
import { createRouter, createWebHistory, type Router, type RouteRecordRaw } from 'vue-router';
import { openChatsWith } from '../../wirechat/alerts';
import { followRouter } from '../../wirechat/layers';

export interface ChatPaths {
    listPath: string | null;
    /** With "__chat__" where the id of the chat goes. */
    chatPath: string | null;
    /** Whether an open chat is a Vue screen too. */
    drawsChat: boolean;
}

/** The chat of the address while this page routes by itself, and undefined where it does not. */
export const routedChat = shallowRef<{ id: string | null }>();

let routing: { router: Router; listPath: string | null } | undefined;

/** To the list without a page load. False where the page does not route there. */
export function openList(): boolean {
    if (!routing?.listPath) return false;
    void routing.router.push(routing.listPath);

    return true;
}

// The screens are mounted by themselves: a route draws nothing.
const Nothing = defineComponent({ render: () => null });

/*
 * vue-router fills an entry only where it has no state at all, and ours may hold the marks of the
 * page already. Without its own fields its next move would write a wrong address.
 */
function seedHistory() {
    const state = window.history.state as Record<string, unknown> | null;
    if (!state || (typeof state.current === 'string' && typeof state.position === 'number')) return;

    window.history.replaceState({
        ...state,
        back: null,
        current: window.location.pathname + window.location.search + window.location.hash,
        forward: null,
        position: window.history.length - 1,
        replaced: true,
        scroll: null,
    }, '');
}

function leave(event: Event) {
    // The layers stop a visit of their own to take their entries away first, and ask again.
    if (event.defaultPrevented) return;
    const { url, history } = (event as CustomEvent<{ url: URL; history: boolean }>).detail;
    event.preventDefault();
    // Back and Forward are at their address already.
    if (history) window.location.reload();
    else window.location.assign(url);
}

export function routeChats(app: App, { listPath, chatPath, drawsChat }: ChatPaths): () => void {
    seedHistory();
    const history = createWebHistory();
    const routes: RouteRecordRaw[] = [{ path: '/:rest(.*)*', component: Nothing }];
    if (listPath) routes.push({ path: listPath, component: Nothing });
    if (chatPath) routes.push({ name: 'chat', path: chatPath.replace('__chat__', ':conversation'), component: Nothing });

    const router = createRouter({ history, routes });
    // Before the router is used, so that its first route also waits out a layer's entry left by a reload.
    const unfollow = followRouter(router);
    // Reached by Back where the chat is not drawn here: the address stands, the page is loaded.
    router.afterEach((to) => {
        if (to.name === 'chat' && !drawsChat) window.location.reload();
        else routedChat.value = { id: to.name === 'chat' ? String(to.params.conversation) : null };
    });
    app.use(router);
    routing = { router, listPath };

    const stopOpening = openChatsWith((url) => {
        const to = new URL(url, window.location.href);
        const path = to.pathname + to.search + to.hash;
        if (drawsChat && to.origin === window.location.origin && router.resolve(path).name === 'chat') void router.push(path);
        else window.location.assign(to.href);
    });
    document.addEventListener('livewire:navigate', leave);

    return () => {
        routing = undefined;
        routedChat.value = undefined;
        document.removeEventListener('livewire:navigate', leave);
        stopOpening();
        unfollow();
        history.destroy();
    };
}
