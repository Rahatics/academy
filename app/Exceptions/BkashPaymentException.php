<?php

namespace App\Exceptions;

use Exception;

class BkashPaymentException extends Exception
{
    protected $statusCode;
    
    public function __construct($message, $statusCode = 0, Exception $previous = null)
    {
        $this->statusCode = $statusCode;
        parent::__construct($message, $statusCode, $previous);
    }
    
    public function getStatusCode()
    {
        return $this->statusCode;
    }
}