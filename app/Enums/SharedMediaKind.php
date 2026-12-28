<?php

namespace Wirechat\Wirechat\Enums;

/** What the shared media of a chat, and a search by type, are divided into. */
enum SharedMediaKind: string
{
    case MEDIA = 'media';
    case FILES = 'files';
    case LINKS = 'links';
    case MUSIC = 'music';
    case VOICE = 'voice';
}
