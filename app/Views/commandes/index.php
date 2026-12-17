<div class="page-heading mb-4">
    <h1>Commandes</h1>
    <a class="btn btn-primary" href="<?= e(url('/commandes/nouvelle')) ?>">Créer une commande</a>
</div>

<form method="get" action="<?= e(url('/commandes')) ?>" class="customer-filters mb-4" aria-label="Filtrer les commandes">
    <div class="form-group">
        <label for="order-search">Client ou numéro de commande</label>
        <input
            class="form-control"
            id="order-search"
            name="q"
            type="search"
            value="<?= e($filters['q']) ?>"
        >
    </div>

    <div class="form-group">
        <label for="order-status">État</label>
        <select class="form-control" id="order-status" name="etat">
            <option value="tous" <?= $filters['etat'] === 'tous' ? 'selected' : '' ?>>Tous</option>
            <option value="en_cours" <?= $filters['etat'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
            <option value="servie" <?= $filters['etat'] === 'servie' ? 'selected' : '' ?>>Servie</option>
            <option value="annulee" <?= $filters['etat'] === 'annulee' ? 'selected' : '' ?>>Annulée</option>
        </select>
    </div>

    <div class="form-group">
        <label for="order-date-from">Du</label>
        <input class="form-control" id="order-date-from" name="du" type="date" value="<?= e($filters['du']) ?>">
    </div>

    <div class="form-group">
        <label for="order-date-to">Au</label>
        <input class="form-control" id="order-date-to" name="au" type="date" value="<?= e($filters['au']) ?>">
    </div>

    <div class="form-group">
        <label>
            <input type="checkbox" name="retard" value="1" <?= $filters['retard'] === '1' ? 'checked' : '' ?>>
            En retard seulement
        </label>
    </div>

    <div class="customer-filter-actions">
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-link" href="<?= e(url('/commandes')) ?>">Réinitialiser</a>
    </div>
</form>
<p class="text-muted">
    La période utilise la date de service pour les commandes servies et la date
    de création pour les autres commandes, en heure de Madagascar.
</p>

<?php if ($orders === []): ?>
    <p>Aucune commande ne correspond à ces critères. Modifiez la période ou réinitialisez les filtres.</p>
<?php else: ?>
    <p><?= (int) $total ?> commande(s) · Page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">Commande</th>
                    <th scope="col">Client</th>
                    <th scope="col">Jour retenu</th>
                    <th scope="col">État</th>
                    <th scope="col">Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $order): ?>
                    <?php
                    $returnQuery = http_build_query($filters + ['page' => $page]);
                    $detailQuery = http_build_query(['retour' => $returnQuery]);
                    ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/commandes/' . (int) $order['id'] . '?' . $detailQuery)) ?>">
                                #<?= (int) $order['id'] ?>
                            </a>
                        </td>
                        <td><?= e($order['customer_name']) ?></td>
                        <td><?= e($order['report_day']) ?></td>
                        <?php [$statusLabel, $statusStyle] = match ($order['status']) {
                            'en_cours' => ['En cours', 'pending'],
                            'servie' => ['Servie', 'served'],
                            'annulee' => ['Annulée', 'cancelled'],
                            default => [$order['status'], ''],
                        }; ?>
                        <td><span class="order-status <?= e($statusStyle) ?>"><?= e($statusLabel) ?></span></td>
                        <td><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav aria-label="Pagination des commandes">
            <?php if ($page > 1): ?>
                <a class="btn btn-default" href="<?= e(url('/commandes?' . http_build_query($filters + ['page' => $page - 1]))) ?>">
                    Précédente
                </a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-default" href="<?= e(url('/commandes?' . http_build_query($filters + ['page' => $page + 1]))) ?>">
                    Suivante
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
