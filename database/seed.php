<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/config.php';

$dbPath = defined('DB_PATH') ? DB_PATH : __DIR__ . '/../storage/database.sqlite';
$storageDir = dirname($dbPath);
if (!is_dir($storageDir)) {
    mkdir($storageDir, 0775, true);
}

$pdo = new PDO('sqlite:' . $dbPath, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$pdo->exec('PRAGMA foreign_keys = ON;');

$schema = file_get_contents(__DIR__ . '/schema.sql');
$pdo->exec($schema);

// Réinitialisation propre pour un seed relançable en développement
$pdo->exec('DELETE FROM journal; DELETE FROM taches; DELETE FROM users;');
$pdo->exec("DELETE FROM sqlite_sequence WHERE name IN ('users', 'taches', 'journal');");

$stmtUser = $pdo->prepare('
    INSERT INTO users (nom, prenom, email, password_hash, telephone, role, actif, par_page, tentatives, bloque_jusqua)
    VALUES (:nom, :prenom, :email, :password_hash, :telephone, :role, :actif, :par_page, 0, NULL)
');

$users = [
    [
        'nom' => 'Admin',
        'prenom' => 'Systeme',
        'email' => 'admin@example.test',
        'password_hash' => password_hash('Admin123!', PASSWORD_DEFAULT),
        'telephone' => '0340000001',
        'role' => 'admin',
        'actif' => 1,
        'par_page' => 10,
    ],
    [
        'nom' => 'Rakoto',
        'prenom' => 'Alice',
        'email' => 'alice@example.test',
        'password_hash' => password_hash('Alice123!', PASSWORD_DEFAULT),
        'telephone' => '0340000002',
        'role' => 'user',
        'actif' => 1,
        'par_page' => 10,
    ],
    [
        'nom' => 'Rabe',
        'prenom' => 'Bob',
        'email' => 'bob@example.test',
        'password_hash' => password_hash('Bob123!', PASSWORD_DEFAULT),
        'telephone' => '0340000003',
        'role' => 'user',
        'actif' => 1,
        'par_page' => 5,
    ],
];

foreach ($users as $u) {
    $stmtUser->execute($u);
}

$adminId = (int) $pdo->query("SELECT id FROM users WHERE email = 'admin@example.test'")->fetchColumn();
$aliceId = (int) $pdo->query("SELECT id FROM users WHERE email = 'alice@example.test'")->fetchColumn();
$bobId   = (int) $pdo->query("SELECT id FROM users WHERE email = 'bob@example.test'")->fetchColumn();

$stmtTache = $pdo->prepare('
    INSERT INTO taches (user_id, titre, description, statut, priorite, echeance, updated_at, termine_le, deleted_at)
    VALUES (:user_id, :titre, :description, :statut, :priorite, :echeance, :updated_at, :termine_le, :deleted_at)
');

$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$lastWeek = date('Y-m-d', strtotime('-6 days'));
$tomorrow = date('Y-m-d', strtotime('+1 day'));
$nextWeek = date('Y-m-d', strtotime('+7 day'));
$now = date('Y-m-d H:i:s');

$taches = [
    // Alice (12 tâches)
    [$aliceId, 'Preparer le cahier des charges', 'Valider le perimetre fonctionnel', 'terminee', 1, $lastWeek, $now, $now, null],
    [$aliceId, 'Configurer la base SQLite', 'Verifier PRAGMA foreign_keys = ON', 'terminee', 1, $yesterday, $now, $now, null],
    [$aliceId, 'Relire la PR de connexion', 'Verifier gestion session et tentatives', 'en_cours', 1, $yesterday, $now, null, null],
    [$aliceId, 'Corriger le style du tableau', 'Aligner badges et colonnes', 'a_faire', 2, $yesterday, $now, null, null],
    [$aliceId, 'Rediger la documentation API', 'Lister les routes et codes retour', 'en_cours', 2, $tomorrow, $now, null, null],
    [$aliceId, 'Tester la pagination', 'Verifier LIMIT et OFFSET avec par_page', 'a_faire', 3, $nextWeek, $now, null, null],
    [$aliceId, 'Nettoyer les anciens logs', 'Archiver les entrees de test', 'terminee', 3, $lastWeek, $now, $now, null],
    [$aliceId, 'Verifier la corbeille', 'Tester restauration et suppression', 'a_faire', 2, $nextWeek, $now, null, null],
    [$aliceId, 'Mettre a jour le layout', 'Verifier fil d Ariane et alertes', 'en_cours', 1, $today, $now, null, null],
    [$aliceId, 'Auditer les formulaires', 'Verifier jeton CSRF sur chaque POST', 'a_faire', 1, $yesterday, $now, null, null],
    [$aliceId, 'Tache archivee test', 'Supprimee logiquement pour test corbeille', 'a_faire', 2, $tomorrow, $now, null, $now],
    [$aliceId, 'Ancienne tache supprimee', 'Exemple dans la corbeille', 'en_cours', 3, $nextWeek, $now, null, $now],

    // Bob (10 tâches)
    [$bobId, 'Creer TacheRepository', 'Methodes find et create filtrees', 'terminee', 1, $yesterday, $now, $now, null],
    [$bobId, 'Ecrire TacheValidator', 'Regles titre, statut, priorite, date', 'en_cours', 1, $yesterday, $now, null, null],
    [$bobId, 'Implementer /taches/nouvelle', 'Formulaire avec conservation saisie', 'a_faire', 1, $tomorrow, $now, null, null],
    [$bobId, 'Ajouter recherche differee', 'Delai 400 ms dans taches.js', 'a_faire', 2, $nextWeek, $now, null, null],
    [$bobId, 'Verifier acces inter-utilisateurs', 'Retourner 404 si mauvais user_id', 'en_cours', 1, $yesterday, $now, null, null],
    [$bobId, 'Tracer modifications tache', 'Enregistrer les champs modifies', 'a_faire', 2, $nextWeek, $now, null, null],
    [$bobId, 'Verifier termine_le', 'Remplir date lors du passage terminee', 'terminee', 3, $lastWeek, $now, $now, null],
    [$bobId, 'Tester suppression definitive', 'Log avant DELETE avec titre', 'a_faire', 2, $tomorrow, $now, null, null],
    [$bobId, 'Tache corbeille Bob', 'Element supprime pour test', 'a_faire', 3, $nextWeek, $now, null, $now],
    [$bobId, 'Revue finale binome', 'Verifier coherence filtres et totaux', 'a_faire', 1, $nextWeek, $now, null, null],
];

foreach ($taches as $t) {
    $stmtTache->execute([
        'user_id' => $t[0],
        'titre' => $t[1],
        'description' => $t[2],
        'statut' => $t[3],
        'priorite' => $t[4],
        'echeance' => $t[5],
        'updated_at' => $t[6],
        'termine_le' => $t[7],
        'deleted_at' => $t[8],
    ]);
}

$stmtLog = $pdo->prepare('
    INSERT INTO journal (user_id, tache_id, action, details)
    VALUES (:user_id, :tache_id, :action, :details)
');

$firstTacheId = (int) $pdo->query('SELECT id FROM taches ORDER BY id ASC LIMIT 1')->fetchColumn();
$stmtLog->execute([
    'user_id' => $aliceId,
    'tache_id' => $firstTacheId,
    'action' => 'creation',
    'details' => 'Initialisation via seed.php',
]);

echo "Base SQLite initialisee avec succes.\n";