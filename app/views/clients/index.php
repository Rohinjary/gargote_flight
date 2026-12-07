<h1 class="mb-4">Clients</h1>

<div class="row">
    <section class="col-md-7 mb-4" aria-labelledby="customer-list-title">
        <h2 id="customer-list-title" class="h4">Clients actifs</h2>

        <?php if ($customers === []): ?>
            <p>Aucun client enregistré.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Téléphone</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td><?= e($customer['name']) ?></td>
                                <td><?= e($customer['phone'] ?? 'Non renseigné') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <div class="col-md-5">
        <section class="form-panel" aria-labelledby="customer-form-title">
            <h2 id="customer-form-title" class="h4 mb-4">Ajouter un client</h2>

            <form method="post" action="<?= e(url('/clients')) ?>">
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

                <button class="btn btn-primary" type="submit">Ajouter le client</button>
            </form>
        </section>
    </div>
</div>