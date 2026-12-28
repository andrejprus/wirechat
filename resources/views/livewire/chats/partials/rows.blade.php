@each('wirechat::livewire.chats.partials.row', $inheritRowContext ? [] : $conversationRows, 'row')
@includeWhen($inheritRowContext, 'wirechat::livewire.chats.partials.published-rows')
