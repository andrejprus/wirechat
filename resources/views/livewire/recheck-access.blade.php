@script
<script>
    // A rejected write has no Livewire effects, even when access loss
    // would normally close the chat. Recheck once, without retrying it.
    let checkingAccess = false;
    $wire.interceptMessage(({ onError }) => {
        onError(({ response, preventDefault }) => {
            if (![401, 403].includes(response.status) || !$wire.$el.isConnected) return;

            if (checkingAccess || response.status === 401) {
                // Keep the original error dialog. A denied read also rules out
                // displaying the previous actor's list or another open widget.
                if (checkingAccess) preventDefault();
                window.dispatchEvent(new CustomEvent('wc-panel-denied', {
                    detail: { panel: $wire.panel, viewer: $wire.wirechatViewer },
                }));
                return;
            }

            checkingAccess = true;
            const finish = () => { checkingAccess = false };
            $wire.$refresh().then(finish, finish);
        });
    });
</script>
@endscript
