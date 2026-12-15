<h1 class="mb-4">Produits</h1>

<div class="row">
    <section class="col-md-7 mb-4" aria-labelledby="product-list-title">
        <h2 id="product-list-title" class="h4">Liste des produits</h2>

        <?php if ($lowStock): ?>
            <p>Stock bas · <?= ProductRepository::LOW_STOCK_THRESHOLD ?> unités ou moins.
                <a href="<?= e(url('/produits')) ?>">Afficher tous les produits</a>
            </p>
        <?php else: ?>
            <p><a href="<?= e(url('/produits?stock=bas')) ?>">Voir les produits en stock bas</a></p>
        <?php endif; ?>

        <?php if ($products === []): ?>
            <p><?= $lowStock ? 'Aucun produit en stock bas.' : 'Aucun produit n’a été créé. Utilisez le formulaire pour en ajouter un.' ?></p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Catégorie</th>
                            <th scope="col">Prix</th>
                            <th scope="col">Stock déclaré</th>
                            <th scope="col">Disponibilité</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>
                                    <?= e($product['name']) ?>
                                    <?php if (!empty($product['description'])): ?>
                                        <br><small><?= e($product['description']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td><?= e($product['category']) ?></td>
                                <td><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</td>
                                <td><?= $product['stock_quantity'] === null ? 'Non renseigné' : (int) $product['stock_quantity'] ?></td>
                                <td><?= (int) $product['available'] === 1 ? 'Disponible' : 'Indisponible' ?></td>
                                <td>
                                    <a href="<?= e(url('/produits/' . (int) $product['id'] . '/modifier')) ?>">
                                        Modifier
                                    </a>
                                    ·
                                    <a href="<?= e(url('/produits/' . (int) $product['id'] . '/archiver')) ?>">
                                        Archiver
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="col-md-5" aria-labelledby="product-form-title">
        <h2 id="product-form-title" class="h4 mb-4">Ajouter un produit</h2>
        <?php
        $formAction = '/produits';
        $submitLabel = 'Ajouter le produit';
        require __DIR__ . '/form.php';
        ?>
    </section>
</div>
