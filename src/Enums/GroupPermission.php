<?php

namespace Wirechat\Wirechat\Enums;

/**
 * Group permission columns the owner may toggle.
 */
enum GroupPermission: string
{
    case SEND_MESSAGES = 'allow_members_to_send_messages';
    case ADD_OTHERS = 'allow_members_to_add_others';
    case INVITE_VIA_LINK = 'allow_members_to_invite_others_via_link';
    case EDIT_GROUP_INFO = 'allow_members_to_edit_group_info';
    case APPROVE_NEW_MEMBERS = 'admins_must_approve_new_members';
}
