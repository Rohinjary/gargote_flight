<section class="form-panel order-form-panel" aria-labelledby="order-edit-title">
    <h1 id="order-edit-title" class="mb-4">Modifier la commande #<?= (int) $order['id'] ?></h1>
    <p>Les prix des produits déjà présents restent ceux enregistrés lors de la commande.</p>

    <?php
    $productIds = $values['product_ids'] ?? array_column($lines, 'product_id');
    $quantities = $values['quantities'] ?? array_column($lines, 'quantity');
    $lineCount = max(1, max(count($productIds), count($quantities)));
    ?>

    <?php $returnParam = $returnQuery === '' ? '' : '?' . http_build_query(['retour' => $returnQuery]); ?>
    <form method="post" action="<?= e(url('/commandes/' . (int) $order['id'] . '/modifier' . $returnParam)) ?>">
        <?= Csrf::field() ?>
        <div id="order-lines">
            <?php for ($index = 0; $index < $lineCount; $index++): ?>
                <?php
                $productError = $errors['product_' . $index] ?? '';
                $quantityError = $errors['quantity_' . $index] ?? '';
                ?>
                <fieldset class="mb-3 order-line" data-order-line>
                    <legend class="h5">Ligne <?= $index + 1 ?></legend>
                    <div class="form-group<?= $productError !== '' ? ' has-error' : '' ?>">
                        <label class="form-label" for="order-product-<?= $index ?>">Produit</label>
                        <select
                            class="form-control<?= $productError !== '' ? ' is-invalid' : '' ?>"
                            id="order-product-<?= $index ?>"
                            name="product_id[]"
                            <?php if ($productError !== ''): ?>
                                aria-invalid="true"
                                aria-describedby="order-product-error-<?= $index ?>"
                            <?php endif; ?>
                        >
                            <option value="">Choisir un produit</option>
                            <?php foreach ($products as $product): ?>
                                <option
                                    value="<?= (int) $product['id'] ?>"
                                    <?= (string) ($productIds[$index] ?? '') === (string) $product['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($product['category'] . ' — ' . $product['name']) ?>
                                    (<?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar)
                                    <?php if ((int) $product['available'] !== 1 || $product['deleted_at'] !== null): ?>
                                        — historique
                                    <?php endif; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if ($productError !== ''): ?>
                            <div class="invalid-feedback" id="order-product-error-<?= $index ?>">
                                <?= e($productError) ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group<?= $quantityError !== '' ? ' has-error' : '' ?>">
                        <label class="form-label" for="order-quantity-<?= $index ?>">Quantité</label>
                        <input
                            class="form-control<?= $quantityError !== '' ? ' is-invalid' : '' ?>"
                            id="order-quantity-<?= $index ?>"
                            name="quantity[]"
                            type="number"
                            min="1"
                            step="1"
                            value="<?= e((string) ($quantities[$index] ?? '')) ?>"
                            <?php if ($quantityError !== ''): ?>
                                aria-invalid="true"
                                aria-describedby="order-quantity-error-<?= $index ?>"
                            <?php endif; ?>
                        >
                        <?php if ($quantityError !== ''): ?>
                            <div class="invalid-feedback" id="order-quantity-error-<?= $index ?>">
                                <?= e($quantityError) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-link text-danger" type="button" data-remove-order-line>
                        Retirer cette ligne
                    </button>
                </fieldset>
            <?php endfor; ?>
        </div>

        <template id="order-line-template">
            <fieldset class="mb-3 order-line" data-order-line>
                <legend class="h5">Ligne __INDEX_LABEL__</legend>
                <div class="form-group">
                    <label class="form-label" for="order-product-__INDEX__">Produit</label>
                    <select class="form-control" id="order-product-__INDEX__" name="product_id[]">
                        <option value="">Choisir un produit</option>
                        <?php foreach ($products as $product): ?>
                            <?php if ((int) $product['available'] === 1 && $product['deleted_at'] === null): ?>
                                <option value="<?= (int) $product['id'] ?>">
                                    <?= e($product['category'] . ' — ' . $product['name']) ?>
                                    (<?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar)
                                </option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="order-quantity-__INDEX__">Quantité</label>
                    <input class="form-control" id="order-quantity-__INDEX__" name="quantity[]" type="number" min="1" step="1">
                </div>
                <button class="btn btn-link text-danger" type="button" data-remove-order-line>
                    Retirer cette ligne
                </button>
            </fieldset>
        </template>

        <?php if (!empty($errors['lines'])): ?>
            <div class="alert alert-danger" role="alert"><?= e($errors['lines']) ?></div>
        <?php endif; ?>

        <button class="btn btn-default mb-3" type="button" id="add-order-line">Ajouter une ligne</button>
        <button class="btn btn-primary" type="submit">Enregistrer la commande</button>
        <a class="btn btn-link" href="<?= e(url('/commandes/' . (int) $order['id'] . $returnParam)) ?>">Annuler</a>
    </form>
    <script src="<?= e(url('/js/order-form.js')) ?>" defer></script>
</section>
