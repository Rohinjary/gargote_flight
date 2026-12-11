<section class="form-panel" aria-labelledby="login-title">
    <h1 id="login-title" class="mb-4">Connexion</h1>

    <form method="post" action="<?= e(url('/connexion')) ?>">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label class="form-label" for="email">Adresse e-mail</label>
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
            <label class="form-label" for="password">Mot de passe</label>
            <input
                class="form-control"
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                required
            >
        </div>

        <button class="btn btn-primary" type="submit">Se connecter</button>
        <a class="btn btn-link" href="<?= e(url('/inscription')) ?>">Créer un compte</a>
    </form>
    <p>
        <a href="<?= e(url('/verification-email/renvoyer')) ?>">Renvoyer le lien de vérification</a>
    </p>
    <p class="mt-4">
        <a href="<?= e(url('/mot-de-passe-oublie')) ?>">Mot de passe oublié ?</a>
    </p>
</section>