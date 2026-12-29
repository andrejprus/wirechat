<?php

namespace Wirechat\Wirechat\Http\Resources\Ui;

/**
 * The header of an open chat for its Vue screen: these fields of the presenter's
 * values and no others. The group is not sent.
 */
final class ChatHeaderResource
{
    /**
     * @param  array<string, mixed>  $header  as ChatHeaderPresenter gives it
     * @param  array{search: ?string, peerStatus: array{text: string, emoji: ?string, ends: ?int}|null, memberCount: ?string, statusLine: array{memberCount: ?string, typing: bool, presence: bool}|null, lockable: bool}  $more
     * @return array<string, mixed>
     */
    public static function from(array $header, array $more): array
    {
        return [
            'title' => $header['title'],
            'avatarUrl' => $header['avatarUrl'],
            'group' => $header['group'] !== null,
            'self' => $header['self'],
            'verified' => $header['verified'],
            'announcement' => $header['announcement'],
            'disappearing' => $header['disappearing'],
            'showsOnline' => $header['showsOnline'],
            'muted' => $header['muted'],
            'canMute' => $header['canMute'],
            'muteDurations' => array_values($header['muteDurations']),
            'menu' => $header['hasChatMenu'],
            'clearable' => $header['offersClearChat'],
            'deletable' => $header['offersDeleteChat'],
            'leavable' => $header['offersExitGroup'],
            'requestPending' => $header['hasActiveMessageRequest'],
            'secretStartUrl' => $header['secretStartUrl'],
            'chatsUrl' => $header['chatsRoute'],
            'joinRequests' => $header['canReviewJoinRequests'] ? [
                'count' => $header['pendingJoinRequestsCount'],
                'latestId' => $header['latestJoinRequestId'],
                'summary' => $header['joinRequestsSummary'],
            ] : null,
            'searchUrl' => $more['search'],
            'peerStatus' => $more['peerStatus'] === null ? null : [
                'text' => $more['peerStatus']['text'],
                'emoji' => $more['peerStatus']['emoji'],
                'ends' => $more['peerStatus']['ends'],
            ],
            'memberCount' => $more['memberCount'],
            'statusLine' => $more['statusLine'] === null ? null : [
                'memberCount' => $more['statusLine']['memberCount'],
                'typing' => $more['statusLine']['typing'],
                'presence' => $more['statusLine']['presence'],
            ],
            'lockable' => $more['lockable'],
        ];
    }
}
