<h1 class="mb-4">Catégories</h1>

<div class="row">
    <section class="col-md-7 mb-4" aria-labelledby="category-list-title">
        <h2 id="category-list-title" class="h4">Liste des catégories</h2>

        <?php if ($categories === []): ?>
            <p>Aucune catégorie n’a été créée. Utilisez le formulaire pour en ajouter une.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th scope="col">Nom</th>
                            <th scope="col">Produits actifs</th>
                            <th scope="col">État</th>
                            <?php if ((Auth::user()['role'] ?? null) === 'manager'): ?>
                                <th scope="col">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($categories as $category): ?>
                            <tr>
                                <td><?= e($category['name']) ?></td>
                                <td><?= (int) $category['active_products'] ?></td>
                                <td><?= $category['deleted_at'] === null ? 'Active' : 'Archivée' ?></td>
                                <?php if ((Auth::user()['role'] ?? null) === 'manager'): ?>
                                    <td>
                                        <?php if ($category['deleted_at'] === null): ?>
                                            <a href="<?= e(url('/categories/' . (int) $category['id'] . '/modifier')) ?>">
                                                Modifier
                                            </a>
                                            ·
                                            <a href="<?= e(url('/categories/' . (int) $category['id'] . '/archiver')) ?>">
                                                Archiver
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <?php if ((Auth::user()['role'] ?? null) === 'manager'): ?>
        <section class="col-md-5" aria-labelledby="category-form-title">
            <h2 id="category-form-title" class="h4 mb-4">Ajouter une catégorie</h2>
            <?php
            $formAction = '/categories';
            $submitLabel = 'Ajouter la catégorie';
            require __DIR__ . '/form.php';
            ?>
        </section>
    <?php endif; ?>
</div>
