<?php

declare(strict_types=1);

namespace App\Moderation;

/** What a partial restriction can forbid. */
enum RestrictionAction: string
{
    case Messages = 'messages';
    case Attachments = 'attachments';
    case Voice = 'voice';
    case Video = 'video';
    case Reactions = 'reactions';
    case Forwarding = 'forwarding';
    case NewChats = 'new_chats';
    case Groups = 'groups';
    case Invitations = 'invitations';
    case Profile = 'profile';
}
