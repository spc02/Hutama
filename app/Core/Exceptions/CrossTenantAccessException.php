<?php

namespace App\Core\Exceptions;

use Exception;

class CrossTenantAccessException extends Exception
{
    public function __construct(string $message = "Akses lintas tenant ditolak. Operasi ini melanggar isolasi data multi-tenant.")
    {
        parent::__construct($message, 403);
    }
}
