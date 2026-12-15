<h1 class="mb-4"><?= e(t('Tableau de bord')) ?></h1>

<section class="mb-4" aria-labelledby="dashboard-alerts-title">
    <h2 id="dashboard-alerts-title" class="h4">Alertes en cours</h2>
    <p class="text-muted">Ces alertes reflètent la situation actuelle, quelle que soit la période sélectionnée.</p>

    <?php if ($lowStockCount === 0 && $overdueCount === 0): ?>
        <p>Aucune alerte de stock bas ou de commande en retard.</p>
    <?php endif; ?>

    <?php if ($lowStockCount > 0): ?>
        <p class="alert alert-warning">
            <span aria-hidden="true">⚠</span>
            <strong>Stock bas.</strong>
            <a class="alert-link" href="<?= e(url('/produits?stock=bas')) ?>"><?= $lowStockCount ?> produit(s)</a>
            avec <?= ProductRepository::LOW_STOCK_THRESHOLD ?> unités ou moins.
        </p>
    <?php endif; ?>

    <?php if ($overdueCount > 0): ?>
        <p class="alert alert-warning">
            <span aria-hidden="true">⏱</span>
            <strong>Commandes en retard.</strong>
            <a class="alert-link" href="<?= e(url('/commandes?etat=en_cours&retard=1')) ?>"><?= $overdueCount ?> commande(s)</a>
            en cours depuis au moins <?= OrderRepository::OVERDUE_MINUTES ?> minutes.
        </p>
    <?php endif; ?>
</section>

<dl class="dashboard-indicators mb-4">
    <div>
        <dt><?= e(t('Commandes créées aujourd’hui')) ?></dt>
        <dd><?= $createdToday ?></dd>
    </div>
</dl>

<form method="get" action="<?= e(url('/dashboard')) ?>" class="customer-filters mb-4"
      aria-label="<?= e(t('Période du tableau de bord')) ?>">
    <div class="form-group">
        <label for="dashboard-from"><?= e(t('Du')) ?></label>
        <input class="form-control" id="dashboard-from" name="du" type="date"
               value="<?= e($from) ?>" required>
    </div>
    <div class="form-group">
        <label for="dashboard-to"><?= e(t('Au')) ?></label>
        <input class="form-control" id="dashboard-to" name="au" type="date"
               value="<?= e($to) ?>" required>
    </div>
    <div class="customer-filter-actions">
        <button class="btn btn-primary" type="submit"><?= e(t('Appliquer')) ?></button>
        <a class="btn btn-link"
           href="<?= e(url('/dashboard?' . http_build_query(['du' => $today, 'au' => $today]))) ?>">
            <?= e(t('Aujourd’hui')) ?>
        </a>
    </div>
</form>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
<?php else: ?>
    <h2 class="h4"><?= e(t('Indicateurs de la période')) ?></h2>
    <dl class="dashboard-indicators mb-4">
        <div>
            <dt><?= e(t('Chiffre d’affaires des commandes servies')) ?></dt>
            <dd><?= number_format($sales, 0, ',', ' ') ?> Ar</dd>
        </div>
        <div>
            <dt><?= e(t('Panier moyen des commandes servies')) ?></dt>
            <dd><?= number_format($average, 0, ',', ' ') ?> Ar</dd>
        </div>
    </dl>

    <section class="mb-4" aria-labelledby="dashboard-status-title">
        <h2 id="dashboard-status-title" class="h4"><?= e(t('Commandes par état')) ?></h2>
        <?php $labels = ['en_cours' => t('En attente (en cours)'), 'servie' => t('Servies'), 'annulee' => t('Annulées')]; ?>

        <ul class="list-group">
            <?php foreach ($labels as $status => $label): ?>
                <?php $filters = ['etat' => $status, 'du' => $from, 'au' => $to]; ?>
                <li class="list-group-item">
                    <a href="<?= e(url('/commandes?' . http_build_query($filters))) ?>"><?= e($label) ?></a>
                    <strong class="pull-right"><?= $counts[$status] ?></strong>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section aria-labelledby="dashboard-chart-title">
        <h2 id="dashboard-chart-title" class="h4"><?= e(t('Ventes par jour')) ?></h2>

        <?php if ($counts['servie'] === 0): ?>
            <p><?= e(t('Aucune commande servie pour cette période. Choisissez d’autres dates pour consulter les ventes.')) ?></p>
        <?php else: ?>
            <?php $scale = max(1, max($dailySales)); ?>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th scope="col"><?= e(t('Jour')) ?></th>
                            <th scope="col"><?= e(t('Ventes')) ?></th>
                            <th scope="col"><?= e(t('Montant')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dailySales as $date => $amount): ?>
                            <tr>
                                <th scope="row"><?= e((new DateTimeImmutable($date))->format('d/m/Y')) ?></th>
                                <td class="dashboard-chart-bar">
                                    <meter min="0" max="<?= $scale ?>" value="<?= $amount ?>"
                                           aria-hidden="true"></meter>
                                </td>
                                <td><?= number_format($amount, 0, ',', ' ') ?> Ar</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
