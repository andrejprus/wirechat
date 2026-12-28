@extends($pageLayout)

@section('content')
    <livewire:wirechat.chat.lock :panel="$panel" :conversation="$conversation->getKey()" />
@endsection
