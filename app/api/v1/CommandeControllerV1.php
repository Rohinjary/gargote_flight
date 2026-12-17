<?php
require_once __DIR__ . '/../../Models/Order.php';

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = (new Order(Flight::db()))->lister();
        Flight::json($liste);
    }

    public static function lire(string $id): void
    {
        $id = (int) $id;

        $commande = (new Order(Flight::db()))->trouver($id);

        if ($commande) {
            Flight::json($commande, 200);
        } else {
            Flight::json([
                'message' => 'Commande non trouvée'
            ], 404);
        }
    }
}
