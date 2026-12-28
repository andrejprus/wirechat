/** How far a scrolling box is from its end, in pixels. */
export const fromEnd = (box: Element) => box.scrollHeight - box.clientHeight - box.scrollTop;
