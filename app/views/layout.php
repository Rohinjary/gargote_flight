<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(isset($titre) && $titre !== 'Gargote' ? $titre . ' | Gargote' : 'Gargote') ?></title>
    <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/css/gargote.css')) ?>">
</head>
<body class="app-body">
    <?php
    $currentUser = Auth::user();
    $currentPath = parse_url(Flight::request()->url, PHP_URL_PATH);
    ?>
    <header class="navbar app-header mb-4">
        <div class="container">
            <a class="navbar-brand" href="<?= e(url($currentUser === null ? '/connexion' : '/accueil')) ?>">Gargote</a>

            <?php if (in_array($currentUser['role'] ?? null, ['user', 'manager'], true)): ?>
                <nav aria-label="Navigation principale">
                    <a class="navbar-text" href="<?= e(url('/catalogue')) ?>"<?= $currentPath === '/catalogue' ? ' aria-current="page"' : '' ?>>Catalogue</a>
                    <a class="navbar-text" href="<?= e(url('/clients')) ?>"<?= $currentPath === '/clients' ? ' aria-current="page"' : '' ?>>Clients</a>
                    <a class="navbar-text" href="<?= e(url('/commandes')) ?>"<?= $currentPath === '/commandes' ? ' aria-current="page"' : '' ?>>Commandes</a>
                    <a class="navbar-text" href="<?= e(url('/commandes/nouvelle')) ?>"<?= $currentPath === '/commandes/nouvelle' ? ' aria-current="page"' : '' ?>>Nouvelle commande</a>
                    <?php if (($currentUser['role'] ?? null) === 'manager'): ?>
                        <a class="navbar-text" href="<?= e(url('/dashboard')) ?>"<?= $currentPath === '/dashboard' ? ' aria-current="page"' : '' ?>>Tableau de bord</a>
                        <a class="navbar-text" href="<?= e(url('/categories')) ?>"<?= $currentPath === '/categories' ? ' aria-current="page"' : '' ?>>Catégories</a>
                        <a class="navbar-text" href="<?= e(url('/produits')) ?>"<?= $currentPath === '/produits' ? ' aria-current="page"' : '' ?>>Produits</a>
                        <a class="navbar-text" href="<?= e(url('/corbeille')) ?>"<?= str_starts_with($currentPath ?? '', '/corbeille') ? ' aria-current="page"' : '' ?>>Corbeille</a>
                    <?php endif; ?>
                </nav>
            <?php elseif (($currentUser['role'] ?? null) === 'admin'): ?>
                <nav aria-label="Navigation principale">
                    <a class="navbar-text" href="<?= e(url('/admin/utilisateurs')) ?>"<?= $currentPath === '/admin/utilisateurs' ? ' aria-current="page"' : '' ?>>Utilisateurs</a>
                    <a class="navbar-text" href="<?= e(url('/admin/journal')) ?>"<?= $currentPath === '/admin/journal' ? ' aria-current="page"' : '' ?>>Journal</a>
                    <a class="navbar-text" href="<?= e(url('/corbeille')) ?>"<?= str_starts_with($currentPath ?? '', '/corbeille') ? ' aria-current="page"' : '' ?>>Corbeille</a>
                </nav>
            <?php endif; ?>

            <?php if ($currentUser !== null): ?>
                <a class="navbar-text" href="<?= e(url('/profil')) ?>"<?= $currentPath === '/profil' ? ' aria-current="page"' : '' ?>>Mon profil</a>
                <a class="navbar-text" href="<?= e(url('/preferences')) ?>"<?= $currentPath === '/preferences' ? ' aria-current="page"' : '' ?>>Préférences</a>
                <form class="navbar-form navbar-right" method="post" action="<?= e(url('/deconnexion')) ?>">
                    <?= Csrf::field() ?>
                    <button class="btn btn-default" type="submit">Se déconnecter</button>
                </form>
            <?php else: ?>
                <a class="navbar-text navbar-right" href="<?= e(url('/connexion')) ?>"<?= $currentPath === '/connexion' ? ' aria-current="page"' : '' ?>>Connexion</a>
            <?php endif; ?>
        </div>
    </header>

    <main class="container mb-5">
        <?php if (!empty($ariane)): ?>
            <nav aria-label="Fil d’Ariane">
                <ol class="breadcrumb">
                    <?php foreach ($ariane as $item): ?>
                        <li class="breadcrumb-item"<?= empty($item['url']) ? ' aria-current="page"' : '' ?>>
                            <?php if (!empty($item['url'])): ?>
                                <a href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a>
                            <?php else: ?>
                                <?= e($item['label']) ?>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </nav>
        <?php endif; ?>

        <?php foreach (Flash::all() as $flash): ?>
            <?php $alert = match ($flash['type']) {
                'error', 'danger' => 'danger',
                'success' => 'success',
                'warning' => 'warning',
                default => 'info',
            }; ?>
            <?php $label = match ($alert) {
                'danger' => 'Erreur',
                'warning' => 'Attention',
                'success' => 'Succès',
                default => 'Information',
            }; ?>
            <div class="alert alert-<?= e($alert) ?>" role="<?= in_array($alert, ['danger', 'warning'], true) ? 'alert' : 'status' ?>">
                <strong><?= e($label) ?>.</strong> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <?= $content ?? '' ?>
    </main>
    <script src="<?= e(url('/js/form-feedback.js')) ?>" defer></script>
</body>
</html>
