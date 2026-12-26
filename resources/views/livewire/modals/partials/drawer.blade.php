@include('wirechat::livewire.modals.partials.dialog')

entriesProperty: 'drawerComponents',
activeProperty: 'activeDrawerComponent',
showActiveComponent: true,
previousDrawerComponent: false,
transitioningDrawerComponent: false,
drawerComponentTransitionDirection: 'forward',
drawerComponentTransitionPhase: 'idle',
drawerComponentTransitionTimeout: null,
transitionFrame: null,

get activeDrawerComponent() {
    return this.activeId;
},
wrapTab(event) {
    if (this.settingsWindow) return; // The full-page dialog has an Alpine focus trap.
    const items = [...this.$el.querySelectorAll(this.focusable)]
        .filter(item => !item.closest('[inert]') && item.getClientRects().length > 0);
    if (!items.length) return;

    const edge = event.shiftKey ? items[0] : items[items.length - 1];
    if (document.activeElement === edge || document.activeElement === this.$el) {
        event.preventDefault();
        items[event.shiftKey ? items.length - 1 : 0].focus();
    }
},
stopTransition() {
    cancelAnimationFrame(this.transitionFrame);
    clearTimeout(this.drawerComponentTransitionTimeout);
    this.previousDrawerComponent = false;
    this.transitioningDrawerComponent = false;
    this.drawerComponentTransitionPhase = 'idle';
},
transition(from, id, back, entry) {
    this.configureWindow?.(entry);
    if (!from || from === id) return;

    this.previousDrawerComponent = from;
    this.transitioningDrawerComponent = true;
    this.drawerComponentTransitionDirection = back ? 'back' : 'forward';
    this.drawerComponentTransitionPhase = 'start';
    this.transitionFrame = requestAnimationFrame(() => {
        this.transitionFrame = requestAnimationFrame(() => {
            this.drawerComponentTransitionPhase = 'end';
        });
    });
    this.drawerComponentTransitionTimeout = setTimeout(() => this.stopTransition(), 300);
},
shouldShowDrawerComponent(id) {
    return this.activeDrawerComponent === id || this.previousDrawerComponent === id;
},
drawerComponentTransitionClasses(id) {
    const isActive = this.activeDrawerComponent === id;
    const isPrevious = this.previousDrawerComponent === id;
    const forward = this.drawerComponentTransitionDirection === 'forward';

    if (!this.transitioningDrawerComponent) {
        return isActive ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0';
    }
    if (this.drawerComponentTransitionPhase === 'start') {
        if (isActive) return forward ? 'translate-x-full opacity-100' : '-translate-x-full opacity-100';
        return isPrevious ? 'translate-x-0 opacity-100' : 'translate-x-full opacity-0';
    }
    if (isActive) return 'translate-x-0 opacity-100';
    if (isPrevious) return forward ? '-translate-x-full opacity-100' : 'translate-x-full opacity-100';
    return 'translate-x-full opacity-0';
},
