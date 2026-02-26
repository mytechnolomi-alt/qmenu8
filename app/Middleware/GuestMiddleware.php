<?php

namespace App\Middleware;

use Core\Middleware;
use Core\Auth;

class GuestMiddleware extends Middleware
{
    public function handle(array $params = []): bool
    {
        if (Auth::check()) {
            redirect(url('admin/dashboard'));
            return false;
        }
        return true;
    }
}
