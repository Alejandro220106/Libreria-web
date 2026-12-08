<?php

namespace Src\Reconciliation\Domain\Exceptions;

use RuntimeException;

/** The proposal is not in a state that allows the requested action. */
class InvalidProposalAction extends RuntimeException {}
