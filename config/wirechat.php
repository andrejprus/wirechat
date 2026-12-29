<?php

use App\Models\User;
use Wirechat\Wirechat\Models\Action;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\MessageReaction;
use Wirechat\Wirechat\Models\MessageRequest;
use Wirechat\Wirechat\Models\Participant;
use Wirechat\Wirechat\Models\Setting;
use Wirechat\Wirechat\Policies\ConversationPolicy;
use Wirechat\Wirechat\Policies\GroupPolicy;
use Wirechat\Wirechat\Policies\MessagePolicy;

return [

    /*
    |--------------------------------------------------------------------------
    | Use UUIDs for Conversations
    |--------------------------------------------------------------------------
    |
    | Determines the primary key type for the conversations table and related
    | relationships. When enabled, UUIDs (version 7 if supported, otherwise
    | version 4) will be used during initial migrations.
    |
    | ⚠️ This setting is intended for **new applications only** and does not
    | affect how new conversations are created at runtime. It controls whether
    | migrations generate UUID-based keys or unsigned big integers.
    |
    */
    'uses_uuid_for_conversations' => false,

    /*
    |--------------------------------------------------------------------------
    | Table Prefix
    |--------------------------------------------------------------------------
    |
    | This value will be prefixed to all Wirechat-related database tables.
    | Useful if you're sharing a database with other apps or packages.
    | ⚠️ This setting is intended for **new applications only**
    |
    */
    'table_prefix' => 'wirechat_',

    'models' => [
        'user' => User::class,
        'action' => Action::class,
        'attachment' => Attachment::class,
        'conversation' => Conversation::class,
        'group' => Group::class,
        'invite' => Invite::class,
        'join_request' => JoinRequest::class,
        'message' => Message::class,
        'message_reaction' => MessageReaction::class,
        'message_request' => MessageRequest::class,
        'participant' => Participant::class,
        'setting' => Setting::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Policies
    |--------------------------------------------------------------------------
    |
    | The classes that decide what a participant may do. A custom policy must
    | extend the default one it replaces. A policy your application registers
    | with Gate::policy() for a Wirechat model takes precedence.
    |
    */
    'policies' => [
        'conversation' => ConversationPolicy::class,
        'group' => GroupPolicy::class,
        'message' => MessagePolicy::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limits
    |--------------------------------------------------------------------------
    |
    | How often one user may do these things from the chat screens, per minute.
    | Set a limit to 0 or null to turn it off.
    |
    */
    'rate_limits' => [
        'chats' => 30,          // new chats and message requests
        'invites' => 30,        // invite links sent, counted per recipient
        'invite_links' => 30,   // invite links created
        'groups' => 10,         // groups created
        'join_requests' => 10,  // joins and join requests through invite links
        'group_password' => 5,  // password attempts per group, counted over ten minutes
        'mentions' => 120,      // member lookups while typing @ in a group
        'status' => 20,         // status changes
        'people_search' => 120, // searches in the "New chat" window
    ],

    /*
    |--------------------------------------------------------------------------
    | Reaction Emojis
    |--------------------------------------------------------------------------
    |
    | The emojis users can react with, on panels that turn messageReactions()
    | on without giving reactionEmojis() their own list.
    |
    */
    'reaction_emojis' => ['👍', '❤️', '😂', '😮', '😢', '🙏'],

    /*
     |--------------------------------------------------------------------------
     | Storage
     |--------------------------------------------------------------------------
     |
     | Global configuration for Wirechat file storage. Defines the disk,
     | directory, and visibility used for saving attachments.
     |
     */
    'storage' => [
        'disk' => env('WIRECHAT_STORAGE_DISK', 'public'),
        'visibility' => 'public',

        /*
         * Link message attachments to a route that checks conversation
         * membership on every request, instead of to the file on the disk.
         * Files already on a public disk stay reachable at their old address
         * until you move them to a private one.
         */
        'protect_attachments' => env('WIRECHAT_PROTECT_ATTACHMENTS', false),

        /*
         * A disk with no public address for message files, such as `local`.
         * Group photos stay on the disk above. Setting it also links messages
         * to the membership-checked route. Files stored earlier are still read
         * from the disk above until you move them with
         * `wirechat:privatize-attachments`.
         */
        'private_disk' => env('WIRECHAT_PRIVATE_DISK'),

        /*
         * Keep group photos on the private disk too. Their links are signed and
         * expire. Move stored ones with `wirechat:privatize-attachments`.
         */
        'protect_group_photos' => env('WIRECHAT_PROTECT_GROUP_PHOTOS', false),

        /*
         * Sign links to protected files and let them expire after this many
         * minutes, at most twice that. Membership is still checked on every
         * request. Null: message file links do not expire.
         */
        'link_minutes' => env('WIRECHAT_LINK_MINUTES'),

        /*
         * Keep uploads from filling the disk, in megabytes: free space that is
         * always left, and what one account may add in a day and keep in message
         * files altogether. Null or 0: no limit.
         */
        'min_free_mb' => env('WIRECHAT_MIN_FREE_MB'),
        'account_daily_mb' => env('WIRECHAT_ACCOUNT_DAILY_MB'),
        'account_total_mb' => env('WIRECHAT_ACCOUNT_TOTAL_MB'),
        'directories' => [
            'attachments' => 'attachments',
        ],
    ],

    /*
     |--------------------------------------------------------------------------
     | Encryption
     |--------------------------------------------------------------------------
     |
     | Encrypt message bodies at rest. This uses Laravel's encryption service
     | and stores a versioned Wirechat envelope in the message body column.
     |
    */
    'encryption' => [
        'enabled' => env('WIRECHAT_ENCRYPTION_ENABLED', false),
        'compression' => [
            'enabled' => true,
            'min_bytes' => 512,
            'level' => 6,
            'require_smaller_output' => true,
        ],
    ],

    /*
     |--------------------------------------------------------------------------
     | Message Signatures
     |--------------------------------------------------------------------------
     |
     | Every message and attachment is signed with a key derived from APP_KEY,
     | and one that was changed outside the application is not shown. Strict
     | mode treats unsigned rows the same way: turn it on only after
     | `wirechat:sign-messages` has run and `wirechat:verify-messages --strict`
     | passes. Keep old keys in APP_PREVIOUS_KEYS when you change APP_KEY.
     |
     */
    'signatures' => [
        'strict' => env('WIRECHAT_STRICT_SIGNATURES', false),
    ],

    /*
    |--------------------------------------------------------------------------
     | Message URL Parsing
     |--------------------------------------------------------------------------
     |
     | Configure how Wirechat detects and links URLs in message bodies.
     | If allowed_tlds is null, all TLDs are allowed.
     | If allowed_tlds is an empty array, no TLDs are allowed.
     | If allowed_tlds is a list, only those TLDs will be recognized.
     | Defaults shown below.
     |
     */
    'message_url_parsing' => [
        'allow_bare_domains' => true,
        'allowed_tlds' => [
            'com', 'net', 'org', 'io', 'co', 'me', 'app', 'dev', 'ai', 'gg', 'tv',
            'info', 'biz', 'xyz', 'site', 'store', 'shop', 'pro', 'cloud',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Host Vite entries
    |--------------------------------------------------------------------------
    |
    | The package layout loads these application entries using @vite().
    | Set javascript to null when the host needs no separate script entry.
    | Livewire and the package's own browser controllers load independently.
    |
    */
    'stylesheet' => 'resources/css/app.css',
    'javascript' => 'resources/js/app.js',

    /*
    |--------------------------------------------------------------------------
    | Media optimisation
    |--------------------------------------------------------------------------
    | Sent videos are transcoded with ffmpeg on the queue. Give the full paths
    | when the web server and the workers do not have them in their PATH.
    */
    'media' => [
        'ffmpeg' => env('WIRECHAT_FFMPEG'),
        'ffprobe' => env('WIRECHAT_FFPROBE'),
    ],

];
