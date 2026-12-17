<section class="form-panel" aria-labelledby="register-title">
    <h1 id="register-title">Créer un compte</h1>
    <p class="text-muted mb-4">Un administrateur doit activer votre compte avant votre première connexion.</p>


    <form method="post" action="<?= e(url('/inscription')) ?>">
        <?= Csrf::field() ?>

        <?php
        $fields = [
            'nom' => ['Nom', 'text', 'family-name'],
            'prenom' => ['Prénom', 'text', 'given-name'],
            'email' => ['Adresse e-mail', 'email', 'email'],
            'telephone' => ['Téléphone', 'tel', 'tel'],
            'password' => ['Mot de passe', 'password', 'new-password'],
            'confirm_password' => ['Confirmer le mot de passe', 'password', 'new-password'],
        ];
        $hints = [
            'telephone' => '8 à 15 chiffres. Les espaces sont acceptés.',
            'password' => 'Au moins 8 caractères.',
        ];
        $firstError = array_key_first(array_intersect_key($fields, $errors));
        ?>

        <div class="row g-3">

            <?php foreach ($fields as $name => [$label, $type, $autocomplete]): ?>
                <?php
                $error = $errors[$name] ?? '';
                $hint = $hints[$name] ?? '';
                $description = trim(($error !== '' ? $name . '-error ' : '') . ($hint !== '' ? $name . '-hint' : ''));
                ?>

                <div class="col-12<?= in_array($name, ['nom', 'prenom'], true) ? ' col-sm-6' : '' ?>">
                    <label class="form-label" for="<?= e($name) ?>">
                        <?= e($label) ?>
                    </label>
                    <input
                        class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
                        id="<?= e($name) ?>"
                        name="<?= e($name) ?>"
                        type="<?= e($type) ?>"
                        autocomplete="<?= e($autocomplete) ?>"
                        <?php if ($type !== 'password'): ?>
                            value="<?= e($values[$name] ?? '') ?>"
                        <?php endif; ?>
                        <?php if ($error !== ''): ?>
                            aria-invalid="true"
                        <?php endif; ?>
                        <?php if ($description !== ''): ?>
                            aria-describedby="<?= e($description) ?>"
                        <?php endif; ?>
                        <?php if ($name === $firstError): ?>
                            autofocus
                        <?php endif; ?>
                        required
                    >
                    <?php if ($hint !== ''): ?>
                        <div class="form-text" id="<?= e($name . '-hint') ?>"><?= e($hint) ?></div>
                    <?php endif; ?>
                    <?php if ($error !== ''): ?>
                        <div class="invalid-feedback" id="<?= e($name . '-error') ?>">
                            <?= e($error) ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>

        </div>

        <button class="btn btn-primary mt-4" type="submit">Créer mon compte</button>
    </form>
</section>
