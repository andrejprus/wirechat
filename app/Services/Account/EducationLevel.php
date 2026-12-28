<?php

declare(strict_types=1);

namespace App\Services\Account;

/** The levels of an education entry. */
enum EducationLevel: string
{
    case School = 'school';
    case Vocational = 'vocational';
    case IncompleteHigher = 'incomplete_higher';
    case Bachelor = 'bachelor';
    case Master = 'master';
    case Doctorate = 'doctorate';
    case Courses = 'courses';

    public function label(): string
    {
        return __('account::background.levels.'.$this->value);
    }
}
