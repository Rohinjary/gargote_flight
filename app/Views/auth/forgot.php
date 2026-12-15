<section class="form-panel" aria-labelledby="forgot-title">
    <h1 id="forgot-title">Mot de passe oublié</h1>
    <p>Saisissez l’adresse e-mail de votre compte.</p>

    <form method="post" action="<?= e(url('/mot-de-passe-oublie')) ?>">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label class="form-label" for="forgot-email">Adresse e-mail</label>
            <input class="form-control" id="forgot-email" name="email" type="email"
                   autocomplete="email" required>
        </div>

        <button class="btn btn-primary" type="submit">Demander un lien</button>
        <a class="btn btn-link" href="<?= e(url('/connexion')) ?>">Retour à la connexion</a>
    </form>
</section>