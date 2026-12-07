<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($titre ?? 'Gargote') ?> | Gargote</title>
    <link rel="stylesheet" href="<?= e(url('/css/bootstrap.min.css')) ?>">
</head>
<body class="bg-light">
    <header class="navbar navbar-dark bg-dark mb-4">
        <div class="container">
            <a class="navbar-brand" href="<?= e(url('/')) ?>">Gargote</a>
        </div>
    </header>

    <main class="container mb-5">
        <?php if (!empty($ariane)): ?>
            <nav aria-label="Fil d’Ariane">
                <ol class="breadcrumb">
                    <?php foreach ($ariane as $item): ?>
                        <li class="breadcrumb-item">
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
            <div class="alert alert-<?= e($alert) ?>" role="alert"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>

        <?= $content ?? '' ?>
    </main>
</body>
</html>
