{{ $receiver?->wirechat_name }} @if ($conversation->isSelfConversation())
    ({{ __('wirechat::chat.labels.you') }})
@endif
