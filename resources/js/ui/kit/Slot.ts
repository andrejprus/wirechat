import { h, type FunctionalComponent } from 'vue';
import { slot } from '../core/mount';
import type { SlotEntry } from '../core/slots';

/**
 * Draws what the application declared for a place of the panel (slots.ts), and nothing for a name
 * that nobody registered. It is asked again when a component is registered later.
 */
const Slot: FunctionalComponent<{ name: string; data: SlotEntry['data'] }> = ({ name, data }) => {
    const component = slot(name);

    return component ? h(component, { data }) : null;
};

Slot.props = ['name', 'data'];

export default Slot;
