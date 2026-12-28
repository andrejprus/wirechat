@include('app::admin.group-head')

<details class="rounded-lg border border-zinc-200 p-2 text-sm dark:border-zinc-700" @if ($errors->has('confirmReason') || $errors->has('confirmSecret') || $errors->has('confirmComment')) open @endif>
    <summary class="flex cursor-pointer items-center gap-2"><x-wirechat::glyph name="lock" />{{ __('account::groups.manage.member_confirm') }}</summary>
    <div class="mt-2 flex flex-col gap-2">
        @include('app::admin.confirm')
    </div>
</details>
