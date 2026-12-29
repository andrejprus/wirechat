// The screens of the package, each by the name that data-wc-vue asks for.
import { register } from '../core/mount';
import ChatList from './settings/ChatList.vue';

register('settings.chat-list', ChatList);
