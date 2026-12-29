<?php

namespace Wirechat\Wirechat\Rules;

/** The rules of a group's name, description and photo. */
final class GroupDetails
{
    public const array NAME = ['required', 'string', 'max:120'];

    public const array DESCRIPTION = ['nullable', 'string', 'max:500'];

    public const array PHOTO = ['image', 'max:12024', 'nullable', 'mimes:png,jpg,jpeg,webp'];
}
