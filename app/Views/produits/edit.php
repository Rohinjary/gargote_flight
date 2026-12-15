<section class="form-panel" aria-labelledby="product-edit-title">
    <h1 id="product-edit-title" class="mb-4">Modifier le produit</h1>
    <?php
    $formAction = '/produits/' . (int) $product['id'] . '/modifier';
    $submitLabel = 'Enregistrer les modifications';
    require __DIR__ . '/form.php';
    ?>
    <p class="mt-4"><a href="<?= e(url('/produits')) ?>">Retour aux produits</a></p>
</section>
