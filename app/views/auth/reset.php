<section class="form-panel" aria-labelledby="reset-title">
    <h1 id="reset-title">Réinitialiser le mot de passe</h1>

    <?php if (!$valid): ?>
        <div class="alert alert-warning" role="alert">
            Ce lien est invalide, expiré ou déjà utilisé.
        </div>
        <a class="btn btn-primary" href="<?= e(url('/mot-de-passe-oublie')) ?>">
            Demander un nouveau lien
        </a>
    <?php else: ?>
        <form method="post" action="<?= e(url('/reinitialisation')) ?>">
            <?= Csrf::field() ?>

            <div class="form-group">
                <label class="form-label" for="reset-password">Nouveau mot de passe</label>
                <input class="form-control" id="reset-password" name="password" type="password"
                       autocomplete="new-password" aria-describedby="reset-password-hint" required>
                <p class="form-text" id="reset-password-hint">Au moins 8 caractères.</p>
            </div>

            <div class="form-group">
                <label class="form-label" for="reset-confirm">Confirmer le mot de passe</label>
                <input class="form-control" id="reset-confirm" name="confirm_password" type="password"
                       autocomplete="new-password" required>
            </div>

            <button class="btn btn-primary" type="submit">Enregistrer le mot de passe</button>
        </form>
    <?php endif; ?>
</section>