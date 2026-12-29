@include('app::admin.group-head')

@if ($tab === 'requests' && $canManage)
    <div class="wc-gutter">@include('app::admin.field', ['name' => 'rejectReason', 'label' => __('account::groups.requests.reject_reason'), 'long' => false])</div>
@endif
