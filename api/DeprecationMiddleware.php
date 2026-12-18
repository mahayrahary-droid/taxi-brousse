<?php

class DeprecationMiddleware
{
    public const SUNSET = 'Wed, 30 Jun 2027 23:59:59 GMT';
    public const LINK = '</api/v2>; rel="successor-version"';

    public function before(): void
    {
        $response = Flight::response();
        $response->header('Deprecation', 'true');
        $response->header('Sunset', self::SUNSET);
        $response->header('Link', self::LINK);
    }
}
