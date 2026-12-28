<?php

return [
    'nav' => [
        'appeals' => '이의 제기',
        'journal' => '작업 기록',
        'signins' => '로그인 기록',
    ],
    'filters' => [
        'all' => '전체',
        'from' => '시작',
        'to' => '종료',
        'export' => 'CSV 내보내기',
        'journal_search' => '사람, 대상 또는 IP로 검색',
        'signins_search' => '이메일 또는 IP로 검색',
    ],
    'columns' => [
        'number' => '번호',
        'time' => '시간',
        'actor' => '수행자',
        'action' => '작업',
        'subject' => '대상',
        'number_of_subject' => '대상 번호',
        'reason' => '사유',
        'before' => '변경 전',
        'after' => '변경 후',
        'ip' => 'IP 주소',
        'device' => '기기',
        'result' => '결과',
    ],
    'actions' => [
        'user_edited' => '계정 수정됨',
        'user_verified' => '관리자가 이메일 확인',
        'reset_sent' => '비밀번호 재설정 링크 보냄',
        'verification_sent' => '확인 메일 보냄',
        'user_restricted' => '사용자 제한됨',
        'user_unrestricted' => '사용자 제한 해제됨',
        'group_blocked' => '그룹 제한됨',
        'group_unblocked' => '그룹 제한 해제됨',
        'appeal_decided' => '이의 제기 처리됨',
        'user_blocked' => '사용자 차단됨',
        'user_unblocked' => '사용자 차단 해제됨',
        'group_deleted' => '그룹 삭제됨',
    ],
    'signins' => [
        'success' => '로그인 성공',
        'failed' => '실패한 시도',
    ],
];
