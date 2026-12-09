<h1 class="mb-4"><?= e($customer['name']) ?></h1>

<dl>
    <dt>Téléphone</dt>
    <dd><?= e($customer['phone'] ?? 'Non renseigné') ?></dd>

    <dt>État du client</dt>
    <dd><?= $customer['deleted_at'] === null ? 'Actif' : 'Archivé' ?></dd>
</dl>

<?php if ($customer['deleted_at'] === null): ?>
    <?php $customerPath = '/clients/' . (int) $customer['id']; ?>

    <div class="mb-4">
        <a class="btn btn-default" href="<?= e(url($customerPath . '/modifier' . $returnSuffix)) ?>">Modifier</a>

        <?php if ((Auth::user()['role'] ?? null) === 'manager'): ?>
            <a class="btn btn-link" href="<?= e(url($customerPath . '/supprimer' . $returnSuffix)) ?>">Archiver</a>
        <?php endif; ?>
    </div>
<?php endif; ?>

<section aria-labelledby="customer-orders-title">
    <h2 id="customer-orders-title" class="h4">Commandes du client</h2>

    <?php if ($orders === []): ?>
        <p>Aucune commande pour ce client.</p>
    <?php else: ?>
        <?php
        $statuses = [
            'en_cours' => 'En cours',
            'servie' => 'Servie',
            'annulee' => 'Annulée',
        ];
        ?>

        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th scope="col">Commande</th>
                        <th scope="col">Date</th>
                        <th scope="col">État</th>
                        <th scope="col">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>#<?= (int) $order['id'] ?></td>
                            <td><?= e((new DateTimeImmutable($order['created_at'], new DateTimeZone('UTC')))
                                ->setTimezone(new DateTimeZone('Indian/Antananarivo'))
                                ->format('d/m/Y à H:i')) ?></td>
                            <td><?= e($statuses[$order['status']] ?? $order['status']) ?></td>
                            <td><?= number_format($order['total'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<a href="<?= e(url($listUrl)) ?>">Retour à la liste des clients</a>