<?php
require_once __DIR__ . '/../../Models/Order.php';

class CommandeControllerV1
{
    private static function lireId(string $id): ?int
    {
        $value = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        return $value === false ? null : $value;
    }

    private static function lireCorpsJson(): ?array
    {
        $data = json_decode(Flight::request()->getBody(), true);
        if (!is_array($data) || array_is_list($data)) {
            Reponse::erreur('Corps JSON invalide', 400);
            return null;
        }
        return $data;
    }

    private static function erreurValidation(array $errors): void
    {
        $field = (string) array_key_first($errors);
        Reponse::erreur($field . ' : ' . $errors[$field], 400);
    }

    public static function lister(): void
    {
        $liste = (new Order(Flight::db()))->lister();
        Flight::json($liste);
    }

    public static function lire(string $id): void
    {
        $orderId = self::lireId($id);
        if ($orderId === null) {
            Reponse::erreur('Identifiant de commande invalide', 400);
            return;
        }

        $commande = (new Order(Flight::db()))->trouver($orderId);

        if ($commande) {
            Flight::json($commande, 200);
        } else {
            Reponse::erreur('Commande non trouvée', 404);
        }
    }

    public static function creer(): void
    {
        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }
        $errors = Order::valider($data);
        if (!isset($data['customer_id'], $data['user_id'])) {
            $errors['customer_id'] = 'obligatoire';
            $errors['user_id'] = 'obligatoire';
        }
        if (isset($data['status']) && $data['status'] !== 'en_cours') {
            $errors['status'] = 'seul le statut en_cours est autorisé à la création';
        }
        if ($errors !== []) {
            self::erreurValidation($errors);
            return;
        }

        try {
            $id = (new Order(Flight::db()))->creer([
                'customer_id' => (int) $data['customer_id'],
                'user_id' => (int) $data['user_id'],
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'status' => 'en_cours',
            ]);
        } catch (PDOException) {
            Reponse::erreur('Client, utilisateur ou clé d’idempotence invalide', 400);
            return;
        }

        Flight::response()->header('Location', "/api/v1/commandes/$id");
        Flight::json(['id' => $id], 201);
    }

    public static function modifier(string $id): void
    {
        $orderId = self::lireId($id);
        $data = self::lireCorpsJson();
        if ($data === null) {
            return;
        }
        $errors = Order::valider($data);
        if (!isset($data['customer_id'], $data['user_id'])) {
            $errors['customer_id'] = 'obligatoire';
            $errors['user_id'] = 'obligatoire';
        }
        if ($orderId === null) {
            $errors['id'] = 'entier positif attendu';
        }
        if ($errors !== []) {
            self::erreurValidation($errors);
            return;
        }

        $model = new Order(Flight::db());
        if ($model->trouver($orderId) === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        try {
            $modified = $model->modifier($orderId, [
                'customer_id' => (int) $data['customer_id'],
                'user_id' => (int) $data['user_id'],
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);
        } catch (PDOException) {
            Reponse::erreur('Client, utilisateur ou clé d’idempotence invalide', 400);
            return;
        }
        if (!$modified) {
            Reponse::erreur('Seules les commandes en cours peuvent être modifiées', 400);
            return;
        }

        Flight::json($model->trouver($orderId), 200);
    }

    public static function supprimer(string $id): void
    {
        $orderId = self::lireId($id);
        if ($orderId === null) {
            Reponse::erreur('Identifiant de commande invalide', 400);
            return;
        }

        $model = new Order(Flight::db());
        if ($model->trouver($orderId) === null) {
            Reponse::erreur('Commande non trouvée', 404);
            return;
        }
        if (!$model->supprimer($orderId)) {
            Reponse::erreur('Seules les commandes en cours peuvent être supprimées', 400);
            return;
        }

        Flight::response()->clear()->status(204)->send();
    }
}
