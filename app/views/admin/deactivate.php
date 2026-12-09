<?php $userPath = '/admin/utilisateurs/' . (int) $user['id']; ?>

<section class="form-panel" aria-labelledby="deactivate-title">
    <h1 id="deactivate-title">Désactiver le compte</h1>

    <div class="alert alert-warning">
        <strong><?= e($user['email']) ?></strong> perdra l’accès à l’application.
    </div>

    <form method="post" action="<?= e(url($userPath . '/desactiver')) ?>">
        <?= Csrf::field() ?>
        <button class="btn btn-primary btn-destructive" type="submit">Confirmer la désactivation</button>
        <a class="btn btn-link" href="<?= e(url($userPath)) ?>">Annuler</a>
    </form>
</section>