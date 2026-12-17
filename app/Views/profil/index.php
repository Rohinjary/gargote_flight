<?php
$roles = [
    'user' => t('Employé'),
    'manager' => t('Gestionnaire'),
    'admin' => t('Administrateur'),
];
?>

<div class="page-heading mb-4">
    <h1><?= e(t('Mon profil')) ?></h1>
    <a class="btn btn-default" href="<?= e(url('/preferences')) ?>"><?= e(t('Mes préférences')) ?></a>
</div>

<div class="row">
    <div class="col-md-6 mb-4">
        <section class="form-panel" aria-labelledby="profile-title">
            <h2 id="profile-title" class="h4"><?= e(t('Informations personnelles')) ?></h2>

            <dl>
                <dt><?= e(t('E-mail')) ?></dt>
                <dd><?= e($user['email']) ?></dd>
                <dt><?= e(t('Rôle')) ?></dt>
                <dd><?= e($roles[$user['role']]) ?></dd>
            </dl>

            <form method="post" action="<?= e(url('/profil')) ?>">
                <?= Csrf::field() ?>

                <?php
                $fields = [
                    'nom' => [t('Nom'), 'text', 'family-name'],
                    'prenom' => [t('Prénom'), 'text', 'given-name'],
                    'telephone' => [t('Téléphone (facultatif)'), 'tel', 'tel'],
                ];
                ?>

                <?php foreach ($fields as $field => [$label, $type, $autocomplete]): ?>
                    <?php $error = $errors[$field] ?? ''; ?>
                    <div class="form-group<?= $error !== '' ? ' has-error' : '' ?>">
                    <label for="profil-<?= e($field) ?>"><?= e($label) ?></label>
                        <input class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
                               id="profil-<?= e($field) ?>"
                               name="<?= e($field) ?>" type="<?= e($type) ?>"
                               autocomplete="<?= e($autocomplete) ?>"
                               value="<?= e($values[$field] ?? '') ?>"
                               <?= $field !== 'telephone' ? 'required' : '' ?>
                               <?php if ($error !== ''): ?>
                                   aria-invalid="true"
                                   aria-describedby="profil-<?= e($field) ?>-error"
                               <?php endif; ?>>
                        <?php if ($error !== ''): ?>
                            <div class="invalid-feedback" id="profil-<?= e($field) ?>-error">
                                <?= e(t($error)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php $pageError = $errors['par_page'] ?? ''; ?>
                <div class="form-group<?= $pageError !== '' ? ' has-error' : '' ?>">
                    <label for="profil-par-page"><?= e(t('Résultats par page')) ?></label>
                    <select class="form-control" id="profil-par-page" name="par_page"
                            <?php if ($pageError !== ''): ?>
                                aria-invalid="true" aria-describedby="profil-par-page-error"
                            <?php endif; ?>
                            required>
                        <?php foreach ($pageSizes as $size): ?>
                            <option value="<?= $size ?>" <?= (int) $values['par_page'] === $size ? 'selected' : '' ?>>
                                <?= $size ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if ($pageError !== ''): ?>
                        <div class="invalid-feedback" id="profil-par-page-error"><?= e(t($pageError)) ?></div>
                    <?php endif; ?>
                </div>

                <button class="btn btn-primary" type="submit"><?= e(t('Enregistrer le profil')) ?></button>
            </form>
        </section>
    </div>

    <div class="col-md-6 mb-4">
        <section class="form-panel" aria-labelledby="password-title">
            <h2 id="password-title" class="h4"><?= e(t('Changer le mot de passe')) ?></h2>

            <form method="post" action="<?= e(url('/profil/mot-de-passe')) ?>">
                <?= Csrf::field() ?>

                <?php
                $fields = [
                    'current_password' => [t('Mot de passe actuel'), 'current-password'],
                    'password' => [t('Nouveau mot de passe'), 'new-password'],
                    'confirm_password' => [t('Confirmer le nouveau mot de passe'), 'new-password'],
                ];
                ?>

                <?php foreach ($fields as $field => [$label, $autocomplete]): ?>
                    <?php $error = $passwordErrors[$field] ?? ''; ?>
                    <div class="form-group<?= $error !== '' ? ' has-error' : '' ?>">
                        <label for="profil-<?= e($field) ?>"><?= e($label) ?></label>
                        <input class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
                               id="profil-<?= e($field) ?>"
                               name="<?= e($field) ?>" type="password"
                               autocomplete="<?= e($autocomplete) ?>"
                               <?php if ($error !== ''): ?>
                                   aria-invalid="true"
                                   aria-describedby="profil-<?= e($field) ?>-error"
                               <?php endif; ?>
                               required>
                        <?php if ($error !== ''): ?>
                            <div class="invalid-feedback" id="profil-<?= e($field) ?>-error">
                                <?= e(t($error)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <button class="btn btn-primary" type="submit"><?= e(t('Changer le mot de passe')) ?></button>
            </form>
        </section>
    </div>
</div>

<section class="form-panel mt-4" aria-labelledby="change-email-title">
    <h2 id="change-email-title" class="h4"><?= e(t('Changer mon adresse e-mail')) ?></h2>
    <p><?= e(t('Votre adresse actuelle reste utilisable jusqu’à la confirmation de la nouvelle.')) ?></p>

    <form method="post" action="<?= e(url('/profil/email')) ?>">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="new-email"><?= e(t('Nouvelle adresse e-mail')) ?></label>
            <input class="form-control" id="new-email" name="email" type="email"
                   autocomplete="email" required>
        </div>

        <div class="form-group">
            <label for="email-current-password"><?= e(t('Mot de passe actuel')) ?></label>
            <input class="form-control" id="email-current-password" name="current_password"
                   type="password" autocomplete="current-password" required>
        </div>

        <button class="btn btn-primary" type="submit"><?= e(t('Envoyer le lien de confirmation')) ?></button>
    </form>
</section>
