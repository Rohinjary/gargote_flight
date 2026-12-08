<section class="form-panel" aria-labelledby="customer-edit-title">
    <h1 id="customer-edit-title" class="mb-4">Modifier le client</h1>

    <?php
    $customerPath = '/clients/' . (int) $customer['id'];
    $formAction = $customerPath . '/modifier';
    $submitLabel = 'Enregistrer les modifications';
    require __DIR__ . '/form.php';
    ?>

    <p class="mt-4">
        <a href="<?= e(url($customerPath)) ?>">Retour à la fiche client</a>
    </p>
</section>
