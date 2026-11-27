<?php

namespace App\Exceptions;

use DomainException;
use GraphQL\Error\ClientAware;

/** A guideline rule was broken. The message is safe to show to the user. */
class RuleViolation extends DomainException implements ClientAware
{
    /** GraphQL may show this message to the client. */
    public function isClientSafe(): bool
    {
        return true;
    }
}
