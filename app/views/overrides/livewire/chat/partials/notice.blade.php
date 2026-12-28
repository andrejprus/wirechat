@if ($conversation->isPrivate())
    <livewire:app.occasion-cards :panel="$this->panel" :widget="$this->isWidget()" :conversation="$conversation->getKey()" :key="'occasion-chat-'.$conversation->getKey()" />
@endif
