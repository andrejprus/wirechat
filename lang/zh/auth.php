<?php

return [
    'login' => [
        'title' => '登录',
        'submit' => '登录',
        'remember' => '保持登录状态',
        'forgot' => '忘记密码？',
        'no_account' => '还没有账号？',
    ],
    'register' => [
        'title' => '创建账号',
        'submit' => '创建账号',
        'have_account' => '已有账号？',
    ],
    'forgot' => [
        'title' => '忘记密码？',
        'intro' => '请输入邮箱地址，我们会向该邮箱发送设置新密码的链接。',
        'submit' => '发送重置链接',
        'sent' => '如果该邮箱已注册，密码重置链接已发送至该邮箱。',
    ],
    'reset' => [
        'title' => '设置新密码',
        'submit' => '保存密码',
        'done' => '密码已更改。现在可以登录了。',
        'again' => '获取新链接',
    ],
    'verify' => [
        'title' => '验证邮箱',
        'intro' => '请确认 :email 是你的邮箱。点击验证邮件中的链接，即可进入聊天列表。',
        'resend' => '重新发送链接',
        'sent' => '验证链接已发送至你的邮箱。',
        'mail' => [
            'subject' => '请验证你的邮箱地址',
            'intro' => '点击按钮验证邮箱地址，即可开始聊天。',
            'action' => '验证邮箱',
            'expires' => '此链接将在 :count 分钟后失效。',
            'ignore' => '如果你没有创建账号，请忽略这封邮件。',
        ],
    ],
    'language' => '语言',
    'back' => '返回登录',
    'show_password' => '显示密码',
    'logout' => '退出登录',
    'fields' => [
        'name' => '姓名',
        'email' => '邮箱',
        'password' => '密码',
        'new_password' => '新密码',
        'password_confirmation' => '确认密码',
    ],
    'errors' => [
        'failed' => '邮箱或密码错误。',
        'throttle' => '尝试次数过多。请在 :seconds 秒后重试。',
        'reset' => '此重置链接无效或已过期。',
    ],
    'validation' => [
        'required' => '请输入:attribute。',
        'string' => ':attribute必须是文本。',
        'email' => '请输入有效的邮箱地址。',
        'max' => [
            'string' => ':attribute不能超过 :max 个字符。',
        ],
        'min' => [
            'string' => ':attribute至少需要 :min 个字符。',
        ],
        'confirmed' => '两次输入的密码不一致。',
        'unique' => '该:attribute已注册。',
    ],
    'attributes' => [
        'name' => '姓名',
        'email' => '邮箱地址',
        'password' => '密码',
        'token' => '重置链接',
    ],
    'mail' => [
        'subject' => '重置你的密码',
        'greeting' => ':name，你好！',
        'intro' => '我们收到了重置你账号密码的请求，因此向你发送了这封邮件。',
        'action' => '重置密码',
        'expires' => '此链接将在 :count 分钟后失效，且只能使用一次。',
        'ignore' => '如果你没有请求重置密码，请忽略这封邮件。',
    ],
];
