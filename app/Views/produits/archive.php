<section class="form-panel" aria-labelledby="product-archive-title">
    <h1 id="product-archive-title">Archiver le produit</h1>

    <div class="alert alert-warning">
        <p>
            <strong><?= e($product['name']) ?></strong>
            ne sera plus disponible dans le catalogue. Le produit ne sera pas supprimé :
            ses références et les prix enregistrés dans les commandes resteront conservés.
        </p>
    </div>

    <form method="post" action="<?= e(url('/produits/' . (int) $product['id'] . '/archiver')) ?>">
        <?= Csrf::field() ?>
        <button class="btn btn-primary btn-destructive" type="submit">Confirmer l’archivage</button>
        <a class="btn btn-link" href="<?= e(url('/produits')) ?>">Annuler</a>
    </form>
</section>
