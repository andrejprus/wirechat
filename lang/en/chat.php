<?php

return [

    /**-------------------------
     * Chat
     *------------------------*/
    'labels' => [
        'tampered' => 'This message cannot be shown: it failed its security check.',
        'self_read_only' => 'Saved Messages is storage: forward messages here to keep them.',
        'writing_unavailable' => 'Writing is not available in this view yet.',
        'only_admins_can_send' => 'Only admins can send messages',
        'video_unsupported' => 'your browser does not support html5 video',
        'validation_error' => 'Validation error: :error',
        'upload_failed' => 'The file could not be uploaded.',
        'this_app' => 'this app',
        'edited' => 'edited',
        'message_actions' => 'Message actions',

        'you_replied_to_yourself' => 'You replied to Yourself',
        'participant_replied_to_you' => ':sender replied to You',
        'participant_replied_to_themself' => ':sender replied to Themself',
        'participant_replied_other_participant' => ':sender replied to :receiver',
        'you' => 'You',
        'user' => 'User',
        'replying_to' => 'Replying to :participant',
        'replying_to_yourself' => 'Replying to Yourself',
        'attachment' => 'Attachment',
    ],

    'inputs' => [
        'message' => [
            'label' => 'Message',
            'placeholder' => 'Type a message',
        ],
        'media' => [
            'label' => 'Media',
            'placeholder' => 'Media',
        ],
        'files' => [
            'label' => 'Files',
            'placeholder' => 'Files',
        ],
    ],

    'message_groups' => [
        'today' => 'Today',
        'yesterday' => 'Yesterday',

    ],

    // PHP date() formats of dates the server writes out.
    'date_formats' => [
        'date' => 'd/m/Y',
        'date_time' => 'M j, Y g:i A',
    ],

    // Interface of the emoji picker.
    'emoji_picker' => [
        'categoriesLabel' => 'Categories',
        'emojiUnsupportedMessage' => 'Your browser does not support color emoji.',
        'favoritesLabel' => 'Favorites',
        'loadingMessage' => 'Loading…',
        'networkErrorMessage' => 'Could not load emoji.',
        'regionLabel' => 'Emoji picker',
        'searchDescription' => 'When search results are available, press up or down to select and enter to choose.',
        'searchLabel' => 'Search',
        'searchResultsLabel' => 'Search results',
        'skinToneDescription' => 'When expanded, press up or down to select and enter to choose.',
        'skinToneLabel' => 'Choose a skin tone (currently {skinTone})',
        'skinTonesLabel' => 'Skin tones',
        'skinTones' => [
            'Default',
            'Light',
            'Medium-Light',
            'Medium',
            'Medium-Dark',
            'Dark',
        ],
        'categories' => [
            'custom' => 'Custom',
            'smileys-emotion' => 'Smileys and emoticons',
            'people-body' => 'People and body',
            'animals-nature' => 'Animals and nature',
            'food-drink' => 'Food and drink',
            'travel-places' => 'Travel and places',
            'activities' => 'Activities',
            'objects' => 'Objects',
            'symbols' => 'Symbols',
            'flags' => 'Flags',
        ],
    ],

    'actions' => [
        'copy_message' => [
            'label' => 'Copy',
            'success_message' => 'Message copied',
            'prompt' => 'Copy message',
        ],
        'download_attachment' => [
            'label' => 'Download',
        ],
        'edit_message' => [
            'label' => 'Edit',
            'heading' => 'Edit message',
            'save' => 'Save',
            'cancel' => 'Cancel',
        ],
        'react' => [
            'label' => 'React with :emoji',
        ],
        'open_group_info' => [
            'label' => 'Group Info',
        ],
        'open_chat_info' => [
            'label' => 'Chat Info',
        ],
        'close_chat' => [
            'label' => 'Close Chat',
        ],
        'clear_chat' => [
            'label' => 'Clear Chat History',
            'confirmation_message' => 'Are you sure you want to clear your chat history? This will only clear your chat and will not affect other participants.',
        ],
        'delete_chat' => [
            'label' => 'Delete Chat',
            'confirmation_message' => 'Are you sure you want to delete this chat? This will only remove the chat from your side and will not delete it for other participants.',
        ],

        'delete_for_everyone' => [
            'label' => 'Delete for everyone',
            'confirmation_message' => 'Are you sure?',
        ],
        'delete_for_me' => [
            'label' => 'Delete for me',
            'confirmation_message' => 'Are you sure?',
        ],
        'delete_message' => [
            'label' => 'Delete',
            'heading' => 'Delete message?',
            'heading_many' => 'Delete selected messages?',
            'also_for' => 'Also delete for :name',
            'cancel' => 'Cancel',
            'confirm' => 'Delete',
            'deleted_quote' => 'Message deleted',
        ],
        'forward' => [
            'label' => 'Forward',
            'select' => 'Select',
            'from' => 'Forwarded from',
            'heading' => 'Forward messages (:count)',
            'search' => 'Search chats and people',
            'saved' => 'Saved messages',
            'hide_name' => 'Hide sender name',
            'hide_captions' => 'Hide captions',
            'comment' => 'Add a comment',
            'send' => 'Send',
            'sent' => 'Forwarded. Chats: :count',
            'file_failed' => 'Not forwarded: this server could not process one of the files.',
            'cancel' => 'Cancel',
            'selected' => 'Selected:',
        ],
        'quote' => [
            'label' => 'Quote',
            'heading' => 'Select the part to quote',
            'confirm' => 'Quote selected',
            'cancel' => 'Cancel',
            'jump' => 'Show the quoted message',
        ],
        'reply' => [
            'label' => 'Reply',
        ],

        'exit_group' => [
            'label' => 'Exit Group',
            'confirmation_message' => 'Are you sure you want to exit this group?',
        ],
        'upload_file' => [
            'label' => 'File',
        ],
        'upload_media' => [
            'label' => 'Photos & Videos',
        ],
    ],

    'messages' => [

        'cannot_exit_self_or_private_conversation' => 'Cannot exit self or private conversation',
        'owner_cannot_exit_conversation' => 'Owner cannot exit conversation',
        'rate_limit' => 'Too many attempts!, Please slow down',
        'conversation_not_found' => 'Conversation not found.',
        'conversation_id_required' => 'A conversation id is required',
        'invalid_conversation_input' => 'Invalid conversation input.',
        'replies_unavailable' => 'Messaging is unavailable in this conversation.',
    ],

    'message_request' => [
        'labels' => [
            'attachment_hidden' => 'Attachment hidden until you accept this request.',
            'heading' => 'Message request',
            'description' => 'Open the conversation and accept it before you can reply.',
            'outgoing_notice' => 'This message request is still pending. The recipient can review the thread before joining.',
        ],
        'actions' => [
            'accept' => [
                'label' => 'Accept',
            ],
            'dismiss' => [
                'label' => 'Reject',
            ],
        ],
        'messages' => [
            'accepted' => 'Message request accepted.',
            'dismissed' => 'Message request rejected.',
            'accept_required' => 'Accept this message request before sending messages.',
            'unavailable' => 'You can’t send a message request to this person right now.',
            'pending_limit' => 'Only :limit messages can be sent before the request is accepted. You can send :remaining more.',
            'some_not_sent' => 'Not sent to :count recipient(s): a message request is not possible right now.',
        ],
    ],

    /**-------------------------
     * Info Component
     *------------------------*/

    'info' => [
        'heading' => [
            'label' => 'Chat Info',
        ],
        'actions' => [
            'message' => ['label' => 'Message'],
            'search' => ['label' => 'Search'],
            'more' => ['label' => 'More'],
            'delete_chat' => [
                'label' => 'Delete Chat',
                'confirmation_message' => 'Are you sure you want to delete this chat? This will only remove the chat from your side and will not delete it for other participants.',
            ],
        ],
        'messages' => [
            'invalid_conversation_type_error' => 'Only private and self conversations allowed',
        ],

    ],

    /**-------------------------
     * Group Folder
     *------------------------*/

    'group' => [
        'verified' => 'Verified group',
        'announcement' => 'Announcement',

        'invite_message' => [
            'labels' => [
                'type' => 'Group chat invite',
            ],
            'actions' => [
                'view_group' => [
                    'label' => 'View group',
                ],
            ],
        ],

        // Group info component
        'info' => [
            'heading' => [
                'label' => 'Group Info',
            ],
            'labels' => [
                'members' => 'Members',
                'add_description' => 'Add a group description',
            ],
            'inputs' => [
                'name' => [
                    'label' => 'Group name',
                    'placeholder' => 'Enter Name',
                ],
                'description' => [
                    'label' => 'Description',
                    'placeholder' => 'Optional',
                ],
                'photo' => [
                    'label' => 'Photo',
                ],
            ],
            'actions' => [
                'delete_photo' => [
                    'confirmation_message' => 'Are you sure you want to delete photo ?',
                ],
                'delete_group' => [
                    'label' => 'Delete Group',
                    'confirmation_message' => 'Are you sure you want to delete this group?',
                    'helper_text' => 'Before you can delete the group, you need to remove all group members.',
                ],
                'add_members' => [
                    'label' => 'Add Members',
                ],
                'group_permissions' => [
                    'label' => 'Group Permissions',
                ],
                'invite_via_link' => [
                    'label' => 'Invite Via Group Link',
                ],
                'exit_group' => [
                    'label' => 'Exit Group',
                    'confirmation_message' => 'Are you sure you want to leave this group?',

                ],
            ],
            'messages' => [
                'edit_not_allowed' => 'You do not have permission to edit this group.',
                'invalid_conversation_type_error' => 'Only group conversations allowed',
            ],
        ],
        // Members component
        'members' => [
            'heading' => [
                'label' => 'Members',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Search',
                    'placeholder' => 'Search Members',
                ],
            ],
            'labels' => [
                'members' => 'Members',
                'owner' => 'Owner',
                'admin' => 'Admin',
                'no_members_found' => 'No Members found',
            ],
            'actions' => [
                'send_message_to_yourself' => [
                    'label' => 'Message Yourself',

                ],
                'send_message_to_member' => [
                    'label' => 'Message :member',

                ],
                'dismiss_admin' => [
                    'label' => 'Dismiss As Admin',
                    'confirmation_message' => 'Are you sure you want to dismiss :member as admin?',
                ],
                'make_admin' => [
                    'label' => 'Make Admin',
                    'confirmation_message' => 'Are you sure you want to make :member an admin?',
                ],
                'remove_from_group' => [
                    'label' => 'Remove',
                    'confirmation_message' => 'Are you sure you want to remove :member from this group?',
                ],
                'block_member' => [
                    'label' => 'Ban Member',
                    'confirmation_message' => 'Are you sure you want to ban :member from this group?',
                ],
                'ban_member' => [
                    'label' => 'Ban Member',
                    'confirmation_message' => 'Are you sure you want to ban :member from this group?',
                ],
                'past_members' => [
                    'label' => 'Past Members',
                ],
                'blocked_members' => [
                    'label' => 'Banned Members',
                ],
                'banned_members' => [
                    'label' => 'Banned Members',
                ],
                'load_more' => [
                    'label' => 'Load more',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Only group conversations allowed',
            ],
        ],
        // add-Members component
        'add_members' => [
            'heading' => [
                'label' => 'Add Members',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Search',
                    'placeholder' => 'Search',
                ],
            ],
            'labels' => [

            ],
            'actions' => [
                'save' => [
                    'label' => 'Save',

                ],
                'invite_via_link' => [
                    'label' => 'Invite to group via link',
                ],

            ],
            'messages' => [
                'invalid_conversation_type_error' => 'Only group conversations allowed',
                'members_limit_error' => 'Members cannot exceed :count',
                'member_already_exists' => ' Already added to group',
                'member_blocked' => 'Banned from this group',
                'group_add_privacy_denied' => ':member does not allow others to add them to groups.',
                'group_add_contacts_only' => ':member is not in your chats yet, so you can’t add them.',
                'group_add_contacts_only_invite' => ':member is not in your chats yet, so you can’t add them. Send them the group’s invite link instead.',
                'contacts_only_hint' => 'You can only add people you already chat with.',
                'contacts_only_hint_invite' => 'You can only add people you already chat with. Others can join with the invite link.',
                'contacts_only_hint_after_create' => 'You can only add people you already chat with. Create the group, then share its invite link with others.',
                'contacts_only_label' => 'Not in your chats yet',
            ],
        ],
        // permissions component
        'permissions' => [
            'heading' => [
                'label' => 'Permissions',
            ],
            'inputs' => [
                'search' => [
                    'label' => 'Search',
                    'placeholder' => 'Search',
                ],
            ],
            'labels' => [
                'members_can' => 'Members can',
                'admins_can' => 'Admins can',

            ],
            'actions' => [
                'edit_group_information' => [
                    'label' => 'Edit Group Information',
                    'helper_text' => 'This includes the name, icon and description',
                ],
                'send_messages' => [
                    'label' => 'Send Messages',
                ],
                'add_other_members' => [
                    'label' => 'Add Other Members',
                ],
                'invite_others_via_link' => [
                    'label' => 'Invite Others Via Link',
                    'helper_text' => 'Allow members to copy and send the primary group invite link',
                ],
                'admin_approval' => [
                    'label' => 'Approve New Members',
                    'helper_text' => 'Require admins to approve people who join from an invite link',
                ],

            ],
            'messages' => [
            ],
        ],
        'invite_link' => [
            'heading' => [
                'label' => 'Invite Links',
            ],
            'labels' => [
                'description' => 'Anyone with an account will be able to open one of these links and join your group based on your access settings.',
                'primary_link' => 'Primary Link',
                'admin_approval_enabled' => 'Members need approval from admins to join this group.',
                'admin_approval_disabled' => 'Members do not need approval from admins to join this group.',
                'primary_link_usage_empty' => 'Nobody joined yet',
                'primary_link_usage_limited' => ':usages / :limit uses',
                'primary_link_usage_total' => ':usages joins so far',
                'group_access' => 'Group Access',
                'group_access_requires_approval' => 'People who open these links will need admin approval before they join.',
                'group_access_open' => 'People who open these links can join immediately.',
                'join_requests' => 'Join Requests',
                'join_requests_helper' => 'Review who asked to join this group.',
                'additional_links' => 'Additional Links',
                'additional_links_helper' => 'Create extra invite links with their own expiry and usage limits.',
                'additional_link_usage_limited' => ':usages / :limit uses',
                'additional_link_usage_total' => ':usages uses',
                'additional_link_expires' => 'Expires :time',
                'additional_link_never_expires' => 'Never expires',
                'additional_links_empty' => 'No extra links yet. Create one for a limited campaign, a temporary invite, or a private onboarding flow.',
            ],
            'actions' => [
                'edit_permissions' => [
                    'label' => 'Group Permissions',
                ],
                'send_via_chat' => [
                    'label' => 'Send Link Via Chat',
                ],
                'copy_link' => [
                    'label' => 'Copy Link',
                ],
                'reset_link' => [
                    'label' => 'Reset Link',
                ],
                'create_new_link' => [
                    'label' => 'Create New Link',
                ],
                'load_more' => [
                    'label' => 'Load More',
                ],
            ],
            'messages' => [
                'copied_success' => 'Invite link copied.',
                'copy_prompt' => 'Copy this link',
                'reset_success' => 'Group invite link reset.',
            ],
            'create' => [
                'heading' => [
                    'label' => 'New invite link',
                ],
                'inputs' => [
                    'name' => [
                        'placeholder' => 'Link name (optional)',
                        'helper_text' => 'Only admins can see this name.',
                    ],
                ],
                'sections' => [
                    'expiry' => [
                        'label' => 'Link availability',
                    ],
                    'usage' => [
                        'label' => 'Join limit',
                    ],
                ],
                'options' => [
                    'expiry' => [
                        '1_hour' => '1 hour',
                        '1_day' => '1 day',
                        '1_week' => '1 week',
                        'never' => 'Never',
                    ],
                    'usage' => [
                        'unlimited' => 'Unlimited',
                    ],
                ],
                'labels' => [
                    'approval_notice' => "Approval still follows your group's access settings. Public groups let people join right away, while private or approval-only groups create join requests.",
                ],
                'actions' => [
                    'create' => [
                        'label' => 'Create link',
                    ],
                ],
                'messages' => [
                    'created_success' => 'Invite link created.',
                ],
            ],
            'show' => [
                'heading' => [
                    'label' => 'Invite link',
                ],
                'labels' => [
                    'link' => 'Link',
                    'created_by' => 'Link created by',
                    'unknown' => 'Unknown',
                    'uses' => 'Uses',
                    'limit' => 'Limit',
                    'unlimited' => 'Unlimited',
                    'expires' => 'Expires',
                    'never' => 'Never',
                    'keep_current' => 'Keep current: :value',
                ],
                'actions' => [
                    'edit' => [
                        'label' => 'Edit link',
                    ],
                    'save' => [
                        'label' => 'Save changes',
                    ],
                    'copy_link' => [
                        'label' => 'Copy link',
                    ],
                    'share_link' => [
                        'label' => 'Share link',
                    ],
                    'revoke' => [
                        'label' => 'Revoke link',
                    ],
                ],
                'messages' => [
                    'updated_success' => 'Invite link updated.',
                    'limit_too_low' => 'Choose a limit higher than the number of uses so far (:count).',
                    'copied_success' => 'Invite link copied.',
                    'copy_prompt' => 'Copy this link',
                    'revoke_confirmation' => 'Are you sure you want to revoke this invite link?',
                    'revoked_success' => 'Invite link revoked.',
                ],
            ],
            'send_via_chat' => [
                'heading' => [
                    'label' => 'Send Invite Link',
                ],
                'inputs' => [
                    'search' => [
                        'placeholder' => 'Search users',
                    ],
                ],
                'actions' => [
                    'send' => [
                        'label' => 'Send',
                    ],
                ],
                'messages' => [
                    'invite_message' => 'Join :group via this invite link: :url',
                    'unavailable_left' => ':member left this group and must open the invite link personally to rejoin.',
                    'unavailable_removed' => ':member was removed from this group and cannot receive a group invite link.',
                    'unavailable_blocked' => ':member is banned from this group and cannot receive a group invite link.',
                    'sent_success' => 'Invite link sent to :count chats.',
                ],
            ],
            'page' => [
                'labels' => [
                    'invited_to_group' => 'You were invited to join a group',
                    'group_fallback' => 'Group',
                    'invite_title' => 'Group Chat Invite',
                    'members_count' => 'Members :count',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Cancel',
                    ],
                    'continue' => [
                        'label' => 'Continue',
                    ],
                    'join_group' => [
                        'label' => 'Join Group',
                    ],
                    'request_to_join' => [
                        'label' => 'Request To Join',
                    ],
                ],
                'messages' => [
                    'invited_to_join_at' => "You've been invited to join this group on :app.",
                    'join_directly' => 'You can join this group immediately from this invite link.',
                    'request_required' => 'Admins must approve new members before they can join this group.',
                    'request_pending' => 'Your join request is pending admin approval.',
                    'request_submitted' => 'Your join request has been sent to the group admins.',
                    'join_blocked' => 'You cannot join this group with this invite link right now.',
                ],
            ],
        ],
        'join' => [
            'requests' => [
                'heading' => [
                    'label' => 'Join Requests',
                ],
                'labels' => [
                    'description' => 'Review and handle everyone who asked to join this group through an invite link.',
                    'review' => 'Review',
                    'summary' => '{1} join request|[2,*] join requests',
                    'unknown_user' => 'Unknown user',
                    'requested_at' => 'Requested :time',
                    'via_invite_link' => 'via invite link',
                    'empty_state' => 'There are no pending join requests right now.',
                    'count' => '{1} :count Join Request|[2,*] :count Join Requests',
                ],
                'actions' => [
                    'approve' => [
                        'label' => 'Add To Group',
                    ],
                    'approve_all' => [
                        'label' => 'Accept All',
                        'confirmation_message' => 'Are you sure you want to accept all pending join requests?',
                    ],
                    'dismiss' => [
                        'label' => 'Dismiss',
                    ],
                    'dismiss_banner' => [
                        'label' => 'Dismiss join requests banner',
                    ],
                    'dismiss_all' => [
                        'label' => 'Reject All',
                        'confirmation_message' => 'Are you sure you want to reject all pending join requests?',
                    ],
                    'load_more' => [
                        'label' => 'Load More',
                    ],
                ],
                'messages' => [
                    'not_approved' => 'Not approved: :count. The group is full or the invite link is no longer active.',
                    'invite_inactive' => 'This invite link is no longer active, so the request cannot be approved.',
                    'approved_success' => 'Join request approved.',
                    'approved_all_success' => '{1} :count join request approved.|[2,*] :count join requests approved.',
                    'dismissed_success' => 'Join request dismissed.',
                    'dismissed_all_success' => '{1} :count join request rejected.|[2,*] :count join requests rejected.',
                ],
            ],
            'lobby' => [
                'heading' => [
                    'label' => 'Join Group',
                ],
                'labels' => [
                    'default_group_name' => 'Group',
                    'members_count' => '{1} :count member|[2,*] :count members',
                    'more_members' => '{1} :count more member|[2,*] :count more members',
                    'already_member' => 'You are already a member of this group.',
                    'join_blocked' => 'You can’t join this group with this invite right now.',
                    'pending_review' => 'Your join request is already waiting for admin review.',
                    'requires_approval' => 'New members need admin approval before they can join this group.',
                    'open_access' => 'You can join this group right away.',
                ],
                'actions' => [
                    'cancel' => [
                        'label' => 'Cancel',
                    ],
                    'open_group' => [
                        'label' => 'Open Group',
                    ],
                    'request_pending' => [
                        'label' => 'Request Pending',
                    ],
                    'request_to_join' => [
                        'label' => 'Request To Join',
                    ],
                    'join_group' => [
                        'label' => 'Join Group',
                    ],
                ],
                'messages' => [
                    'invite_inactive' => 'This invite link is no longer active.',
                    'join_blocked' => 'You can’t join this group with this invite right now.',
                    'pending_request' => 'Your join request is already pending.',
                    'request_sent' => 'Your join request has been sent to the admins.',
                ],
            ],
        ],
        'past_members' => [
            'heading' => [
                'label' => 'Past Members',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Search past members',
                ],
            ],
            'labels' => [
                'no_results' => 'No past members found',
                'reason_left' => 'Left the group',
                'reason_removed' => 'Removed by an admin',
                'reason_blocked' => 'Banned by an admin',
                'at' => ':time',
            ],
        ],
        'blocked_members' => [
            'heading' => [
                'label' => 'Banned Members',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Search banned members',
                ],
            ],
            'labels' => [
                'no_results' => 'No banned members found',
                'helper' => 'Banned members cannot rejoin until the ban is lifted.',
            ],
            'actions' => [
                'lift_block' => [
                    'label' => 'Lift Ban',
                    'confirmation_message' => 'Are you sure you want to lift the ban for :member?',
                ],
            ],
            'messages' => [
                'unblocked_success' => ':member can join again with a group invite link.',
            ],
        ],
        'banned_members' => [
            'heading' => [
                'label' => 'Banned Members',
            ],
            'inputs' => [
                'search' => [
                    'placeholder' => 'Search banned members',
                ],
            ],
            'labels' => [
                'no_results' => 'No banned members found',
                'helper' => 'Banned members cannot rejoin until the ban is lifted.',
            ],
            'actions' => [
                'lift_ban' => [
                    'label' => 'Lift Ban',
                    'confirmation_message' => 'Are you sure you want to lift the ban for :member?',
                ],
            ],
            'messages' => [
                'unbanned_success' => ':member can join again with a group invite link.',
            ],
        ],

    ],

    /**-------------------------
     * Accessible names of controls without visible text
     *------------------------*/
    'accessibility' => [
        'loading' => 'Loading…',
        'unread_count' => 'unread messages count',
        'unread_dot' => 'unread dot',
        'disappearing' => 'disappearing',
        'close' => 'Close',
        'back' => 'Back',
        'message' => 'Message',
        'chat_options' => 'Chat options',
        'more_options' => 'More options',
        'new_chat' => 'New chat',
        'home' => 'Home',
        'emoji' => 'Emoji',
        'attach' => 'Attach',
        'send' => 'Send',
        'send_like' => 'Send a like',
        'remove_upload' => 'Remove :file',
        'cancel_reply' => 'Cancel reply',
        'play' => 'Play',
        'pause' => 'Pause',
        'mute' => 'Mute',
        'download' => 'Download :file',
        'add_media' => 'Add photos and videos',
        'add_files' => 'Add files',
        'group_photo' => 'Group photo',
        'delete_photo' => 'Delete photo',
        'edit_group_name' => 'Edit group name',
        'save_group_name' => 'Save group name',
        'edit_description' => 'Edit description',
        'save_description' => 'Save description',
        'link_options' => 'Link options',
        'link_name' => 'Link name',
        'remove_member' => 'Remove :member',
        'member_actions' => 'Actions for :member',
        'search_conversations' => 'Search conversations',
    ],

    'recording' => [
        'delete_question' => 'Delete this recording?',
        'keep' => 'Keep',
        'voice_message' => 'Voice message',
        'video_message' => 'Video message',
        'record_voice' => 'Record a voice message',
        'record_video' => 'Record a video message',
        'recorder' => 'Recorder',
        'starting' => 'Allow access to continue…',
        'recording' => 'Recording',
        'paused' => 'Paused',
        'sending' => 'Sending…',
        'start' => 'Start recording',
        'pause' => 'Pause',
        'resume' => 'Resume',
        'stop' => 'Stop',
        'retake' => 'Record again',
        'delete' => 'Delete',
        'send' => 'Send',
        'preview' => 'Listen or watch before sending',
        'live_preview' => 'Camera preview',
        'camera_label' => 'Camera',
        'microphone_label' => 'Microphone',
        'camera' => 'Camera :number',
        'microphone' => 'Microphone :number',
        'seek' => 'Seek',
        'fullscreen' => 'Full screen',
        'audio_unsupported' => 'Your browser cannot play this audio.',
        'denied' => 'Access to the camera or microphone was denied. Allow it in your browser settings.',
        'no_device' => 'No camera or microphone is available.',
        'unsupported' => 'Your browser does not support recording.',
        'insecure' => 'Recording needs a secure (HTTPS) connection.',
        'failed' => 'The recording could not be sent. Try again.',
        'too_large' => 'The video is larger than :size MB.',
        'too_long' => 'The video is longer than :seconds seconds.',
        'unavailable' => 'This server cannot accept voice or video messages.',
    ],

    'drop' => [
        'here' => 'Drop files here to attach them',
        'busy' => 'Wait for the current upload to finish.',
        'unavailable' => 'You cannot attach files here.',
    ],
    'important' => [
        'mark' => 'Mark as important',
        'unmark' => 'Remove mark',
        'badge' => 'Important',
        'title' => 'Important messages',
        'empty' => 'Messages you mark as important appear here. Only you can see them.',
        'more' => 'Show more',
    ],

    'pins' => [
        'title' => 'Pinned message',
        'pin' => 'Pin',
        'unpin' => 'Unpin',
        'all' => 'Pinned messages',
        'close' => 'Close',
        'unpin_all' => 'Unpin all',
        'heading' => 'Pin this message?',
        'also_for' => 'Also pin for :name',
        'cancel' => 'Cancel',
        'you_pinned' => 'You pinned a message',
        'pinned_by' => ':name pinned a message',
        'line' => 'Pinned a message',
    ],

    'reactions' => [
        'more' => 'More reactions',
        'title' => 'Reactions',
        'quick' => 'Double-tap reaction',
        'change' => 'Change',
        'choose' => 'Choose your double-tap reaction',
        'off' => 'Off',
        'close' => 'Close',
    ],

    'read_info' => [
        'today' => 'Read: today at :time',
        'yesterday' => 'Read: yesterday at :time',
        'on' => 'Read: :date at :time',
        'read' => 'Read',
        'seen_by' => 'Seen by: :count',
    ],

    'search' => [
        'title' => 'Search messages',
        'placeholder' => 'Search',
        'close' => 'Close',
        'older' => 'Older result',
        'newer' => 'Newer result',
        'counter' => ':current of :total',
        'none' => 'Nothing found',
        'from' => 'From',
        'members' => 'Search members',
        'anyone' => 'Everyone',
        'calendar' => 'Go to date',
        'previous_month' => 'Previous month',
        'next_month' => 'Next month',
        'list' => 'Show as list',
        'more' => 'Load more',
        'all' => 'All',
        'media' => 'Media',
        'files' => 'Files',
        'links' => 'Links',
        'music' => 'Music',
        'voice' => 'Voice',
        'shared' => 'Shared media',
        'date' => 'Date',
        'show_in_chat' => 'Show in chat',
        'download' => 'Download',
        'file_name' => 'Search by file name',
        'hint' => 'Type to search your messages',
    ],

    'calendar' => [
        'choose_month' => 'Choose month and year',
        'previous_year' => 'Previous year',
        'next_year' => 'Next year',
        'clear' => 'Clear date',
    ],

    'chat_menu' => [
        'no_reply' => 'No reply needed',
        'open' => 'Open',
        'read' => 'Mark as read',
        'unread' => 'Mark as unread',
        'info' => 'Info',
        'cancel' => 'Cancel',
    ],

    'mute' => [
        'mute' => 'Mute notifications',
        'unmute' => 'Unmute notifications',
        'muted' => 'Muted',
        'mentions' => 'Mentions of you still notify.',
        'hour' => 'For 1 hour',
        'hours' => 'For 8 hours',
        'week' => 'For 1 week',
        'forever' => 'Until I turn it on',
    ],

    'history' => [
        'unread' => 'Unread messages',
        'first_unread' => 'First unread message',
        'latest' => 'Go to the latest messages',
        'latest_new' => 'Go to the latest messages (:count new)',
    ],

    'reorder' => [
        'earlier' => 'Move :file earlier',
        'later' => 'Move :file later',
        'moved' => ':file moved to position :position of :total',
    ],

    'next_unread' => [
        'pull' => 'Pull up for the next unread chat',
        'release' => 'Release to open the next chat',
        'none' => 'No other unread chats',
    ],

    'mentions' => [
        'label' => 'Mention a member',
    ],
];
