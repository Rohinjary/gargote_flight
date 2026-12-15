<!DOCTYPE html>
<html lang="<?= e(app_language() === 'mg' ? 'mg' : 'fr') ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(isset($titre) && $titre !== 'Gargote' ? $titre . ' | Gargote' : 'Gargote') ?></title>
    <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(url('/css/gargote.css')) ?>">
</head>
<body class="app-body" data-offline-form-message="<?= e(t('Connexion Internet indisponible. Vos données sont conservées ; rétablissez la connexion avant l’envoi.')) ?>" data-retry-label="<?= e(t('Réessayer')) ?>" data-sending-label="<?= e(t('Envoi en cours…')) ?>">
    <?php
    $currentUser = Auth::user();
    $currentPath = (string) parse_url(Flight::request()->url, PHP_URL_PATH);
    $sectionState = static function (string $path) use ($currentPath): string {
        if ($currentPath === $path) {
            return ' aria-current="page"';
        }

        return str_starts_with($currentPath, $path . '/') ? ' aria-current="location"' : '';
    };
    ?>
    <header class="navbar app-header mb-4">
        <div class="container">
            <a class="navbar-brand" href="<?= e(url($currentUser === null ? '/connexion' : '/accueil')) ?>">Gargote</a>

            <div class="app-account">
                <?php if ($currentUser !== null): ?>
                    <a class="navbar-text" href="<?= e(url('/profil')) ?>"<?= $currentPath === '/preferences' ? ' aria-current="location"' : $sectionState('/profil') ?>><?= e(t('Mon profil')) ?></a>
                    <form class="navbar-form navbar-right" method="post" action="<?= e(url('/deconnexion')) ?>">
                        <?= Csrf::field() ?>
                        <button class="btn btn-default" type="submit"><?= e(t('Se déconnecter')) ?></button>
                    </form>
                <?php else: ?>
                    <a class="navbar-text navbar-right" href="<?= e(url('/connexion')) ?>"<?= $currentPath === '/connexion' ? ' aria-current="page"' : '' ?>><?= e(t('Connexion')) ?></a>
                <?php endif; ?>
            </div>

            <?php if (in_array($currentUser['role'] ?? null, ['user', 'manager'], true)): ?>
                <nav class="app-navigation" aria-label="<?= e(t('Navigation principale')) ?>">
                    <a class="navbar-text" href="<?= e(url('/catalogue')) ?>"<?= $sectionState('/catalogue') ?>><?= e(t('Catalogue')) ?></a>
                    <a class="navbar-text" href="<?= e(url('/clients')) ?>"<?= $sectionState('/clients') ?>><?= e(t('Clients')) ?></a>
                    <a class="navbar-text" href="<?= e(url('/commandes')) ?>"<?= $sectionState('/commandes') ?>><?= e(t('Commandes')) ?></a>
                    <?php if (($currentUser['role'] ?? null) === 'manager'): ?>
                        <a class="navbar-text" href="<?= e(url('/dashboard')) ?>"<?= $currentPath === '/dashboard' ? ' aria-current="page"' : '' ?>><?= e(t('Tableau de bord')) ?></a>
                        <a class="navbar-text" href="<?= e(url('/categories')) ?>"<?= $sectionState('/categories') ?>><?= e(t('Catégories')) ?></a>
                        <a class="navbar-text" href="<?= e(url('/produits')) ?>"<?= $sectionState('/produits') ?>><?= e(t('Produits')) ?></a>
                        <a class="navbar-text" href="<?= e(url('/corbeille')) ?>"<?= $sectionState('/corbeille') ?>><?= e(t('Corbeille')) ?></a>
                    <?php endif; ?>
                </nav>
            <?php elseif (($currentUser['role'] ?? null) === 'admin'): ?>
                <nav class="app-navigation" aria-label="<?= e(t('Navigation principale')) ?>">
                    <a class="navbar-text" href="<?= e(url('/admin/utilisateurs')) ?>"<?= $sectionState('/admin/utilisateurs') ?>><?= e(t('Utilisateurs')) ?></a>
                    <a class="navbar-text" href="<?= e(url('/admin/journal')) ?>"<?= $currentPath === '/admin/journal' ? ' aria-current="page"' : '' ?>><?= e(t('Journal')) ?></a>
                    <a class="navbar-text" href="<?= e(url('/corbeille')) ?>"<?= $sectionState('/corbeille') ?>><?= e(t('Corbeille')) ?></a>
                </nav>
            <?php endif; ?>

        </div>
    </header>

    <main class="container mb-5">
        <?php if (!empty($ariane)): ?>
            <nav class="breadcrumb-nav" aria-label="<?= e(t('Fil d’Ariane')) ?>">
                <ol class="breadcrumb">
                    <?php foreach (array_values($ariane) as $index => $item): ?>
                        <li class="breadcrumb-item"<?= empty($item['url']) ? ' aria-current="page"' : '' ?>>
                            <?php if ($index > 0): ?>
                                <span class="breadcrumb-separator" aria-hidden="true">›</span>
                            <?php endif; ?>
                            <?php if (!empty($item['url'])): ?>
                                <a href="<?= e(url($item['url'])) ?>"><?= e(t($item['label'])) ?></a>
                            <?php else: ?>
                                <?= e(t($item['label'])) ?>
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
                'danger' => t('Erreur'),
                'warning' => t('Attention'),
                'success' => t('Succès'),
                default => t('Information'),
            }; ?>
            <div class="alert alert-<?= e($alert) ?>" role="<?= in_array($alert, ['danger', 'warning'], true) ? 'alert' : 'status' ?>">
                <strong><?= e($label) ?>.</strong> <?= e(t($flash['message'])) ?>
            </div>
        <?php endforeach; ?>

        <?= $content ?? '' ?>
    </main>
    <div class="network-status" data-network-status role="status" aria-live="polite" aria-atomic="true"
         data-online-label="<?= e(t('En ligne')) ?>"
         data-offline-label="<?= e(t('Hors ligne')) ?>"
         data-lost-label="<?= e(t('Connexion Internet perdue.')) ?>"
         data-restored-label="<?= e(t('Connexion Internet rétablie.')) ?>" hidden>
        <span class="network-status__dot" aria-hidden="true"></span>
        <span data-network-status-text></span>
    </div>
    <script src="<?= e(url('/js/form-feedback.js')) ?>" defer></script>
    <script src="<?= e(url('/js/network-status.js')) ?>" defer></script>
</body>
</html>
