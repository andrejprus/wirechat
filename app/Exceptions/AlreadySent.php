<?php

namespace Wirechat\Wirechat\Exceptions;

use RuntimeException;

/** Thrown inside the transaction of a send that is stored already, so that it stores nothing again. */
class AlreadySent extends RuntimeException {}
