<?php
// api/DeprecationMiddleware.php
// Middleware pour signaler qu'une version d'API est dépréciée.
// On l'appliquera au groupe /api/v1 seulement (pas v2).

class DeprecationMiddleware
{
    // Méthode appelée avant le traitement de la route (before filter).
    public static function before(): void
    {
        // Deprecation: indique au client que cette version est dépréciée.
        // "true" = version dépréciée (signal standard).
        header('Deprecation: true');

        // Sunset: date prévue de retrait de cette version.
        // Le client sait jusqu'à quand la v1 reste disponible.
        header('Sunset: Wed, 31 Dec 2026 23:59:59 GMT');

        // Link: indique la version qui remplace celle-ci.
        // rel="successor-version" = lien vers la version suivante/recommandée.
        header('Link: </api/v2>; rel="successor-version"');
    }
}
