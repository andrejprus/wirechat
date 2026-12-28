<?php

return [
    'settings' => [
        'hide_phone' => [
            'label' => 'Không cho người khác tìm tôi bằng số điện thoại',
            'description' => 'Mặc định bật: không thể xác minh số ở đây vì không gửi SMS. Tắt để được tìm bằng số đầy đủ. Số do hai tài khoản khai sẽ không tìm ra tài khoản nào.',
        ],
        'hide_email' => [
            'label' => 'Không cho người khác tìm tôi bằng địa chỉ email',
            'description' => 'Khi bật, tìm bằng địa chỉ đầy đủ của bạn sẽ không ra bạn. Tên và tên người dùng vẫn dùng được. Đăng nhập và đặt lại mật khẩu không bị ảnh hưởng.',
        ],
    ],
    'phone' => [
        'label' => 'Số điện thoại',
        'hint' => 'Không bắt buộc. Bắt đầu bằng + và mã quốc gia (:code). Người khác không bao giờ thấy. Lưu ô trống để xóa.',
        'format' => 'Nhập đầy đủ số, bắt đầu bằng + và mã quốc gia.',
        'too_many' => 'Bạn đã đổi số quá nhiều lần. Hãy thử lại vào ngày mai.',
        'save' => 'Lưu số',
        'saved' => 'Đã lưu số điện thoại.',
        'removed' => 'Đã xóa số điện thoại.',
    ],
];
