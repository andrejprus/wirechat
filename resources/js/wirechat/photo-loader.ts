import { localScript } from './local-script';
import type { PhotoScript } from './photo-tools';

declare const __WIRECHAT_PHOTO_VERSION__: string;

export const loadPhotoTools = localScript(() => 'photo/tools.min.js?v=' + __WIRECHAT_PHOTO_VERSION__, (script: PhotoScript) => script.tools);
