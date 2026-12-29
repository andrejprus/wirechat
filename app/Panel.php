<?php

namespace Wirechat\Wirechat;

use Closure;
use Wirechat\Wirechat\Panel\Concerns\HasActions;
use Wirechat\Wirechat\Panel\Concerns\HasAgeRestrictions;
use Wirechat\Wirechat\Panel\Concerns\HasAttachments;
use Wirechat\Wirechat\Panel\Concerns\HasAuth;
use Wirechat\Wirechat\Panel\Concerns\HasBroadcasting;
use Wirechat\Wirechat\Panel\Concerns\HasChatActions;
use Wirechat\Wirechat\Panel\Concerns\HasChatArchive;
use Wirechat\Wirechat\Panel\Concerns\HasChatLocks;
use Wirechat\Wirechat\Panel\Concerns\HasChatMiddleware;
use Wirechat\Wirechat\Panel\Concerns\HasChatsSearch;
use Wirechat\Wirechat\Panel\Concerns\HasColors;
use Wirechat\Wirechat\Panel\Concerns\HasColorTone;
use Wirechat\Wirechat\Panel\Concerns\HasContactLists;
use Wirechat\Wirechat\Panel\Concerns\HasConversationsQuery;
use Wirechat\Wirechat\Panel\Concerns\HasCountryRestrictions;
use Wirechat\Wirechat\Panel\Concerns\HasDateTimeFormats;
use Wirechat\Wirechat\Panel\Concerns\HasDeviceNotifications;
use Wirechat\Wirechat\Panel\Concerns\HasEmojiPicker;
use Wirechat\Wirechat\Panel\Concerns\HasFavicon;
use Wirechat\Wirechat\Panel\Concerns\HasGroupActions;
use Wirechat\Wirechat\Panel\Concerns\HasGroupInvitations;
use Wirechat\Wirechat\Panel\Concerns\HasGroupPasswords;
use Wirechat\Wirechat\Panel\Concerns\HasGroupRules;
use Wirechat\Wirechat\Panel\Concerns\HasGroups;
use Wirechat\Wirechat\Panel\Concerns\HasGroupSearch;
use Wirechat\Wirechat\Panel\Concerns\HasHeading;
use Wirechat\Wirechat\Panel\Concerns\HasHeart;
use Wirechat\Wirechat\Panel\Concerns\HasId;
use Wirechat\Wirechat\Panel\Concerns\HasImageThumbnails;
use Wirechat\Wirechat\Panel\Concerns\HasLayout;
use Wirechat\Wirechat\Panel\Concerns\HasLiveUpdates;
use Wirechat\Wirechat\Panel\Concerns\HasMembershipMessages;
use Wirechat\Wirechat\Panel\Concerns\HasMessageActions;
use Wirechat\Wirechat\Panel\Concerns\HasMessageLength;
use Wirechat\Wirechat\Panel\Concerns\HasMessageLinks;
use Wirechat\Wirechat\Panel\Concerns\HasMessageRequests;
use Wirechat\Wirechat\Panel\Concerns\HasMiddleware;
use Wirechat\Wirechat\Panel\Concerns\HasPhotoCompression;
use Wirechat\Wirechat\Panel\Concerns\HasPresence;
use Wirechat\Wirechat\Panel\Concerns\HasPrivacySettings;
use Wirechat\Wirechat\Panel\Concerns\HasRecordings;
use Wirechat\Wirechat\Panel\Concerns\HasReplyMarks;
use Wirechat\Wirechat\Panel\Concerns\HasRoutes;
use Wirechat\Wirechat\Panel\Concerns\HasSearchableAttributes;
use Wirechat\Wirechat\Panel\Concerns\HasSecretChats;
use Wirechat\Wirechat\Panel\Concerns\HasSettings;
use Wirechat\Wirechat\Panel\Concerns\HasStatuses;
use Wirechat\Wirechat\Panel\Concerns\HasUiExtensions;
use Wirechat\Wirechat\Panel\Concerns\HasUnreadIndicator;
use Wirechat\Wirechat\Panel\Concerns\HasUsersSearch;
use Wirechat\Wirechat\Panel\Concerns\HasVuePreview;
use Wirechat\Wirechat\Panel\Concerns\HasWebPushNotifications;
use Wirechat\Wirechat\Support\EvaluatesClosures;

class Panel
{
    use EvaluatesClosures;
    use HasActions;
    use HasAgeRestrictions;
    use HasAttachments;
    use HasAuth;
    use HasBroadcasting;
    use HasChatActions;
    use HasChatArchive;
    use HasChatLocks;
    use HasChatMiddleware;
    use HasChatsSearch;
    use HasColors;
    use HasColorTone;
    use HasContactLists;
    use HasConversationsQuery;
    use HasCountryRestrictions;
    use HasDateTimeFormats;
    use HasDeviceNotifications;
    use HasEmojiPicker;
    use HasFavicon;
    use HasGroupActions;
    use HasGroupInvitations;
    use HasGroupPasswords;
    use HasGroupRules;
    use HasGroups;
    use HasGroupSearch;
    use HasHeading;
    use HasHeart;
    use HasId;
    use HasImageThumbnails;
    use HasLayout;
    use HasLiveUpdates;
    use HasMembershipMessages;
    use HasMessageActions;
    use HasMessageLength;
    use HasMessageLinks;
    use HasMessageRequests;
    use HasMiddleware;
    use HasPhotoCompression;
    use HasPresence;
    use HasPrivacySettings;
    use HasRecordings;
    use HasReplyMarks;
    use HasRoutes;
    use HasSearchableAttributes;
    use HasSecretChats;
    use HasSettings;
    use HasStatuses;
    use HasUiExtensions;
    use HasUnreadIndicator;
    use HasUsersSearch;
    use HasVuePreview;
    use HasWebPushNotifications;

    protected bool|Closure $isDefault = false;

    public static function make(): static
    {
        return app(static::class);

    }

    public function default(bool|Closure $condition = true): static
    {
        $this->isDefault = $condition;

        return $this;
    }

    public function isDefault(): bool
    {
        return $this->evaluate($this->isDefault);
    }

    public function register(): void {}
}
