<h1 class="mb-4">Clients</h1>

<div class="row">
    <section class="col-md-7 mb-4" aria-labelledby="customer-list-title">
        <h2 id="customer-list-title" class="h4">Liste des clients</h2>

        <form method="get" action="<?= e(url('/clients')) ?>" class="mb-4">
            <div class="form-group">
                <label for="customer-search">Rechercher par nom ou par téléphone</label>
                <input class="form-control" id="customer-search" name="q" type="search"
                    value="<?= e($filters['q']) ?>">
            </div>

            <div class="form-group">
                <label for="customer-archive">État</label>
                <select class="form-control" id="customer-archive" name="archive">
                    <option value="actifs" <?= $filters['archive'] === 'actifs' ? 'selected' : '' ?>>Actifs</option>
                    <option value="archives" <?= $filters['archive'] === 'archives' ? 'selected' : '' ?>>Archivés</option>
                    <option value="tous" <?= $filters['archive'] === 'tous' ? 'selected' : '' ?>>Tous</option>
                </select>
            </div>

            <div class="form-group">
                <label for="customer-sort">Trier par</label>
                <select class="form-control" id="customer-sort" name="tri">
                    <option value="nom" <?= $filters['tri'] === 'nom' ? 'selected' : '' ?>>Nom</option>
                    <option value="telephone" <?= $filters['tri'] === 'telephone' ? 'selected' : '' ?>>Téléphone</option>
                </select>
            </div>

            <div class="form-group">
                <label for="customer-direction">Ordre du tri</label>
                <select class="form-control" id="customer-direction" name="sens">
                    <option value="asc" <?= $filters['sens'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
                    <option value="desc" <?= $filters['sens'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
                </select>
            </div>

            <button class="btn btn-primary" type="submit">Filtrer</button>
            <a class="btn btn-link" href="<?= e(url('/clients')) ?>">Réinitialiser</a>
        </form>

        <?php if ($customers === []): ?>
            <p>Aucun client ne correspond à cette recherche.</p>
        <?php else: ?>
            <p><?= $total ?> résultat(s) · Page <?= $page ?> sur <?= $pages ?></p>

            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Téléphone</th>
                            <th scope="col">État</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customers as $customer): ?>
                            <tr>
                                <td>
                                    <a href="<?= e(url('/clients/' . (int) $customer['id'])) ?>">
                                        <?= e($customer['name']) ?>
                                    </a>
                                </td>
                                <td><?= e($customer['phone'] ?? 'Non renseigné') ?></td>
                                <td><?= $customer['deleted_at'] === null ? 'Actif' : 'Archivé' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($pages > 1): ?>
                <nav aria-label="Pagination des clients">
                    <?php if ($page > 1): ?>
                        <a class="btn btn-default" href="<?= e(url('/clients?' . http_build_query($filters + ['page' => $page - 1]))) ?>">
                            Précédente
                        </a>
                    <?php endif; ?>
                    <?php if ($page < $pages): ?>
                        <a class="btn btn-default" href="<?= e(url('/clients?' . http_build_query($filters + ['page' => $page + 1]))) ?>">
                            Suivante
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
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