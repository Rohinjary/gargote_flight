<section class="form-panel" aria-labelledby="login-title">
    <h1 id="login-title" class="mb-4"><?= e(t('Connexion')) ?></h1>

    <form method="post" action="<?= e(url('/connexion')) ?>">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label class="form-label" for="email"><?= e(t('Adresse e-mail')) ?></label>
            <input
                class="form-control"
                id="email"
                name="email"
                type="email"
                autocomplete="username"
                value="<?= e($email) ?>"
                required
            >
        </div>

        <div class="form-group">
            <label class="form-label" for="password"><?= e(t('Mot de passe')) ?></label>
            <input
                class="form-control"
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
            >
        </div>

        <button class="btn btn-primary" type="submit"><?= e(t('Se connecter')) ?></button>
        <a class="btn btn-link" href="<?= e(url('/inscription')) ?>"><?= e(t('Créer un compte')) ?></a>
    </form>
    <p>
        <a href="<?= e(url('/verification-email/renvoyer')) ?>"><?= e(t('Renvoyer le lien de vérification')) ?></a>
    </p>
    <p class="mt-4">
        <a href="<?= e(url('/mot-de-passe-oublie')) ?>"><?= e(t('Mot de passe oublié ?')) ?></a>
    </p>
</section>
