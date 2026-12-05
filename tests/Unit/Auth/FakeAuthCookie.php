<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Utils\AuthCookie;

/**
 * Cookie d'authentification sans en-tête HTTP : retient ce qui serait envoyé au navigateur.
 */
class FakeAuthCookie extends AuthCookie
{
    /** @var string|null Valeur que le navigateur garderait (null = cookie effacé) */
    public $browserValue;

    /** @var int */
    public $expiresAt = 0;

    protected function send(string $value, int $expiresAt): void
    {
        $this->browserValue = $value === '' ? null : $value;
        $this->expiresAt = $expiresAt;
    }
}
