@include('app::admin.group-head')

<x-wirechat::disclosure :title="__('account::groups.manage.member_confirm')" icon="lock" :open="$errors->has('confirmReason') || $errors->has('confirmSecret') || $errors->has('confirmComment')" wire:key="member-confirm-{{ $errors->has('confirmReason') || $errors->has('confirmSecret') || $errors->has('confirmComment') ? 'refused' : 'ready' }}">
    <div class="flex max-w-2xl flex-col gap-3">
        @include('app::admin.confirm')
    </div>
</x-wirechat::disclosure>
