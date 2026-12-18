<?php

class ApiVersionDispatcher
{
    public const MEDIA_TYPE_V1 = 'application/vnd.taxi-brousse.v1+json';
    public const MEDIA_TYPE_V2 = 'application/vnd.taxi-brousse.v2+json';
    public const VERSION_PAR_DEFAUT = 2;

    public static function lister(): void
    {
        self::executer(static function (int $version): void {
            if ($version === 1) {
                (new DeprecationMiddleware())->before();
                CommandeControllerV1::lister();
                return;
            }
            CommandeControllerV2::lister();
        });
    }

    public static function lire($id): void
    {
        self::executer(static function (int $version) use ($id): void {
            if ($version === 1) {
                (new DeprecationMiddleware())->before();
                CommandeControllerV1::lire($id);
                return;
            }
            CommandeControllerV2::lire($id);
        });
    }

    public static function creer(): void
    {
        self::executer(static function (int $version): void {
            if ($version === 1) {
                (new DeprecationMiddleware())->before();
                CommandeControllerV1::creer();
                return;
            }
            CommandeControllerV2::creer();
        });
    }

    public static function modifier($id): void
    {
        self::executer(static function (int $version) use ($id): void {
            if ($version === 1) {
                (new DeprecationMiddleware())->before();
                CommandeControllerV1::modifier($id);
                return;
            }
            CommandeControllerV2::modifier($id);
        });
    }

    public static function supprimer($id): void
    {
        self::executer(static function (int $version) use ($id): void {
            if ($version === 1) {
                (new DeprecationMiddleware())->before();
                CommandeControllerV1::supprimer($id);
                return;
            }
            CommandeControllerV2::supprimer($id);
        });
    }

    public static function negocierVersion(): ?int
    {
        $accept = trim(Flight::request()->getHeader('Accept'));
        if ($accept === '') {
            return self::VERSION_PAR_DEFAUT;
        }

        $candidats = [];
        $versionTaxiDemandee = false;

        foreach (explode(',', $accept) as $position => $entree) {
            $parties = array_map('trim', explode(';', $entree));
            $media = strtolower((string) array_shift($parties));
            if (preg_match('#^application/vnd\.taxi-brousse\.v([0-9]+)\+json$#', $media, $correspondance) !== 1) {
                continue;
            }

            $versionTaxiDemandee = true;
            $qualite = 1.0;
            foreach ($parties as $parametre) {
                if (preg_match('/^q=([0-9.]+)$/i', $parametre, $qualiteTrouvee) === 1) {
                    $qualite = (float) $qualiteTrouvee[1];
                }
            }

            if ($qualite <= 0) {
                continue;
            }

            $version = (int) $correspondance[1];
            if ($version === 1 || $version === 2) {
                $candidats[] = [
                    'version' => $version,
                    'qualite' => $qualite,
                    'position' => $position,
                ];
            }
        }

        if ($candidats === []) {
            return $versionTaxiDemandee ? null : self::VERSION_PAR_DEFAUT;
        }

        usort($candidats, static function (array $a, array $b): int {
            if ($a['qualite'] === $b['qualite']) {
                return $a['position'] <=> $b['position'];
            }

            return $b['qualite'] <=> $a['qualite'];
        });

        return $candidats[0]['version'];
    }

    private static function executer(callable $callback): void
    {
        Flight::response()->header('Vary', 'Accept');
        $version = self::negocierVersion();
        if ($version === null) {
            Reponse::erreurV2(
                'NEGOCIATION_IMPOSSIBLE',
                'Version demandée non prise en charge.',
                406
            );
            return;
        }

        $callback($version);
    }
}
