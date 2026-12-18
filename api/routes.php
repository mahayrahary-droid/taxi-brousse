<?php

Flight::route('GET /api', [ApiController::class, 'index']);

Flight::group('/api/v1', function () {
    Flight::route('GET /commandes', [CommandeControllerV1::class, 'lister']);
    Flight::route('GET /commandes/@id', [CommandeControllerV1::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV1::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV1::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV1::class, 'supprimer']);
}, [new DeprecationMiddleware()]);

Flight::group('/api/v2', function () {
    Flight::route('GET /commandes', [CommandeControllerV2::class, 'lister']);
    Flight::route('GET /commandes/@id', [CommandeControllerV2::class, 'lire']);
    Flight::route('POST /commandes', [CommandeControllerV2::class, 'creer']);
    Flight::route('PUT /commandes/@id', [CommandeControllerV2::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [CommandeControllerV2::class, 'supprimer']);
});

Flight::group('/api', function () {
    Flight::route('GET /commandes', [ApiVersionDispatcher::class, 'lister']);
    Flight::route('GET /commandes/@id', [ApiVersionDispatcher::class, 'lire']);
    Flight::route('POST /commandes', [ApiVersionDispatcher::class, 'creer']);
    Flight::route('PUT /commandes/@id', [ApiVersionDispatcher::class, 'modifier']);
    Flight::route('DELETE /commandes/@id', [ApiVersionDispatcher::class, 'supprimer']);
});
