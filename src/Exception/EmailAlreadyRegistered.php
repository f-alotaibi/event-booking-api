<?php

declare(strict_types=1);

namespace App\Exception;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

/**
 * A domain error, not an HTTP one: the attribute tells Symfony's error handling
 * which status to answer with, so the service never deals with HTTP.
 */
#[WithHttpStatus(Response::HTTP_CONFLICT)]
final class EmailAlreadyRegistered extends \DomainException
{
    public function __construct()
    {
        parent::__construct('This email is already registered.');
    }
}
