<h1 class="mb-4">Menu du jour</h1>

<?php if ($products === []): ?>
    <p>Aucun produit disponible pour le moment.</p>
<?php else: ?>
    <?php
    $byCategory = [];
    foreach ($products as $product) {
        $byCategory[$product['category']][] = $product;
    }
    ?>
    <?php foreach ($byCategory as $category => $items): ?>
        <section class="mb-4">
            <h2 class="h4"><?= e((string) $category) ?></h2>
            <ul class="list-group">
                <?php foreach ($items as $product): ?>
                    <li class="list-group-item d-flex justify-content-between gap-3">
                        <div>
                            <strong><?= e($product['name']) ?></strong>
                            <?php if (!empty($product['description'])): ?>
                                <p class="text-muted mb-0"><?= e($product['description']) ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="text-nowrap"><?= number_format($product['price'], 0, ',', ' ') ?> Ar</span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    <?php endforeach; ?>
<?php endif; ?>
