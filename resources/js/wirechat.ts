import { installAppearance } from './appearance';
import { register } from './wirechat/alpine';
import { wirechatAccess } from './wirechat/access';
import { wirechatActions } from './wirechat/actions';
import { wirechatChat } from './wirechat/chat';
import { wirechatChats } from './wirechat/chats';
import { wirechatAttachments, wirechatComposer, wirechatDraft, wirechatEditor } from './wirechat/composer';
import { wirechatCopy } from './wirechat/copy';
import { ChatDrawer, ChatListDrawer, WirechatModal } from './wirechat/dialog';
import { wirechatToast, wirechatTooltip } from './wirechat/feedback';
import { wirechatJoinRequests, wirechatMemberLimit, wirechatMembers, wirechatPreset } from './wirechat/groups';
import { wirechatHistory } from './wirechat/history';
import { wirechatLive } from './wirechat/live';
import { wirechatDropdown, wirechatPopover } from './wirechat/menus';
import { wirechatNotifications } from './wirechat/notifications';
import { wirechatPreferences, wirechatRequestTabs, wirechatSettings } from './wirechat/settings';
import { wirechatVideo } from './wirechat/video';
import { ChatWidget, wirechatWidgetShell } from './wirechat/widget';

// The full page opts in before the first paint. Widgets inherit the host theme.
if (typeof document !== 'undefined' && document.documentElement?.dataset?.wirechatAppearance !== undefined) {
    installAppearance();
}

register({
    wirechatAccess,
    wirechatActions,
    wirechatChat,
    wirechatChats,
    wirechatHistory,
    wirechatComposer,
    wirechatCopy,
    wirechatDraft,
    wirechatEditor,
    wirechatAttachments,
    wirechatJoinRequests,
    wirechatMemberLimit,
    wirechatMembers,
    wirechatPreset,
    wirechatLive,
    wirechatDropdown,
    wirechatPopover,
    wirechatNotifications,
    wirechatPreferences,
    wirechatRequestTabs,
    wirechatSettings,
    wirechatToast,
    wirechatTooltip,
    wirechatVideo,
    wirechatWidgetShell,
    ChatWidget,
    ChatDrawer,
    ChatListDrawer,
    WirechatModal,
});
