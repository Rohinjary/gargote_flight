<section class="form-panel" aria-labelledby="resend-title">
    <h1 id="resend-title">Renvoyer le lien de vérification</h1>

    <form method="post" action="<?= e(url('/verification-email/renvoyer')) ?>">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="resend-email">Adresse e-mail</label>
            <input class="form-control" id="resend-email" name="email" type="email"
                   autocomplete="email" required>
        </div>

        <button class="btn btn-primary" type="submit">Demander un lien</button>
        <a class="btn btn-link" href="<?= e(url('/connexion')) ?>">Retour à la connexion</a>
    </form>
</section>