<section class="form-panel" aria-labelledby="customer-archive-title">
    <h1 id="customer-archive-title">Archiver le client</h1>

    <div class="alert alert-warning">
        <p>
            <strong><?= e($customer['name']) ?></strong>
            disparaîtra de la liste des clients actifs. Sa fiche et ses commandes
            resteront consultables.
        </p>
    </div>

    <?php $customerPath = '/clients/' . (int) $customer['id']; ?>

    <form method="post" action="<?= e(url($customerPath . '/supprimer' . $returnSuffix)) ?>">
        <?= Csrf::field() ?>
        <button class="btn btn-primary btn-destructive" type="submit">Confirmer l’archivage</button>
        <a class="btn btn-link" href="<?= e(url($customerPath . $returnSuffix)) ?>">Annuler</a>
    </form>
</section>
