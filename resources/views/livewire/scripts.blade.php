@assets
    @isset($markUrl)
        <script src="{{ $markUrl }}" data-navigate-track></script>
    @endisset
    <script src="{{ $runtimeUrl }}" data-navigate-once data-navigate-track></script>
@endassets
