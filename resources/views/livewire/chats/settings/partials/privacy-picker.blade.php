{{-- The person search of the open privacy list. Takes $picks: [whether to let through, button label]. --}}
<x-wirechat::settings-people-search model="privacySearch" dusk="settings-privacy-search" :results="$privacyResults"
    :searching="$privacySearching" method="addPrivacyException" :picks="$picks" button-dusk="settings-privacy-pick"
    allow="allow" deny="deny" :deny-icon="$privacyList === 'blocked' ? 'blocked' : 'never'" />
