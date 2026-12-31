<?php

namespace App\Providers\Wirechat;

use App\Http\Middleware\WelcomeChatMember;
use App\Models\User;
use App\Moderation\Enforcement;
use App\Moderation\GroupSettings;
use App\Moderation\Removal;
use App\Moderation\RestrictionAction;
use App\Moderation\ViewerZone;
use App\Providers\AppServiceProvider;
use App\Services\Account\BirthDate;
use App\Services\Account\Discovery;
use App\Services\Account\Occasions;
use App\Services\Account\ProfileDetails;
use App\View\Composers\DeployedVersion;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Panel;
use Wirechat\Wirechat\PanelProvider;
use Wirechat\Wirechat\Settings\UserSettings;
use Wirechat\Wirechat\Support\Like;
use Wirechat\Wirechat\Ui\ActionEntry;
use Wirechat\Wirechat\Ui\Slot;

/** The application's chat panel. */
class ChatPanelProvider extends PanelProvider
{
    #[\Override]
    public function panel(Panel $panel): Panel
    {
        // Where the application's own Vue screens read and write, as a path, like the package's.
        $account = static fn (): array => ['base' => Str::beforeLast(route('account.ui.account-menu', absolute: false), '/')];

        return $panel
            ->id('chats')
            ->path('chats')
            ->default()
            // Vue screens that are not open to everybody yet, while they replace Livewire's.
            ->vuePreview(static fn (Model $account): bool => $account instanceof User && $account->mayAdminister())
            // What the application puts inside the Vue list and chat. The Livewire screens take the
            // same from app/views/overrides.
            ->uiSlot(Slot::ListHeader, 'app.account-menu', $account)
            ->uiSlot(Slot::ChatHeader, 'app.account-menu', $account)
            ->uiSlot(Slot::WelcomePane, 'app.account-menu', $account)
            ->uiSlot(Slot::ListNotice, 'app.occasion-cards', $account)
            ->uiSlot(Slot::ChatNotice, 'app.occasion-cards', static fn (Conversation $conversation): ?array => $conversation->isPrivate()
                ? $account() + ['conversation' => $conversation->getKey()] : null)
            ->uiSlot(Slot::ListFooter, 'app.deployed-version',
                static fn (): ?array => ($line = app(DeployedVersion::class)->line()) === null ? null : ['text' => $line])
            ->messageMenuEntry(ActionEntry::modal('report', 'account::reports.report', 'flag', 'app.report', ['kind' => 'message'])
                ->when(static fn (bool $mine): bool => ! $mine))
            ->settings()
            // A first contact waits in the recipient's Requests drawer until accepted.
            ->messageRequests()
            ->chatsSearch(true)
            ->middleware(['web', 'auth'])
            // Unverified users are sent to the verification page.
            ->middleware(['verified'])
            ->middleware(app()->environment(['local', 'testing']) ? [WelcomeChatMember::class] : [])
            ->searchUsersUsing(static function ($needle) {
                $users = User::query()->where(function ($query) use ($needle): void {
                    Like::orWhereContains($query, 'name', (string) $needle);
                    // A whole address only: a partial match would let anyone probe for addresses.
                    // Not those of accounts that asked not to be found by it.
                    $email = Str::lower(trim((string) $needle));
                    if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                        $query->orWhere(static fn ($match) => $match->whereRaw('lower(email) = ?', [$email])
                            ->when(Discovery::available(), static fn ($open) => $open
                                ->whereNotIn($open->qualifyColumn('id'), app(Discovery::class)->hiddenFromEmailSearch())));
                    }
                    // A whole phone number, of an account that allows it.
                    $viewer = auth()->user();
                    if ($viewer instanceof User && ($found = app(Discovery::class)->findByPhone((string) $needle, $viewer)) !== null) {
                        $query->orWhere($query->getModel()->getQualifiedKeyName(), $found);
                    }
                    $username = ltrim((string) $needle, '@');
                    if ($username !== '' && ProfileDetails::available()) {
                        $query->orWhereHas('profile', static function ($profile) use ($username): void {
                            // Keep the OR inside the correlated relationship constraint.
                            $profile->scopes(['usernameContains' => [$username]]);
                        });
                    }
                });

                // The closest names first: the window below must not leave them out.
                Like::orderByCloseness($users, ['name'], (string) $needle);

                return $users->whereNotIn('id', Removal::held('user'))
                    ->when(ProfileDetails::available(), static fn ($query) => $query->with('profile'))
                    ->orderBy($users->getModel()->getQualifiedKeyName())
                    ->limit(Panel::USERS_SEARCH_WINDOW)
                    ->get();
            })
            // A group an administrator closed is not listed: no name, preview or unread count.
            ->modifyConversationsQuery(static fn (Builder $query): Builder => $query
                ->whereNotIn($query->qualifyColumn('id'), app(Enforcement::class)->closedConversations()))
            // "New chat" finds public groups by name, to open their join page.
            ->publicGroupDiscovery()
            // Not those an administrator removed, restricted, hid or archived.
            ->modifyGroupSearchQuery(static function (Builder $query): void {
                $query->whereNotIn($query->qualifyColumn('id'), Removal::held('group'))
                    ->whereNotIn($query->qualifyColumn('conversation_id'), app(Enforcement::class)->restrictedConversations());

                if (GroupSettings::available()) {
                    $query->whereNotIn($query->qualifyColumn('id'), GroupSettings::query()
                        ->where(static fn (Builder $closed) => $closed->where('hidden', true)->orWhere('archived', true))
                        ->select('group_id'));
                }
            })
            ->createChatAction()
            // Personal lists of people, to filter the chat list by.
            ->contactLists()
            // Each member's own archive of chats.
            ->chatArchive()
            // End-to-end encrypted chats, separate from the ordinary ones.
            ->secretChats()
            // Each member may set a PIN on any of their chats.
            ->chatLocks()
            // New groups can be made end-to-end encrypted too.
            ->secretGroups()
            // Nobody writes to themselves: there is no chat with oneself at all.
            ->selfMessaging(false)
            ->createGroupAction()
            // An administrator may give one group a smaller limit of members.
            ->maxGroupMembersUsing(static fn (Conversation $conversation): ?int => app(Enforcement::class)->memberLimit((int) $conversation->getKey()))
            // "Anna added Ben" and its like in a group's history.
            ->membershipMessages()
            // Each group can write its own rules, on a page of its own.
            ->groupRules()
            // A group can be limited to countries; an account's is the one in its profile.
            ->countryRestrictions(static fn (Model $participant): ?string => $participant instanceof User && ProfileDetails::available()
                ? $participant->profile?->country_code : null)
            // A group can have a minimum age, counted from the birth date in the profile.
            ->ageRestrictions(static fn (Model $participant): ?DateTimeInterface => $participant instanceof User && ProfileDetails::available()
                ? BirthDate::of($participant) : null, with: ['profile'])
            ->attachments()
            // 50 MB. config/livewire.php raises the temporary upload rule to match.
            ->mediaMimes(['png', 'jpg', 'jpeg', 'mov', 'mp4', 'webm'])
            ->mediaMaxUploadSize(51200)
            // Sound files play in the chat, as recordings do.
            ->fileMimes(['zip', 'rar', 'txt', 'pdf', 'mp3', 'm4a', 'ogg', 'wav'])
            ->fileMaxUploadSize(51200)
            ->voiceMessages()
            ->videoMessages()
            ->videoMessageMaxUploadSize(51200)
            ->emojiPicker()
            // Addresses in messages become links: with http(s), www or as an e-mail address.
            ->parseMessageUrls()
            // A link to another site shows its real address and asks first.
            ->warnAboutExternalLinks()
            ->clearChatAction()
            ->deleteChatAction()
            ->groupInvitations()
            // A group can ask for a password from those who join through a link.
            ->groupPasswords()
            ->privacySettings()
            // Bio, occupation, interests, city and birthday: everybody, or confirmed friends.
            ->profilePrivacy()
            ->maritalStatusPrivacy()
            // A short text with an emoji that expires by itself, for those who may see the profile.
            ->statuses(
                timezone: static fn (Model $person): ?string => $person instanceof User ? ViewerZone::of($person) : null,
                allows: static fn (Model $person): bool => ! $person instanceof User || ! $person->isForbidden(RestrictionAction::Profile),
            )
            // Photos lose the place they were taken unless the sender says otherwise.
            // Every picture is kept as WebP with no metadata at all.
            ->copyMessageAction()
            // A reply may quote a selected part of a message.
            ->messageQuoteAction()
            // A long text goes as several messages, in order, and long ones are shown folded.
            ->messageSplitting()
            ->messageForwarding()
            ->messagePinning()
            // A private mark on a message, listed in the info panel.
            ->importantMessages()
            // The author asks for an answer; the mark goes when one arrives.
            ->replyMarks()
            ->messageReadTimes()
            ->messageSearch()
            ->downloadAttachmentAction()
            ->editMessageAction()
            // Either person of a private chat may delete any message for both.
            ->deleteAnyMessageInPrivateChats()
            ->messageReactions()
            // The first six are offered on a message, the others behind "+".
            ->reactionEmojis([
                '👍', '❤️', '😂', '😮', '😢', '🙏', '👎', '🔥', '🥰', '👏', '😁', '🤔', '🤯', '😱', '🤬', '🎉', '🤩', '🤮',
                '💩', '👌', '🕊', '🤡', '🥱', '🥴', '😍', '🐳', '❤️‍🔥', '🌚', '🌭', '💯', '🤣', '⚡', '🍌', '🏆', '💔', '🤨',
                '😐', '🍓', '🍾', '💋', '😈', '😴', '😭', '🤓', '👻', '👨‍💻', '👀', '🎃', '🙈', '😇', '😨', '🤝', '✍', '🤗',
                '🫡', '🎅', '🎄', '☃', '💅', '🤪', '🗿', '🆒', '💘', '🙉', '🦄', '😘', '💊', '🙊', '😎', '👾', '🤷', '😡',
            ])
            ->broadcasting(fn () => AppServiceProvider::hasBroadcaster())
            // Web push also needs the service worker of `php artisan wirechat:setup-notifications`.
            ->webPushNotifications(fn () => AppServiceProvider::hasBroadcaster() && is_file(public_path('sw.js')))
            // Birthdays and anniversaries reach the Android app with the messages.
            ->deviceNotifications(static fn (Model $user, UserSettings $settings, bool $keepsOffLockScreen): array => $user instanceof User
                ? app(Occasions::class)->deviceNotifications($user, $settings, $keepsOffLockScreen) : [])
            ->favicon('/brand/favicon.svg?v=2')
            // The package layout with the tags that make the application installable.
            ->layout('app::layouts.chat');
    }
}
