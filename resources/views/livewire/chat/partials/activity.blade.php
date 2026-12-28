@if ($this->panel()->hasPresence() && $this->panel()->hasBroadcasting() && ! $conversation->isSelfConversation())
    <span x-data="wirechatActivity(@js((string) $conversation->getKey()))" x-effect="report()" hidden></span>
@endif
