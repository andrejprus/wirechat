<?php

return [
    'login' => [
        'title' => 'Đăng nhập',
        'submit' => 'Đăng nhập',
        'remember' => 'Duy trì đăng nhập',
        'forgot' => 'Quên mật khẩu?',
        'no_account' => 'Chưa có tài khoản?',
    ],
    'register' => [
        'title' => 'Tạo tài khoản',
        'submit' => 'Tạo tài khoản',
        'have_account' => 'Đã có tài khoản?',
    ],
    'forgot' => [
        'title' => 'Quên mật khẩu?',
        'intro' => 'Nhập địa chỉ email để nhận liên kết đặt mật khẩu mới.',
        'submit' => 'Gửi liên kết đặt lại mật khẩu',
        'sent' => 'Nếu địa chỉ này đã được đăng ký, chúng tôi đã gửi cho bạn email kèm liên kết đặt lại mật khẩu.',
    ],
    'reset' => [
        'title' => 'Đặt mật khẩu mới',
        'submit' => 'Lưu mật khẩu',
        'done' => 'Mật khẩu đã được thay đổi. Bây giờ bạn có thể đăng nhập.',
        'again' => 'Yêu cầu liên kết mới',
    ],
    'verify' => [
        'title' => 'Xác minh email',
        'intro' => 'Bạn cần xác nhận :email là địa chỉ email của mình. Mở liên kết trong email chúng tôi đã gửi để vào danh sách trò chuyện.',
        'resend' => 'Gửi lại liên kết',
        'sent' => 'Liên kết xác minh đã được gửi đến địa chỉ email của bạn.',
        'mail' => [
            'subject' => 'Xác minh địa chỉ email của bạn',
            'intro' => 'Nhấn nút bên dưới để xác nhận địa chỉ email và bắt đầu trò chuyện.',
            'action' => 'Xác minh email',
            'expires' => 'Liên kết này sẽ hết hạn sau :count phút.',
            'ignore' => 'Nếu bạn không tạo tài khoản, hãy bỏ qua email này.',
        ],
    ],
    'language' => 'Ngôn ngữ',
    'back' => 'Quay lại trang đăng nhập',
    'show_password' => 'Hiện mật khẩu',
    'logout' => 'Đăng xuất',
    'fields' => [
        'name' => 'Tên',
        'email' => 'Địa chỉ email',
        'password' => 'Mật khẩu',
        'new_password' => 'Mật khẩu mới',
        'password_confirmation' => 'Xác nhận mật khẩu',
    ],
    'errors' => [
        'failed' => 'Email hoặc mật khẩu không đúng.',
        'throttle' => 'Bạn đã thử quá nhiều lần. Vui lòng thử lại sau :seconds giây.',
        'reset' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.',
    ],
    'validation' => [
        'required' => 'Vui lòng nhập :attribute của bạn.',
        'string' => 'Vui lòng nhập :attribute dưới dạng văn bản.',
        'email' => 'Vui lòng nhập địa chỉ email hợp lệ.',
        'max' => [
            'string' => 'Vui lòng nhập :attribute dài tối đa :max ký tự.',
        ],
        'min' => [
            'string' => 'Vui lòng nhập :attribute gồm ít nhất :min ký tự.',
        ],
        'confirmed' => 'Mật khẩu không khớp.',
        'unique' => 'Đã có tài khoản sử dụng :attribute này.',
    ],
    'attributes' => [
        'name' => 'tên',
        'email' => 'địa chỉ email',
        'password' => 'mật khẩu',
        'token' => 'liên kết đặt lại mật khẩu',
    ],
    'mail' => [
        'subject' => 'Đặt lại mật khẩu của bạn',
        'greeting' => 'Xin chào :name,',
        'intro' => 'Bạn nhận được email này vì có yêu cầu đặt lại mật khẩu cho tài khoản của bạn.',
        'action' => 'Đặt lại mật khẩu',
        'expires' => 'Liên kết này sẽ hết hạn sau :count phút và chỉ dùng được một lần.',
        'ignore' => 'Nếu bạn không yêu cầu đặt lại mật khẩu, hãy bỏ qua email này.',
    ],
];
