<h1 class="mb-4">Menu du jour</h1>
<p><a class="btn btn-primary" href="<?= e(url('/commandes/nouvelle')) ?>">Créer une commande</a></p>

<form method="get" action="<?= e(url('/catalogue')) ?>" class="customer-filters mb-4" aria-label="Filtrer le catalogue">
    <div class="form-group">
        <label for="catalog-search">Recherche</label>
        <input class="form-control" id="catalog-search" name="q" type="search" value="<?= e($filters['q']) ?>">
    </div>

    <div class="form-group">
        <label for="catalog-category">Catégorie</label>
        <select class="form-control" id="catalog-category" name="categorie">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"
                    <?= $filters['categorie'] === (string) $category['id'] ? 'selected' : '' ?>>
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="catalog-availability">Disponibilité</label>
        <select class="form-control" id="catalog-availability" name="disponibilite">
            <option value="disponibles" <?= $filters['disponibilite'] === 'disponibles' ? 'selected' : '' ?>>
                Disponibles
            </option>
            <option value="indisponibles" <?= $filters['disponibilite'] === 'indisponibles' ? 'selected' : '' ?>>
                Indisponibles
            </option>
            <option value="tous" <?= $filters['disponibilite'] === 'tous' ? 'selected' : '' ?>>
                Toutes
            </option>
        </select>
    </div>

    <div class="form-group">
        <label for="catalog-sort">Trier par</label>
        <select class="form-control" id="catalog-sort" name="tri">
            <option value="categorie" <?= $filters['tri'] === 'categorie' ? 'selected' : '' ?>>Catégorie</option>
            <option value="nom" <?= $filters['tri'] === 'nom' ? 'selected' : '' ?>>Nom</option>
            <option value="prix" <?= $filters['tri'] === 'prix' ? 'selected' : '' ?>>Prix</option>
        </select>
    </div>

    <div class="form-group">
        <label for="catalog-direction">Ordre</label>
        <select class="form-control" id="catalog-direction" name="sens">
            <option value="asc" <?= $filters['sens'] === 'asc' ? 'selected' : '' ?>>Croissant</option>
            <option value="desc" <?= $filters['sens'] === 'desc' ? 'selected' : '' ?>>Décroissant</option>
        </select>
    </div>

    <div class="customer-filter-actions">
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-link" href="<?= e(url('/catalogue')) ?>">Réinitialiser</a>
    </div>
</form>

<?php if ($products === []): ?>
    <p>Aucun produit ne correspond à ces critères. Modifiez la recherche ou réinitialisez les filtres.</p>
<?php else: ?>
    <p><?= (int) $total ?> résultat(s) · Page <?= (int) $page ?> sur <?= (int) $pages ?></p>
    <?php foreach ($products as $product): ?>
        <section class="mb-4">
            <h2 class="h4"><?= e($product['category']) ?></h2>
            <ul class="list-group">
                <li class="list-group-item d-flex justify-content-between gap-3">
                    <div>
                        <a href="<?= e(url('/catalogue/' . (int) $product['id'])) ?>">
                            <strong><?= e($product['name']) ?></strong>
                        </a>
                        <?php if (!empty($product['description'])): ?>
                            <p class="text-muted mb-0"><?= e($product['description']) ?></p>
                        <?php endif; ?>
                        <?php if ((int) $product['available'] !== 1): ?>
                            <span class="text-muted">Indisponible</span>
                        <?php endif; ?>
                    </div>
                    <span class="text-nowrap"><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</span>
                </li>
            </ul>
        </section>
    <?php endforeach; ?>

    <?php if ($pages > 1): ?>
        <nav aria-label="Pagination du catalogue">
            <?php if ($page > 1): ?>
                <a class="btn btn-default" href="<?= e(url('/catalogue?' . http_build_query($filters + ['page' => $page - 1]))) ?>">
                    Précédente
                </a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-default" href="<?= e(url('/catalogue?' . http_build_query($filters + ['page' => $page + 1]))) ?>">
                    Suivante
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
