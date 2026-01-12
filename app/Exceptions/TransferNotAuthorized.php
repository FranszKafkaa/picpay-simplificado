<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

class TransferNotAuthorized extends HttpException
{
    public function __construct(string $message = '', int $code = 403)
    {
        parent::__construct($code, $message);
    }
}
