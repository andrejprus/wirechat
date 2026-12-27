<?php

namespace Wirechat\Wirechat\Enums;

/** What a member is doing right now, shown to the others. */
enum ChatAction: string
{
    case TYPING = 'typing';
    case RECORDING_VOICE = 'voice';
    case RECORDING_VIDEO = 'video';
    case SENDING_PHOTO = 'photo';
    case SENDING_VIDEO = 'video_upload';
    case SENDING_FILE = 'file';
    case CANCEL = 'cancel';
}
