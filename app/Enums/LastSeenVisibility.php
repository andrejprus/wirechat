<?php

namespace Wirechat\Wirechat\Enums;

enum LastSeenVisibility: string
{
    case EVERYBODY = 'everybody';
    case CONTACTS = 'contacts';
    case NOBODY = 'nobody';
}
