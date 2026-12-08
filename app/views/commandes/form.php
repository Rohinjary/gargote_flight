<section class="form-panel" aria-labelledby="order-form-title">
    <h1 id="order-form-title" class="mb-4">Nouvelle commande</h1>

    <?php if ($customers === []): ?>
        <p>Aucun client actif n’est disponible pour une commande.</p>
    <?php elseif ($products === []): ?>
        <p>Aucun produit disponible dans le catalogue.</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('/commandes')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="idempotency_token" value="<?= e($idempotencyToken) ?>">

            <?php $customerError = $errors['customer_id'] ?? ''; ?>
            <div class="form-group<?= $customerError !== '' ? ' has-error' : '' ?>">
                <label class="form-label" for="order-customer">Client</label>
                <select
                    class="form-control<?= $customerError !== '' ? ' is-invalid' : '' ?>"
                    id="order-customer"
                    name="customer_id"
                    required
                    <?php if ($customerError !== ''): ?>
                        aria-invalid="true"
                        aria-describedby="order-customer-error"
                        autofocus
                    <?php endif; ?>
                >
                    <option value="">Choisir un client</option>
                    <?php foreach ($customers as $customer): ?>
                        <option
                            value="<?= (int) $customer['id'] ?>"
                            <?= (string) ($values['customer_id'] ?? '') === (string) $customer['id'] ? 'selected' : '' ?>
                        >
                            <?= e($customer['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if ($customerError !== ''): ?>
                    <div class="invalid-feedback" id="order-customer-error"><?= e($customerError) ?></div>
                <?php endif; ?>
            </div>

            <?php
            $lineValues = $values['product_ids'] ?? [];
            $quantityValues = $values['quantities'] ?? [];
            $lineCount = max(1, max(count($lineValues), count($quantityValues)));
            ?>
            <h2 class="h4 mt-4">Produits</h2>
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
                            <?php if ($index === 0 && $customerError === ''): ?>autofocus<?php endif; ?>
                        >
                            <option value="">Aucun</option>
                            <?php foreach ($products as $product): ?>
                                <option
                                    value="<?= (int) $product['id'] ?>"
                                    <?= (string) ($values['product_ids'][$index] ?? '') === (string) $product['id'] ? 'selected' : '' ?>
                                >
                                    <?= e($product['category'] . ' — ' . $product['name']) ?>
                                    (<?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar)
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
                            value="<?= e((string) ($quantityValues[$index] ?? '')) ?>"
                            <?php if ($quantityError !== ''): ?>
                                aria-invalid="true"
                                aria-describedby="order-quantity-error-<?= $index ?>"
                            <?php endif; ?>
                        <?php if ($quantityError !== ''): ?>
                            <div class="invalid-feedback" id="order-quantity-error-<?= $index ?>">
                                <?= e($quantityError) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button class="btn btn-link text-danger" type="button" data-remove-order-line>
                        Supprimer cette ligne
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
                            <option value="">Aucun</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>">
                                    <?= e($product['category'] . ' — ' . $product['name']) ?>
                                    (<?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="order-quantity-__INDEX__">Quantité</label>
                        <input
                            class="form-control"
                            id="order-quantity-__INDEX__"
                            name="quantity[]"
                            type="number"
                            min="1"
                            step="1"
                        >
                    </div>
                    <button class="btn btn-link text-danger" type="button" data-remove-order-line>
                        Supprimer cette ligne
                    </button>
                </fieldset>
            </template>

            <button class="btn btn-default mb-3" type="button" id="add-order-line">
                Ajouter une ligne
            </button>

            <?php if (!empty($errors['lines'])): ?>
                <div class="alert alert-danger" role="alert"><?= e($errors['lines']) ?></div>
            <?php endif; ?>

            <button class="btn btn-primary" type="submit">Créer la commande</button>
        </form>
        <script src="<?= e(url('/js/order-form.js')) ?>" defer></script>
    <?php endif; ?>
</section>
