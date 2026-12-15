<section class="form-panel" aria-labelledby="verify-email-title">
    <h1 id="verify-email-title">Confirmer l’adresse e-mail</h1>

    <?php if ($hasToken): ?>
        <form method="post" action="<?= e(url('/verification-email')) ?>">
            <?= Csrf::field() ?>
            <button class="btn btn-primary" type="submit">Confirmer mon adresse</button>
        </form>
    <?php else: ?>
        <p>Ouvrez le lien reçu à votre adresse e-mail pour continuer.</p>
        <a href="<?= e(url('/verification-email/renvoyer')) ?>">Demander un lien de vérification</a>

        <?php if (Auth::id() !== null): ?>
            <p><a href="<?= e(url('/profil')) ?>">Retour au profil</a></p>
        <?php endif; ?>
    <?php endif; ?>
</section>