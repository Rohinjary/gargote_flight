<h1 class="mb-4">Utilisateurs</h1>

<form method="get" action="<?= e(url('/admin/utilisateurs')) ?>" class="customer-filters mb-4"
      aria-label="Filtrer les utilisateurs">
    <div class="form-group">
        <label for="user-search">Nom ou e-mail</label>
        <input class="form-control" id="user-search" name="q" type="search"
               value="<?= e($filters['q']) ?>">
    </div>

    <div class="form-group">
        <label for="user-role">Rôle</label>
        <select class="form-control" id="user-role" name="role">
            <option value="">Tous les rôles</option>
            <?php foreach ($roles as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['role'] === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="user-status">État</label>
        <select class="form-control" id="user-status" name="actif">
            <option value="">Tous les états</option>
            <option value="1" <?= $filters['actif'] === '1' ? 'selected' : '' ?>>Actifs</option>
            <option value="0" <?= $filters['actif'] === '0' ? 'selected' : '' ?>>Inactifs</option>
        </select>
    </div>

    <div class="customer-filter-actions">
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-link" href="<?= e(url('/admin/utilisateurs')) ?>">Réinitialiser</a>
    </div>
</form>

<?php if ($users === []): ?>
    <p>Aucun utilisateur ne correspond aux filtres. Modifiez la recherche ou réinitialisez les filtres.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">Nom</th>
                    <th scope="col">E-mail</th>
                    <th scope="col">Rôle</th>
                    <th scope="col">État</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <a href="<?= e(url('/admin/utilisateurs/' . (int) $user['id'])) ?>">
                                <?= e($user['prenom'] . ' ' . $user['nom']) ?>
                            </a>
                        </td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($roles[$user['role']]) ?></td>
                        <td><?= (int) $user['actif'] === 1 ? 'Actif' : 'Inactif' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>