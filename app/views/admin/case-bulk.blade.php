<x-wirechat::card>
    <div class="grid gap-3 @2xl:grid-cols-2">
        @include('app::admin.field', ['name' => 'liftReason', 'label' => __('account::restrictions.lift_reason'), 'long' => false])
        @include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
    </div>
</x-wirechat::card>
