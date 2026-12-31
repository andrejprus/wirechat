// The types of "#wirechat/ui", which global-runtime.mjs makes from the runtime of the page:
// the "ui" object of ui/boot.ts, and register().

export declare const revision: typeof import('../../ui/revision').UI_REVISION;
export declare const Skeleton: typeof import('../../ui/kit/Skeleton.vue').default;
export declare const UiError: typeof import('../../ui/core/errors').UiError;
export declare const client: typeof import('../../ui/core/http').client;
export declare const emit: typeof import('../../ui/core/bridge').emit;
export declare const on: typeof import('../../ui/core/bridge').on;
export declare const queue: typeof import('../../ui/core/queue').queue;
export declare const remember: typeof import('../../ui/core/memory').remember;
export declare const recall: typeof import('../../ui/core/memory').recall;
export declare const forget: typeof import('../../ui/core/memory').forget;
export declare const purge: typeof import('../../ui/core/memory').purge;
export declare const useScreen: typeof import('../../ui/core/mount').useScreen;
export declare const useStrings: typeof import('../../ui/core/strings').useStrings;

export declare const register: typeof import('../../ui/core/mount').register;
