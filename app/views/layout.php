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
        <?= $content ?? '' ?>
    </main>
</body>
</html>
