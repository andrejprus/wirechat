<?php

return [
    'login' => [
        'title' => '로그인',
        'submit' => '로그인',
        'remember' => '로그인 상태 유지',
        'forgot' => '비밀번호를 잊으셨나요?',
        'no_account' => '아직 계정이 없으신가요?',
    ],
    'register' => [
        'title' => '계정 만들기',
        'submit' => '계정 만들기',
        'have_account' => '이미 가입하셨나요?',
    ],
    'forgot' => [
        'title' => '비밀번호를 잊으셨나요?',
        'intro' => '이메일 주소를 입력하시면 새 비밀번호를 설정할 수 있는 링크를 보내 드립니다.',
        'submit' => '재설정 링크 보내기',
        'sent' => '등록된 이메일 주소라면 비밀번호 재설정 링크를 해당 주소로 보냈습니다.',
    ],
    'reset' => [
        'title' => '새 비밀번호 설정',
        'submit' => '비밀번호 저장',
        'done' => '비밀번호를 변경했습니다. 이제 로그인할 수 있습니다.',
        'again' => '새 링크 요청',
    ],
    'verify' => [
        'title' => '이메일 인증',
        'intro' => ':email 주소가 본인 소유인지 확인해야 합니다. 보내 드린 이메일의 링크를 열면 채팅 목록이 표시됩니다.',
        'resend' => '링크 다시 보내기',
        'sent' => '이메일 주소로 인증 링크를 보냈습니다.',
        'mail' => [
            'subject' => '이메일 주소를 인증해 주세요',
            'intro' => '버튼을 눌러 이메일 주소를 인증하고 채팅을 시작하세요.',
            'action' => '이메일 인증하기',
            'expires' => '이 링크는 :count분 후에 만료됩니다.',
            'ignore' => '계정을 만들지 않으셨다면 이 이메일을 무시하셔도 됩니다.',
        ],
    ],
    'language' => '언어',
    'back' => '로그인 화면으로 돌아가기',
    'show_password' => '비밀번호 표시',
    'logout' => '로그아웃',
    'fields' => [
        'name' => '이름',
        'email' => '이메일',
        'password' => '비밀번호',
        'new_password' => '새 비밀번호',
        'password_confirmation' => '비밀번호 확인',
    ],
    'errors' => [
        'failed' => '이메일 주소 또는 비밀번호가 올바르지 않습니다.',
        'throttle' => '시도 횟수가 너무 많습니다. :seconds초 후에 다시 시도해 주세요.',
        'reset' => '재설정 링크가 잘못되었거나 만료되었습니다.',
    ],
    'validation' => [
        'required' => ':attribute 항목을 입력해 주세요.',
        'string' => ':attribute 항목은 텍스트여야 합니다.',
        'email' => '올바른 이메일 주소를 입력해 주세요.',
        'max' => [
            'string' => ':attribute 항목은 :max자 이내로 입력해 주세요.',
        ],
        'min' => [
            'string' => ':attribute 항목은 :min자 이상 입력해 주세요.',
        ],
        'confirmed' => '비밀번호가 일치하지 않습니다.',
        'unique' => '이미 등록된 :attribute입니다.',
    ],
    'attributes' => [
        'name' => '이름',
        'email' => '이메일 주소',
        'password' => '비밀번호',
        'token' => '재설정 링크',
    ],
    'mail' => [
        'subject' => '비밀번호 재설정 안내',
        'greeting' => ':name님, 안녕하세요.',
        'intro' => '회원님의 계정에 비밀번호 재설정 요청이 접수되어 이 이메일을 보내 드립니다.',
        'action' => '비밀번호 재설정',
        'expires' => '이 링크는 :count분 후에 만료되며 한 번만 사용할 수 있습니다.',
        'ignore' => '비밀번호 재설정을 요청하지 않으셨다면 이 이메일을 무시하셔도 됩니다.',
    ],
];
