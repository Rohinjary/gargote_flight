<article class="form-panel" aria-labelledby="product-title">
    <p class="text-muted"><?= e($product['category']) ?></p>
    <h1 id="product-title"><?= e($product['name']) ?></h1>

    <?php if (!empty($product['description'])): ?>
        <p><?= nl2br(e($product['description'])) ?></p>
    <?php endif; ?>

    <p><strong><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</strong></p>
    <p><?= (int) $product['available'] === 1 ? 'Disponible' : 'Indisponible' ?></p>
    <a class="btn btn-link" href="<?= e(url('/catalogue')) ?>">Retour au catalogue</a>
</article>
