import { focusInPlace } from './dom';
import { component, type Stop } from './alpine';
import { fitField, pressedArrowUp, submitsOnEnter } from './composer-keys';
import { keepResending, type RetryWire } from './composer-retry';
import type { Composer } from './composer-wire';
import type { wirechatComposer } from './composer';
import { draftKey, keepDraft, type SendName } from './draft';
import { newToken } from './token';

type ComposerState = ReturnType<typeof wirechatComposer>;

/** How long a tap on the heart still repeats one that got no answer. */
const heartRepeat = 5 * 60_000;

export function wirechatDraft(body?: string | null) {
    let stopMorph: Stop | undefined;
    let stopKeeping: Stop | undefined;
    let stop: Stop | undefined;
    let sizes: ResizeObserver | undefined;
    let frame: number | undefined;
    let kept: ReturnType<typeof keepDraft> | undefined;
    let retry: ReturnType<typeof keepResending> | undefined;
    const name: SendName = {};
    let heart: { token: string; at: number } | undefined;
    return component<Composer & RetryWire, ComposerState & { $refs: { body: HTMLTextAreaElement } }>()({
        // Older published forms pass an entangled body. New forms bind the wire
        // property directly, so a detached widget has no second draft to sync.
        body,
        hearting: false,
        init() {
            // An accepted send empties the composer in the answer to its own request, and one the
            // server finds stored in the answer to any. What was typed since stays.
            stopKeeping = this.$wire.interceptMessage(({ onSend, onSuccess }) => {
                let submitted: string | undefined;
                onSend(() => { submitted = this.$refs.body?.value });
                onSuccess(({ onSync }) => {
                    // In the same Alpine transaction as the answer, before the next queued update.
                    const input = this.$refs.body;
                    const next = input?.value;
                    if (submitted === undefined || !input?.isConnected || !next || next === submitted) return;
                    onSync(() => {
                        if (this.$wire.body === null) this.$wire.body = next;
                    });
                });
            });
            // Only an accepted send changes the attempt, also one found already stored.
            this.$watch('$wire.sendAttempt', () => {
                heart = undefined;
                if (this.sending) return;
                name.value = undefined;
                this.$nextTick(() => kept?.delivered());
            });
            // Resetting a multiline draft to one row during a morph can
            // briefly expose an unread message and clamp the scroll offset.
            stopMorph = this.$wire.$hook?.('morph', ({ toEl }) => {
                const input = this.$refs.body;
                if (!input?.id || !input.style.height) return;
                // Views published by earlier releases carry only the reference.
                const next = toEl.querySelector<HTMLTextAreaElement>('textarea[data-wc-composer-body], textarea[x-ref="body"]');
                if (next?.id === input.id && !next.style.height) next.style.height = input.style.height;
            });
            // A deferred value restored after a visit changes without an input event.
            const resize = () => {
                if (frame !== undefined) return;
                frame = requestAnimationFrame(() => {
                    frame = undefined;
                    const input = this.$refs.body;
                    if (!input?.isConnected || !input.clientWidth) return;
                    if (input.value) this.resizeDraft();
                    else input.style.removeProperty('height');
                });
            };
            stop = this.$wire.$hook?.('morphed', resize);
            if ('ResizeObserver' in window) {
                let width = 0;
                sizes = new ResizeObserver(([entry]) => {
                    if (entry && width !== entry.contentRect.width) {
                        width = entry.contentRect.width;
                        resize();
                    }
                });
                // The field itself: the send button narrows it while the form keeps its width.
                sizes.observe(this.$refs.body);
            }
            resize();
            if (this.$refs.body) {
                retry = keepResending(this.$refs.body, this.$wire, {
                    // An open photo editor is still changing what a repeated send would carry.
                    busy: () => this.sending || Boolean(this.transfer.field) || this.$wire.editingMessageId != null
                        || Boolean(this.footer?.querySelector('[data-wc-photo-editor] dialog[open]')),
                    send: () => this.sendDraft(true),
                    waiting: value => { this.resending = value; },
                });
                // The cancel button of the notice.
                this.$watch('resending', () => { if (!this.resending) retry?.disarm(); });
            }
            const { wcDraftScope: scope, wcDraftChat: chat, wcDraftMarked: marked } = this.$el.dataset ?? {};
            if (!scope || !chat || !this.$refs.body) return;
            kept = keepDraft(draftKey(scope, chat), this.$refs.body, this.$wire, name, marked === '1');
            // After a visit restored by Back has put its own text in place.
            this.$nextTick(() => void kept?.restore(() => this.resizeDraft()));
        },
        destroy() {
            kept?.stop();
            retry?.stop();
            stopKeeping?.();
            stopMorph?.();
            stop?.();
            sizes?.disconnect();
            if (frame !== undefined) cancelAnimationFrame(frame);
        },
        focusDraft(event: Event) {
            if (event.target !== this.$wire.$el && event.target !== window) return;
            if (this.$wire.editingMessageId == null) focusInPlace(this.$refs.body);
            else focusInPlace(this.footer?.querySelector<HTMLTextAreaElement>('textarea[data-wc-edit-field]'));
        },
        resizeDraft() {
            fitField(this.$refs.body);
        },
        hasDraftContent() {
            const body = this.body === undefined ? this.$wire.body : this.body;
            return Boolean(body?.trim() || this.$wire.media.length || this.$wire.files.length);
        },
        sendOnEnter(event: KeyboardEvent) {
            if (submitsOnEnter(event)) this.sendDraft();
        },
        /** A tap after an unanswered one repeats that heart instead of adding one. */
        async sendHeart() {
            if (this.hearting || this.sending || this.transfer.field) return;
            this.hearting = true;
            if (!heart || Date.now() - heart.at > heartRepeat) heart = { token: newToken(), at: Date.now() };
            const wire = this.$wire;
            let rejected = false;
            const markRejected = () => { rejected = true };
            const stop = wire.interceptMessage('sendLike', ({ onCancel, onFailure, onError }) => {
                onCancel(markRejected);
                onFailure(markRejected);
                onError(markRejected);
            });
            wire.$set('likeToken', heart.token, false);
            try {
                await wire.sendLike();
                if (!rejected) heart = undefined;
            } catch (error) {
                if (!rejected) throw error;
            } finally {
                stop();
                this.hearting = false;
            }
        },
        /** The text on its way, and whether ArrowUp asked to edit it once it arrived. */
        submitted: undefined as string | undefined,
        editWhenSent: false,
        /** ArrowUp in an empty composer edits the last message. */
        editOnArrowUp(event: KeyboardEvent) {
            const input = this.$refs.body;
            if (!pressedArrowUp(event) || input.dataset.wcEditLast === undefined || this.transfer.field) return;
            // The sent text stays in the field until the server answers.
            if (this.sending) {
                if (input.value !== this.submitted) return;
                event.preventDefault();
                this.editWhenSent = true;
                return;
            }
            if (input.value || this.$wire.media.length || this.$wire.files.length) return;
            event.preventDefault();
            void this.editLast();
        },
        /** `repeated` for a send that goes again by itself. */
        async sendDraft(repeated = false) {
            if (this.transfer.field || this.sending) return;
            if (this.hasDraftContent()) {
                this.sending = true;
                const input = this.$refs.body;
                let rejected = false;
                const markRejected = () => { rejected = true };
                // Only a send without any answer is repeated.
                let lost = false;
                let sent: string | undefined;
                const started = Date.now();
                retry?.disarm();
                const stop = this.$wire.interceptMessage('sendMessage', ({ onCancel, onFailure, onError }) => {
                    onCancel(markRejected);
                    onFailure(() => { lost = true; markRejected(); });
                    onError(markRejected);
                    sent = retry?.mark();
                });
                const wire = this.$wire;
                const attempt = wire.sendAttempt;
                const draft = kept;
                // Before the name is read: a stored draft may give it its own.
                draft?.sending();
                wire.$set('sendToken', name.value ??= newToken(), false);
                this.submitted = input.value;
                this.editWhenSent = false;
                try {
                    await wire.sendMessage();
                } catch (error) {
                    // Livewire already reported the transport error or cancellation.
                    // Preserve its dialog and access recheck. Surface unrelated failures.
                    if (!rejected) throw error;
                } finally {
                    stop();
                    this.sending = false;
                    // Only the server changes the attempt, after accepting a message.
                    if (wire.sendAttempt !== attempt) name.value = undefined;
                    draft?.settle(wire.sendAttempt !== attempt);
                }
                if (lost && sent !== undefined) retry?.arm(sent, started, repeated);
                // Only when the message was accepted and nothing was written since.
                if (this.editWhenSent && wire.sendAttempt !== attempt && !wire.body && !wire.media.length && !wire.files.length) {
                    await this.editLast();
                }
                this.editWhenSent = false;
            }
        }
    });
}
