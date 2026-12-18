<?php

class ApiController
{
    public static function index(): void
    {
        Reponse::ok([
            'versions' => [
                [
                    'version' => 'v1',
                    'url' => '/api/v1',
                    'etat' => 'dépréciée',
                    'accept' => ApiVersionDispatcher::MEDIA_TYPE_V1,
                ],
                [
                    'version' => 'v2',
                    'url' => '/api/v2',
                    'etat' => 'stable',
                    'accept' => ApiVersionDispatcher::MEDIA_TYPE_V2,
                ],
            ],
        ]);
    }
}
