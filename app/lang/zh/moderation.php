<?php

return [
    'nav' => [
        'appeals' => '申诉',
        'journal' => '操作日志',
        'signins' => '登录记录',
    ],
    'filters' => [
        'all' => '全部',
        'from' => '从',
        'to' => '到',
        'export' => '导出 CSV',
        'journal_search' => '按人员、对象或 IP 搜索',
        'signins_search' => '按邮箱或 IP 搜索',
    ],
    'columns' => [
        'number' => '编号',
        'time' => '时间',
        'actor' => '操作人',
        'action' => '操作',
        'subject' => '对象',
        'number_of_subject' => '对象编号',
        'reason' => '原因',
        'before' => '变更前',
        'after' => '变更后',
        'ip' => 'IP 地址',
        'device' => '设备',
        'result' => '结果',
    ],
    'actions' => [
        'user_edited' => '账号已编辑',
        'user_verified' => '管理员已确认邮箱',
        'reset_sent' => '已发送密码重置链接',
        'verification_sent' => '已发送确认邮件',
        'user_restricted' => '用户已限制',
        'user_unrestricted' => '用户限制已解除',
        'group_blocked' => '群组已限制',
        'group_unblocked' => '群组限制已解除',
        'appeal_decided' => '申诉已处理',
        'user_blocked' => '已封禁用户',
        'user_unblocked' => '已解封用户',
        'group_deleted' => '已删除群组',
    ],
    'signins' => [
        'success' => '登录成功',
        'failed' => '登录失败',
    ],
];
