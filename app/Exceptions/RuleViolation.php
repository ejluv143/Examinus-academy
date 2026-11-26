<?php

namespace App\Exceptions;

use DomainException;

/** A guideline rule was broken. The message is safe to show to the user. */
class RuleViolation extends DomainException {}
