<?php
$roles = [
    'user' => 'Employé',
    'manager' => 'Gestionnaire',
    'admin' => 'Administrateur',
];
?>

<h1 class="mb-4">Mon profil</h1>

<div class="row">
    <div class="col-md-6 mb-4">
        <section class="form-panel" aria-labelledby="profile-title">
            <h2 id="profile-title" class="h4">Informations personnelles</h2>

            <dl>
                <dt>E-mail</dt>
                <dd><?= e($user['email']) ?></dd>
                <dt>Rôle</dt>
                <dd><?= e($roles[$user['role']]) ?></dd>
            </dl>

            <form method="post" action="<?= e(url('/profil')) ?>">
                <?= Csrf::field() ?>

                <?php
                $fields = [
                    'nom' => ['Nom', 'text', 'family-name'],
                    'prenom' => ['Prénom', 'text', 'given-name'],
                    'telephone' => ['Téléphone (facultatif)', 'tel', 'tel'],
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
                                <?= e($error) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <?php $pageError = $errors['par_page'] ?? ''; ?>
                <div class="form-group<?= $pageError !== '' ? ' has-error' : '' ?>">
                    <label for="profil-par-page">Résultats par page</label>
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
                        <div class="invalid-feedback" id="profil-par-page-error"><?= e($pageError) ?></div>
                    <?php endif; ?>
                </div>

                <button class="btn btn-primary" type="submit">Enregistrer le profil</button>
            </form>
        </section>
    </div>

    <div class="col-md-6 mb-4">
        <section class="form-panel" aria-labelledby="password-title">
            <h2 id="password-title" class="h4">Changer le mot de passe</h2>

            <form method="post" action="<?= e(url('/profil/mot-de-passe')) ?>">
                <?= Csrf::field() ?>

                <?php
                $fields = [
                    'current_password' => ['Mot de passe actuel', 'current-password'],
                    'password' => ['Nouveau mot de passe', 'new-password'],
                    'confirm_password' => ['Confirmer le nouveau mot de passe', 'new-password'],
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
                                <?= e($error) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>

                <button class="btn btn-primary" type="submit">Changer le mot de passe</button>
            </form>
        </section>
    </div>
</div>