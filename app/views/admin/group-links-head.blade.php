@include('app::admin.group-head')

@if ($tab === 'requests' && $canManage)
    <div class="max-w-xl">@include('app::admin.field', ['name' => 'rejectReason', 'label' => __('account::groups.requests.reject_reason'), 'long' => false])</div>
@endif
