<?php

namespace Core;

/**
 * Middleware — رابط میدلور
 */
abstract class Middleware
{
    /**
     * اجرای میدلور
     * اگر false برگردونه، اجرا متوقف میشه
     */
    abstract public function handle(array $params = []): bool;
}
