<section class="form-panel order-form-panel" aria-labelledby="order-form-title">
    <h1 id="order-form-title" class="mb-4"><?= e(t('Nouvelle commande')) ?></h1>

    <?php if ($products === []): ?>
        <p>Aucun produit disponible dans le catalogue. Demandez à un gestionnaire de rendre un produit disponible.</p>
    <?php else: ?>
        <form method="post" action="<?= e(url('/commandes')) ?>">
            <?= Csrf::field() ?>
            <input type="hidden" name="idempotency_token" value="<?= e($idempotencyToken) ?>">

            <h2 class="h4">Client</h2>
            <?php $nameError = $errors['customer_name'] ?? ''; ?>
            <div class="form-group<?= $nameError !== '' ? ' has-error' : '' ?>">
                <label class="form-label" for="order-customer-name">Nom du client</label>
                <input
                    class="form-control<?= $nameError !== '' ? ' is-invalid' : '' ?>"
                    id="order-customer-name"
                    name="customer_name"
                    type="text"
                    value="<?= e(is_string($values['customer_name'] ?? null) ? $values['customer_name'] : '') ?>"
                    required
                    <?php if ($nameError !== ''): ?>
                        aria-invalid="true"
                        aria-describedby="order-customer-name-error"
                        autofocus
                    <?php endif; ?>
                >
                <?php if ($nameError !== ''): ?>
                    <div class="invalid-feedback" id="order-customer-name-error"><?= e($nameError) ?></div>
                <?php endif; ?>
            </div>

            <?php $phoneError = $errors['customer_phone'] ?? ''; ?>
            <div class="form-group<?= $phoneError !== '' ? ' has-error' : '' ?>">
                <label class="form-label" for="order-customer-phone">Téléphone du client</label>
                <input
                    class="form-control<?= $phoneError !== '' ? ' is-invalid' : '' ?>"
                    id="order-customer-phone"
                    name="customer_phone"
                    type="tel"
                    value="<?= e(is_string($values['customer_phone'] ?? null) ? $values['customer_phone'] : '') ?>"
                    required
                    <?php if ($phoneError !== ''): ?>
                        aria-invalid="true"
                        aria-describedby="order-customer-phone-error"
                        <?php if ($nameError === ''): ?>autofocus<?php endif; ?>
                    <?php endif; ?>
                >
                <?php if ($phoneError !== ''): ?>
                    <div class="invalid-feedback" id="order-customer-phone-error"><?= e($phoneError) ?></div>
                <?php endif; ?>
                <small class="form-text text-muted">
                    Un client existant sera retrouvé grâce à son numéro; sinon il sera créé.
                </small>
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
                            <?php if ($index === 0 && $nameError === '' && $phoneError === ''): ?>autofocus<?php endif; ?>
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
