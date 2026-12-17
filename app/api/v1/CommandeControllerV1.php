<?php
require_once __DIR__ . '/../../Models/Order.php';

class CommandeControllerV1
{
    public static function lister(): void
    {
        $liste = (new Order(Flight::db()))->lister();
        Flight::json($liste);
    }

    public static function lire(int $id): void
    {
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
