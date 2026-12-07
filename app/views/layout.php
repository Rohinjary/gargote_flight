<?php
$currentUser = Auth::user();
$flashes = Flash::all();
$arianeItems = $ariane ?? [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titre ?? 'Mes Taches') ?></title>
    <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="<?= e(url('/')) ?>">Mes Taches</a>
        <div class="navbar-nav me-auto">
            <a class="nav-link" href="<?= e(url('/')) ?>">Tableau de bord</a>
            <a class="nav-link" href="<?= e(url('/taches')) ?>">Taches</a>
            <a class="nav-link" href="<?= e(url('/taches/nouvelle')) ?>">Nouvelle tache</a>
            <a class="nav-link" href="<?= e(url('/corbeille')) ?>">Corbeille</a>
            <?php if ($currentUser !== null): ?>
                <a class="nav-link" href="<?= e(url('/profil')) ?>">Profil</a>
                <?php if (Auth::isAdmin()): ?>
                    <a class="nav-link" href="<?= e(url('/admin/utilisateurs')) ?>">Utilisateurs</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
        <div class="d-flex align-items-center gap-2">
            <?php if ($currentUser !== null): ?>
                <span class="navbar-text text-light small"><?= e(($currentUser['prenom'] ?? '') . ' ' . ($currentUser['nom'] ?? '')) ?></span>
                <form method="post" action="<?= e(url('/deconnexion')) ?>" class="d-inline">
                    <?= Csrf::field() ?>
                    <button type="submit" class="btn btn-outline-light btn-sm">Deconnexion</button>
                </form>
            <?php else: ?>
                <a class="btn btn-outline-light btn-sm" href="<?= e(url('/connexion')) ?>">Connexion</a>
                <a class="btn btn-primary btn-sm" href="<?= e(url('/inscription')) ?>">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<main class="container mb-5">
    <?php if (!empty($arianeItems)): ?>
        <nav aria-label="fil d'Ariane">
            <ol class="breadcrumb">
                <?php foreach ($arianeItems as $item): ?>
                    <?php if (!empty($item['url'])): ?>
                        <li class="breadcrumb-item"><a href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a></li>
                    <?php else: ?>
                        <li class="breadcrumb-item active" aria-current="page"><?= e($item['label']) ?></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ol>
        </nav>
    <?php endif; ?>

    <?php foreach ($flashes as $flash): ?>
        <?php $bsType = match ($flash['type'] ?? 'info') {
            'error', 'danger' => 'danger',
            'success' => 'success',
            'warning' => 'warning',
            default => 'info',
        }; ?>
        <div class="alert alert-<?= e($bsType) ?> alert-dismissible fade show" role="alert">
            <?= e($flash['message'] ?? '') ?>
        </div>
    <?php endforeach; ?>

    <?php if (isset($contentView) && is_file($contentView)): ?>
        <?php require $contentView; ?>
    <?php endif; ?>
</main>
</body>
</html>