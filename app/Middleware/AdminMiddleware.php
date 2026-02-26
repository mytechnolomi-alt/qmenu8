<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Auth;

class AdminMiddleware extends Middleware
{
    public function handle(array $params = []): bool
    {
        if (!Auth::check() || !Auth::isAdmin()) {
            abort(403, 'دسترسی غیرمجاز');
            return false;
        }
        return true;
    }
}
