<?php

namespace Wirechat\Wirechat\Enums;

/**
 * Values accepted by `wirechat.storage.visibility`.
 */
enum StorageVisibility: string
{
    case PUBLIC = 'public';
    case PRIVATE = 'private';
}
