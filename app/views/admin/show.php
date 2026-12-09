<?php $userPath = '/admin/utilisateurs/' . (int) $user['id']; ?>

<section class="form-panel" aria-labelledby="user-title">
    <h1 id="user-title"><?= e($user['prenom'] . ' ' . $user['nom']) ?></h1>

    <dl class="mb-4">
        <dt>E-mail</dt>
        <dd><?= e($user['email']) ?></dd>
        <dt>État du compte</dt>
        <dd><?= (int) $user['actif'] === 1 ? 'Actif' : 'Inactif' ?></dd>
    </dl>

    <form method="post" action="<?= e(url($userPath . '/role')) ?>" class="mb-4">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="account-role">Rôle</label>
            <select class="form-control" id="account-role" name="role">
                <?php foreach ($roles as $value => $label): ?>
                    <option value="<?= e($value) ?>" <?= $user['role'] === $value ? 'selected' : '' ?>>
                        <?= e($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button class="btn btn-primary" type="submit">Enregistrer le rôle</button>
    </form>

    <?php if ((int) $user['actif'] === 0): ?>
        <form method="post" action="<?= e(url($userPath . '/activer')) ?>">
            <?= Csrf::field() ?>
            <button class="btn btn-default" type="submit">Activer le compte</button>
        </form>
    <?php elseif (!$isOwnAccount): ?>
        <a class="btn btn-primary btn-destructive" href="<?= e(url($userPath . '/desactiver')) ?>">Désactiver le compte</a>
    <?php endif; ?>

    <p class="mt-4"><a href="<?= e(url('/admin/utilisateurs')) ?>">Retour aux utilisateurs</a></p>
</section>