<?php

declare(strict_types=1);

namespace Maya\Controllers;

class ErrorController
{
    public function notFound(array $params): void
    {
        http_response_code(404);
        require __DIR__ . '/../views/errors/404.php';
    }
}
