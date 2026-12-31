// The screens of the package, each by the name that data-wc-vue asks for.
import { register } from '../core/mount';
import { routeChats, type ChatPaths } from '../core/router';
import ChatScreen from './chat/ChatScreen.vue';
import ChatList from './chats/ChatList.vue';
import ChatListSettings from './settings/ChatList.vue';

register('settings.chat-list', ChatListSettings);
register('chats.chat', ChatScreen);
register('chats.list', ChatList, (app, { source }) => routeChats(app, source!.config as ChatPaths));
