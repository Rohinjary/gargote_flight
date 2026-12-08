<section class="form-panel" aria-labelledby="category-edit-title">
    <h1 id="category-edit-title" class="mb-4">Modifier la catégorie</h1>
    <?php
    $formAction = '/categories/' . (int) $category['id'] . '/modifier';
    $submitLabel = 'Enregistrer les modifications';
    require __DIR__ . '/form.php';
    ?>
    <p class="mt-4"><a href="<?= e(url('/categories')) ?>">Retour aux catégories</a></p>
</section>
