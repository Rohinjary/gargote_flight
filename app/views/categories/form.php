<form method="post" action="<?= e(url($formAction)) ?>">
    <?= Csrf::field() ?>
    <?php $error = $errors['name'] ?? ''; ?>
    <div class="form-group<?= $error !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="category-name">Nom de la catégorie</label>
        <input
            class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
            id="category-name"
            name="name"
            type="text"
            value="<?= e($values['name'] ?? '') ?>"
            required
            <?php if ($error !== ''): ?>
                aria-invalid="true"
                aria-describedby="category-name-error"
                autofocus
            <?php endif; ?>
        >
        <?php if ($error !== ''): ?>
            <div class="invalid-feedback" id="category-name-error"><?= e($error) ?></div>
        <?php endif; ?>
    </div>
    <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
</form>
