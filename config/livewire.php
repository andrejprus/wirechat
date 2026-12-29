<?php

use Wirechat\Wirechat\Middleware\RefuseUploadsWithoutRoom;

/*
| The local application's Livewire settings. Livewire merges only the top level,
| so the whole temporary_file_upload array is repeated here.
|
| Chat media, files and recorded video messages may be 50 MB (ChatPanelProvider).
| PHP's upload_max_filesize and post_max_size and the web server's body limit
| must allow that too.
*/

return [
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:51200'],
        'directory' => null,
        // No upload while the disk is nearly full or an account is far past its day's share.
        'middleware' => ['throttle:30,1,livewire-upload', RefuseUploadsWithoutRoom::class],
        'preview_mimes' => [
            'png', 'bmp', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma', 'webm',
        ],
        // Minutes a signed upload stays valid: a 50 MB file on a slow line takes a while.
        'max_upload_time' => 15,
        'cleanup' => true,
    ],
];
