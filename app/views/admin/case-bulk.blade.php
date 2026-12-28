@include('app::admin.field', ['name' => 'liftReason', 'label' => __('account::restrictions.lift_reason'), 'long' => false])
@include('app::admin.field', ['name' => 'password', 'label' => __('account::restrictions.password'), 'long' => false, 'inputType' => 'password'])
