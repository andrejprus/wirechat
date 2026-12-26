<?php

namespace Wirechat\Wirechat\Support\Enums;

enum MessageRequestTab: string
{
    case Incoming = 'incoming';

    case Outgoing = 'outgoing';
}
