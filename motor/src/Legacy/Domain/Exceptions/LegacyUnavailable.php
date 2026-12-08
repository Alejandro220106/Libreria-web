<?php

namespace Src\Legacy\Domain\Exceptions;

use RuntimeException;

/**
 * The legacy system could not give us its inventory: it answered with a
 * SOAP Fault, timed out or could not be reached. The call is already in the
 * integration log; whoever catches this decides how to go on without crashing.
 */
class LegacyUnavailable extends RuntimeException {}
