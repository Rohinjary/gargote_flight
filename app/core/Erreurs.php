<?php
declare(strict_types=1);

class Erreurs
{
    public static function enregistrer(): void
    {
        Flight::map('error', [self::class, 'serveur']);
        Flight::map('notFound', static function (): void {
            $path = Flight::request()->url;
            if ($path === '/api' || str_starts_with($path, '/api/')) {
                Flight::json(['erreur' => 'Route API introuvable'], 404);
                return;
            }

            self::afficher(404, 'Page introuvable', 'Vérifiez l’adresse ou retournez à l’accueil.');
        });
    }

    public static function serveur(Throwable $error): void
    {
        error_log((string) $error);
        self::afficher(500, 'Une erreur est survenue', 'Réessayez dans quelques instants.');
    }

    private static function afficher(int $status, string $titre, string $message): void
    {
        if (ob_get_level() > 0 && (ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_CLEANABLE)) {
            ob_clean();
        }

        ob_start();
        require __DIR__ . '/../Views/errors/status.php';
        $html = ob_get_clean();

        Flight::response()->clear()->status($status)->write($html)->send();
    }
}
