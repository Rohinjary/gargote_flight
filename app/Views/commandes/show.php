<section aria-labelledby="order-title">
    <h1 id="order-title">Commande #<?= (int) $order['id'] ?></h1>
    <p>
        Client :
        <a href="<?= e(url('/clients/' . (int) $order['customer_id'])) ?>">
            <?= e($order['customer_name']) ?>
        </a>
    </p>
    <p>
        Créée le <?= e($order['created_at']) ?> · État :
        <?= e(match ($order['status']) {
            'en_cours' => 'En cours',
            'servie' => 'Servie',
            'annulee' => 'Annulée',
            default => $order['status'],
        }) ?>
    </p>
    <p>Enregistrée par <?= e($order['user_prenom'] . ' ' . $order['user_nom']) ?></p>
    <?php if ($order['status'] === 'annulee'): ?>
        <div class="alert alert-warning">
            <p><strong>Motif de l’annulation :</strong> <?= e($order['cancellation_reason']) ?></p>
            <p>Cette commande est archivée; son historique est conservé.</p>
        </div>
    <?php endif; ?>

    <?php if ($order['status'] === 'en_cours'): ?>
        <p>
            <a class="btn btn-default" href="<?= e(url('/commandes/' . (int) $order['id'] . '/modifier' . ($returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery])))) ?>">
                Modifier
            </a>
        </p>
        <?php if ((Auth::user()['role'] ?? null) === 'manager'): ?>
            <p>
                <a
                    class="btn btn-primary btn-destructive"
                    href="<?= e(url('/commandes/' . (int) $order['id'] . '/annuler' . ($returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery])))) ?>"
                >
                    Annuler / archiver
                </a>
            </p>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($lines === []): ?>
        <p>Cette commande ne contient aucune ligne.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th scope="col">Produit</th>
                        <th scope="col">Quantité</th>
                        <th scope="col">Prix unitaire</th>
                        <th scope="col">Sous-total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td><?= e($line['product_name']) ?></td>
                            <td><?= (int) $line['quantity'] ?></td>
                            <td><?= number_format((int) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
                            <td><?= number_format((int) $line['subtotal'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" scope="row">Total</th>
                        <td><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    <?php endif; ?>

    <h2>Historique des changements de statut</h2>
    <?php if ($statusHistory === []): ?>
        <p>Aucun changement de statut enregistré.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th scope="col">Ancien statut</th>
                        <th scope="col">Nouveau statut</th>
                        <th scope="col">Utilisateur</th>
                        <th scope="col">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($statusHistory as $change): ?>
                        <tr>
                            <td>
                                <?= $change['old_status'] === null
                                    ? '—'
                                    : e(match ($change['old_status']) {
                                        'en_cours' => 'En cours',
                                        'servie' => 'Servie',
                                        'annulee' => 'Annulée',
                                        default => $change['old_status'],
                                    }) ?>
                            </td>
                            <td><?= e(match ($change['new_status']) {
                                'en_cours' => 'En cours',
                                'servie' => 'Servie',
                                'annulee' => 'Annulée',
                                default => $change['new_status'],
                            }) ?></td>
                            <td><?= e($change['user_name']) ?></td>
                            <td><?= e($change['changed_at']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($order['status'] === 'en_cours'): ?>
        <form method="post" action="<?= e(url('/commandes/' . (int) $order['id'] . '/servir' . ($returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery])))) ?>">
            <?= Csrf::field() ?>
            <button class="btn btn-primary" type="submit">Marquer comme servie</button>
        </form>
    <?php endif; ?>

    <a class="btn btn-link" href="<?= e($returnUrl) ?>">Retour aux commandes</a>
    <a class="btn btn-link" href="<?= e(url('/commandes/nouvelle')) ?>">Créer une autre commande</a>
</section>
