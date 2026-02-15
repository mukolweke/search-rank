<?php

namespace App\Exceptions;

use Exception;

class DuplicateDocumentException extends Exception
{
    public function __construct(string $message = 'A document with identical content already exists')
    {
        parent::__construct($message);
    }
}
