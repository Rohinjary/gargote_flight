<section class="form-panel" aria-labelledby="order-cancel-title">
    <h1 id="order-cancel-title">Annuler et archiver la commande #<?= (int) $order['id'] ?></h1>

    <div class="alert alert-warning">
        <p>
            Cette action est réservée aux gestionnaires. La commande sera marquée comme
            annulée et archivée, mais ses lignes et son historique resteront conservés.
        </p>
        <p>Client : <strong><?= e($order['customer_name']) ?></strong></p>
        <p>Total : <strong><?= number_format((int) $order['total'], 0, ',', ' ') ?> Ar</strong></p>
    </div>

    <?php $returnParam = $returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery]); ?>
    <form method="post" action="<?= e(url('/commandes/' . (int) $order['id'] . '/annuler' . $returnParam)) ?>">
        <?= Csrf::field() ?>
        <div class="form-group">
            <label class="form-label" for="cancellation-reason">Motif de l’annulation</label>
            <textarea
                class="form-control"
                id="cancellation-reason"
                name="cancellation_reason"
                rows="4"
                maxlength="500"
                required
            ></textarea>
        </div>
        <button class="btn btn-primary btn-destructive" type="submit">Confirmer l’annulation</button>
        <a
            class="btn btn-link"
            href="<?= e(url('/commandes/' . (int) $order['id'] . $returnParam)) ?>"
        >
            Retour à la commande
        </a>
    </form>
</section>
