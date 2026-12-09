<section class="form-panel" aria-labelledby="category-archive-title">
    <h1 id="category-archive-title">Archiver la catégorie</h1>

    <?php if ($activeProducts > 0): ?>
        <div class="alert alert-warning" role="alert">
            Cette catégorie contient <?= (int) $activeProducts ?> produit(s) actif(s).
            Archivez ou désactivez ces produits avant d’archiver la catégorie.
        </div>
        <a class="btn btn-link" href="<?= e(url('/categories')) ?>">Retour aux catégories</a>
    <?php else: ?>
        <div class="alert alert-warning">
            <p>
                <strong><?= e($category['name']) ?></strong>
                sera retirée des catégories actives. Les produits associés restent liés
                à cette catégorie dans l’historique.
            </p>
        </div>
        <form method="post" action="<?= e(url('/categories/' . (int) $category['id'] . '/archiver')) ?>">
            <?= Csrf::field() ?>
            <button class="btn btn-primary btn-destructive" type="submit">Confirmer l’archivage</button>
            <a class="btn btn-link" href="<?= e(url('/categories')) ?>">Annuler</a>
        </form>
    <?php endif; ?>
</section>
