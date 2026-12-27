{{-- Tells the other members what is being typed, recorded or uploaded. Inside the composer's Alpine scope. --}}
@if ($this->panel()->hasPresence() && $this->panel()->hasBroadcasting() && ! $conversation->isSelfConversation())
    <span x-data="wirechatActivity(@js((string) $conversation->getKey()))" x-effect="report()" hidden></span>
@endif
