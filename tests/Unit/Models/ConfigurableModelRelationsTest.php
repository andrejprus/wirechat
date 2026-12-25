<?php

use Wirechat\Wirechat\Facades\Wirechat;
use Wirechat\Wirechat\Models\Action;
use Wirechat\Wirechat\Models\Attachment;
use Wirechat\Wirechat\Models\Conversation;
use Wirechat\Wirechat\Models\Group;
use Wirechat\Wirechat\Models\Invite;
use Wirechat\Wirechat\Models\JoinRequest;
use Wirechat\Wirechat\Models\Message;
use Wirechat\Wirechat\Models\Participant;

beforeEach(function () {
    config([
        'wirechat.models.action' => Action::class,
        'wirechat.models.attachment' => Attachment::class,
        'wirechat.models.conversation' => Conversation::class,
        'wirechat.models.group' => Group::class,
        'wirechat.models.invite' => Invite::class,
        'wirechat.models.join_request' => JoinRequest::class,
        'wirechat.models.message' => Message::class,
        'wirechat.models.participant' => Participant::class,
    ]);

    Wirechat::resetTableNameCache();
});

it('uses configured model classes in package relations', function () {
    $customConversation = new class extends Conversation {};
    $customGroup = new class extends Group {};
    $customInvite = new class extends Invite {};
    $customJoinRequest = new class extends JoinRequest {};
    $customMessage = new class extends Message {};
    $customParticipant = new class extends Participant {};
    $customAttachment = new class extends Attachment {};
    $customAction = new class extends Action {};

    config([
        'wirechat.models.action' => $customAction::class,
        'wirechat.models.attachment' => $customAttachment::class,
        'wirechat.models.conversation' => $customConversation::class,
        'wirechat.models.group' => $customGroup::class,
        'wirechat.models.invite' => $customInvite::class,
        'wirechat.models.join_request' => $customJoinRequest::class,
        'wirechat.models.message' => $customMessage::class,
        'wirechat.models.participant' => $customParticipant::class,
    ]);

    Wirechat::resetTableNameCache();

    expect((new Conversation)->participants()->getRelated())->toBeInstanceOf($customParticipant::class)
        ->and((new Conversation)->messages()->getRelated())->toBeInstanceOf($customMessage::class)
        ->and((new Conversation)->group()->getRelated())->toBeInstanceOf($customGroup::class)
        ->and((new Group)->conversation()->getRelated())->toBeInstanceOf($customConversation::class)
        ->and((new Group)->inviteLinks()->getRelated())->toBeInstanceOf($customInvite::class)
        ->and((new Group)->joinRequests()->getRelated())->toBeInstanceOf($customJoinRequest::class)
        ->and((new JoinRequest)->invite()->getRelated())->toBeInstanceOf($customInvite::class)
        ->and((new Message)->conversation()->getRelated())->toBeInstanceOf($customConversation::class)
        ->and((new Message)->participant()->getRelated())->toBeInstanceOf($customParticipant::class)
        ->and((new Message)->attachment()->getRelated())->toBeInstanceOf($customAttachment::class)
        ->and((new Participant)->conversation()->getRelated())->toBeInstanceOf($customConversation::class)
        ->and((new Participant)->messages()->getRelated())->toBeInstanceOf($customMessage::class);
});
