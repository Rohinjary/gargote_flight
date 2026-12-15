<form method="post" action="<?= e(url($formAction)) ?>">
    <?= Csrf::field() ?>
    <?php $firstError = array_key_first($errors); ?>

    <?php
    $nameError = $errors['name'] ?? '';
    ?>
    <div class="form-group<?= $nameError !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="product-name">Nom du produit</label>
        <input
            class="form-control<?= $nameError !== '' ? ' is-invalid' : '' ?>"
            id="product-name"
            name="name"
            type="text"
            value="<?= e(is_string($values['name'] ?? null) ? $values['name'] : '') ?>"
            required
            <?php if ($nameError !== ''): ?>
                aria-invalid="true"
                aria-describedby="product-name-error"
            <?php endif; ?>
            <?php if ($firstError === 'name'): ?>autofocus<?php endif; ?>
        >
        <?php if ($nameError !== ''): ?>
            <div class="invalid-feedback" id="product-name-error"><?= e($nameError) ?></div>
        <?php endif; ?>
    </div>

    <?php $descriptionError = $errors['description'] ?? ''; ?>
    <div class="form-group<?= $descriptionError !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="product-description">Description (facultative)</label>
        <textarea
            class="form-control<?= $descriptionError !== '' ? ' is-invalid' : '' ?>"
            id="product-description"
            name="description"
            rows="3"
            <?php if ($descriptionError !== ''): ?>
                aria-invalid="true"
                aria-describedby="product-description-error"
            <?php endif; ?>
            <?php if ($firstError === 'description'): ?>autofocus<?php endif; ?>
        ><?= e(is_string($values['description'] ?? null) ? $values['description'] : '') ?></textarea>
        <?php if ($descriptionError !== ''): ?>
            <div class="invalid-feedback" id="product-description-error"><?= e($descriptionError) ?></div>
        <?php endif; ?>
    </div>

    <?php $priceError = $errors['price'] ?? ''; ?>
    <div class="form-group<?= $priceError !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="product-price">Prix (Ar)</label>
        <input
            class="form-control<?= $priceError !== '' ? ' is-invalid' : '' ?>"
            id="product-price"
            name="price"
            type="number"
            min="1"
            step="1"
            value="<?= e((string) ($values['price'] ?? '')) ?>"
            required
            <?php if ($priceError !== ''): ?>
                aria-invalid="true"
                aria-describedby="product-price-error"
            <?php endif; ?>
            <?php if ($firstError === 'price'): ?>autofocus<?php endif; ?>
        >
        <?php if ($priceError !== ''): ?>
            <div class="invalid-feedback" id="product-price-error"><?= e($priceError) ?></div>
        <?php endif; ?>
    </div>

    <?php $categoryError = $errors['category_id'] ?? ''; ?>
    <div class="form-group<?= $categoryError !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="product-category">Catégorie</label>
        <select
            class="form-control<?= $categoryError !== '' ? ' is-invalid' : '' ?>"
            id="product-category"
            name="category_id"
            required
            <?php if ($categoryError !== ''): ?>
                aria-invalid="true"
                aria-describedby="product-category-error"
            <?php endif; ?>
            <?php if ($firstError === 'category_id'): ?>autofocus<?php endif; ?>
        >
            <option value="">Choisir une catégorie</option>
            <?php foreach ($categories as $category): ?>
                <option
                    value="<?= (int) $category['id'] ?>"
                    <?= (string) ($values['category_id'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>
                >
                    <?= e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if ($categoryError !== ''): ?>
            <div class="invalid-feedback" id="product-category-error"><?= e($categoryError) ?></div>
        <?php endif; ?>
    </div>

    <?php $availabilityError = $errors['available'] ?? ''; ?>
    <div class="form-group<?= $availabilityError !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="product-available">Disponibilité</label>
        <select
            class="form-control<?= $availabilityError !== '' ? ' is-invalid' : '' ?>"
            id="product-available"
            name="available"
            required
            <?php if ($availabilityError !== ''): ?>
                aria-invalid="true"
                aria-describedby="product-available-error"
            <?php endif; ?>
            <?php if ($firstError === 'available'): ?>autofocus<?php endif; ?>
        >
            <option value="1" <?= (string) ($values['available'] ?? '1') === '1' ? 'selected' : '' ?>>
                Disponible
            </option>
            <option value="0" <?= (string) ($values['available'] ?? '1') === '0' ? 'selected' : '' ?>>
                Indisponible
            </option>
        </select>
        <?php if ($availabilityError !== ''): ?>
            <div class="invalid-feedback" id="product-available-error"><?= e($availabilityError) ?></div>
        <?php endif; ?>
    </div>

    <?php $stockError = $errors['stock_quantity'] ?? ''; ?>
    <div class="form-group<?= $stockError !== '' ? ' has-error' : '' ?>">
        <label class="form-label" for="product-stock">Stock déclaré (facultatif)</label>
        <input class="form-control<?= $stockError !== '' ? ' is-invalid' : '' ?>"
               id="product-stock" name="stock_quantity" type="number" min="0" step="1"
               value="<?= e((string) ($values['stock_quantity'] ?? '')) ?>"
               aria-describedby="product-stock-hint<?= $stockError !== '' ? ' product-stock-error' : '' ?>"
               <?= $stockError !== '' ? 'aria-invalid="true"' : '' ?>>
        <p class="form-text" id="product-stock-hint">Laissez vide si la quantité est inconnue.</p>
        <?php if ($stockError !== ''): ?>
            <div class="invalid-feedback" id="product-stock-error"><?= e($stockError) ?></div>
        <?php endif; ?>
    </div>

    <button class="btn btn-primary" type="submit"><?= e($submitLabel) ?></button>
</form>
