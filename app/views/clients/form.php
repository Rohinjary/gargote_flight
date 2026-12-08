<form method="post" action="<?= e(url($formAction)) ?>">
    <?= Csrf::field() ?>

    <?php
    $fields = [
        'name' => ['Nom du client', 'text'],
        'phone' => ['Téléphone (facultatif)', 'tel'],
    ];
    $firstError = array_key_first($errors);
    ?>

    <?php foreach ($fields as $field => [$label, $type]): ?>
        <?php $error = $errors[$field] ?? ''; ?>
        <div class="form-group<?= $error !== '' ? ' has-error' : '' ?>">
            <label class="form-label" for="<?= e($field) ?>"><?= e($label) ?></label>
            <input
                class="form-control<?= $error !== '' ? ' is-invalid' : '' ?>"
                id="<?= e($field) ?>"
                name="<?= e($field) ?>"
                type="<?= e($type) ?>"
                value="<?= e($values[$field] ?? '') ?>"
                <?php if ($field === 'name'): ?>required<?php endif; ?>
                <?php if ($error !== ''): ?>
                    aria-invalid="true"
                    aria-describedby="<?= e($field . '-error') ?>"
                <?php endif; ?>
                <?php if ($field === $firstError): ?>autofocus<?php endif; ?>
            >
            <?php if ($error !== ''): ?>
                <div class="invalid-feedback" id="<?= e($field . '-error') ?>">
                    <?= e($error) ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
</form>
