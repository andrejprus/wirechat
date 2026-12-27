<?php

namespace Wirechat\Wirechat\Exceptions;

use RuntimeException;

/** @internal Roll back the send when an Eloquent observer cancels a write. */
final class MessageWriteCancelled extends RuntimeException {}
