// Ticks for the message sound. A page nobody looks at runs its own timers only
// once a minute; a worker's are not slowed down.
setInterval(() => self.postMessage(null), 2000);
