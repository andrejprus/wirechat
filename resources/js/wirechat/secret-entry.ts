import { wirechatSecretChat } from './secret-chat';

// Return the factory to its own classic script element. No controller or
// conversation state is shared between pages or published on window.
export type SecretPage = ReturnType<typeof wirechatSecretChat>;
export type SecretScript = HTMLScriptElement & { provider?: typeof wirechatSecretChat };
const script = document.currentScript as SecretScript | null;
if (script) script.provider = wirechatSecretChat;
