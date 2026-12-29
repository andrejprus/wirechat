// First, so that nothing installs on a page that already runs the other runtime.
import './ui/guard';
import { installAppearance } from './appearance';
import './wirechat/long-press';
import './wirechat/select';
import { register } from './wirechat/alpine';
import { fadeLoadedMedia, settleNavigatedPages } from './wirechat/fade';
import { showFailedRequests, wirechatFailure } from './wirechat/failures';
import { showPendingSkeletons } from './wirechat/pending';
import { wirechatAccess } from './wirechat/access';
import { wirechatActions } from './wirechat/actions';
import { wirechatAlertWatch } from './wirechat/alert-watch';
import { wirechatAvatar } from './wirechat/avatar';
import { wirechatCalendar } from './wirechat/calendar';
import { wirechatChatLock, wirechatPinForm } from './wirechat/chat-lock';
import { wirechatChat } from './wirechat/chat';
import { wirechatAutoLoad } from './wirechat/auto-load';
import { wirechatChats } from './wirechat/chats';
import { wirechatListChanges } from './wirechat/changes';
import { wirechatChatMenu } from './wirechat/chat-menu';
import { wirechatAttachments, wirechatComposer, wirechatDraft, wirechatEditor } from './wirechat/composer';
import { wirechatListIcon } from './wirechat/list-icon';
import { wirechatClamp, wirechatSplitCounter } from './wirechat/message-split';
import { styleConfirms, wirechatConfirm } from './wirechat/confirm';
import { wirechatCopy } from './wirechat/copy';
import { wirechatDeleteMessage } from './wirechat/delete-message';
import { ChatDrawer, ChatListDrawer, WirechatModal } from './wirechat/dialog';
import { wirechatDropGuard, wirechatDropZone } from './wirechat/drop-zone';
import { renewExpiredLinks } from './wirechat/expired-links';
import { wirechatToast, wirechatTooltip } from './wirechat/feedback';
import { wirechatGroupField, wirechatJoinRequests, wirechatMemberLimit, wirechatMemberRow, wirechatMembers, wirechatPreset } from './wirechat/groups';
import { wirechatHistory } from './wirechat/history';
import { wirechatLive } from './wirechat/live';
import { warnAboutExternalLinks } from './wirechat/links';
import { watchKeyboard } from './wirechat/keyboard';
import { localizeChatTimes } from './wirechat/local-time';
import { wirechatDropdown, wirechatPopover } from './wirechat/menus';
import { wirechatMentions } from './wirechat/mention';
import { wirechatNextUnread } from './wirechat/next-unread';
import { wirechatNotificationPermission, wirechatNotifications } from './wirechat/notifications';
import { wirechatMediaViewer } from './wirechat/media-viewer';
import { wirechatMemberCount } from './wirechat/member-count';
import { wirechatStatusEmoji } from './wirechat/status-emoji';
import { wirechatStatusExpiry } from './wirechat/status-expiry';
import { wirechatStatusWindow } from './wirechat/status-window';
import { wirechatActivity, wirechatPresence } from './wirechat/presence';
import { wirechatPlayer } from './wirechat/player';
import { wirechatRecorder } from './wirechat/recorder';
import { smoothMouseWheel } from './wirechat/scroll';
import { wirechatBackStep, wirechatSheet } from './wirechat/sheet';
import { wirechatScrollLatest } from './wirechat/scroll-latest';
import { wirechatSecretChat } from './wirechat/secret-loader';
import { wirechatQuote } from './wirechat/quote';
import { wirechatForward } from './wirechat/forward';
import { wirechatPhotoEditor } from './wirechat/photo-editor';
import { wirechatPins } from './wirechat/pins';
import { wirechatImportant } from './wirechat/important';
import { wirechatReactions } from './wirechat/reactions';
import { wirechatReadInfo } from './wirechat/read-info';
import { wirechatResultTabs } from './wirechat/result-tabs';
import { wirechatGlobalSearch, wirechatSearch } from './wirechat/search';
import { wirechatSharedMedia, wirechatSharedPreview } from './wirechat/shared-media';
import { wirechatAutoArchive, wirechatPreferences, wirechatPrivacy, wirechatRequestTabs, wirechatSettings } from './wirechat/settings';
import { wirechatVideo } from './wirechat/video';
import { wirechatInfoActions } from './wirechat/info';
import { ChatWidget, wirechatWidgetShell } from './wirechat/widget';

// The full page opts in before the first paint. Widgets inherit the host theme.
if (typeof document !== 'undefined' && document.documentElement?.dataset?.wirechatAppearance !== undefined) {
    installAppearance();
}

fadeLoadedMedia();
settleNavigatedPages();
smoothMouseWheel();
watchKeyboard();
showFailedRequests();
showPendingSkeletons();
renewExpiredLinks();
styleConfirms();
warnAboutExternalLinks();

register({
    wirechatListIcon,
    wirechatStatusEmoji,
    wirechatAccess,
    wirechatActions,
    wirechatAlertWatch,
    wirechatAvatar,
    wirechatCalendar,
    wirechatChat,
    wirechatChatLock,
    wirechatPinForm,
    wirechatChats,
    wirechatListChanges,
    wirechatChatMenu,
    wirechatHistory,
    wirechatComposer,
    wirechatConfirm,
    wirechatCopy,
    wirechatDeleteMessage,
    wirechatDraft,
    wirechatSplitCounter,
    wirechatClamp,
    wirechatEditor,
    wirechatFailure,
    wirechatAttachments,
    wirechatAutoArchive,
    wirechatDropGuard,
    wirechatDropZone,
    wirechatPlayer,
    wirechatPresence,
    wirechatMediaViewer,
    wirechatMemberCount,
    wirechatStatusExpiry,
    wirechatStatusWindow,
    wirechatActivity,
    wirechatRecorder,
    wirechatScrollLatest, wirechatSheet, wirechatBackStep,
    wirechatSecretChat,
    wirechatAutoLoad,
    wirechatGroupField,
    wirechatInfoActions,
    wirechatJoinRequests,
    wirechatMemberLimit,
    wirechatMembers,
    wirechatMemberRow,
    wirechatPreset,
    wirechatLive,
    wirechatDropdown,
    wirechatPopover,
    wirechatMentions,
    wirechatPhotoEditor,
    wirechatNextUnread,
    wirechatNotificationPermission,
    wirechatNotifications,
    wirechatPreferences,
    wirechatPrivacy,
    wirechatQuote,
    wirechatForward,
    wirechatPins,
    wirechatImportant,
    wirechatReactions,
    wirechatReadInfo,
    wirechatResultTabs,
    wirechatSearch,
    wirechatGlobalSearch,
    wirechatSharedMedia,
    wirechatSharedPreview,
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
}, {
    // Published history methods may run in a Livewire script outside x-data.
    wirechatLocalTime: () => localizeChatTimes,
});
