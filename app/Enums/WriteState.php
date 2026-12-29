<?php

namespace Wirechat\Wirechat\Enums;

/** How a write of the composer ended, when no guard refused it outright. */
enum WriteState
{
    /** Written by this request. */
    case Done;

    /** Stored before: a repeat, which writes nothing again. */
    case Repeated;

    /** Nothing to change. */
    case Unchanged;

    /** The input did not pass its rules. */
    case Invalid;

    /** A waiting message request has no room for it. */
    case Full;

    /** A hook of the application refused a write, and nothing of it was kept. */
    case Incomplete;
}
