<label>Draft <input wire:model.live="input"></label>
<button type="button" wire:click="save">Save</button>
<p>Editor {{ $revision }} {{ $input }} {{ $shared }} {{ $parentData ?? 'isolated' }} {{ $composed ?? '' }}</p>
@error('input')
    <span role="alert">{{ $message }}</span>
@enderror
