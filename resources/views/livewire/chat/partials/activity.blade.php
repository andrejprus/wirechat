@if ($reportsActivity)
    <span x-data="wirechatActivity(@js((string) $conversation->getKey()))" x-effect="report()" hidden></span>
@endif
