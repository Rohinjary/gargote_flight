<h1 class="mb-4">Journal des actions</h1>

<form method="get" action="<?= e(url('/admin/journal')) ?>"
      class="customer-filters mb-4" aria-label="Filtrer le journal">
    <div class="form-group">
        <label for="audit-action">Action</label>
        <select class="form-control" id="audit-action" name="action">
            <option value="">Toutes les actions</option>
            <?php foreach ($actions as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $filters['action'] === $value ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="form-group">
        <label for="audit-user">Identifiant utilisateur</label>
        <input class="form-control" id="audit-user" name="utilisateur" type="number"
               min="1" value="<?= e($filters['utilisateur']) ?>">
    </div>

    <div class="form-group">
        <label for="audit-date">Jour à Madagascar</label>
        <input class="form-control" id="audit-date" name="date" type="date"
               value="<?= e($filters['date']) ?>">
    </div>

    <div class="customer-filter-actions">
        <button class="btn btn-primary" type="submit">Filtrer</button>
        <a class="btn btn-link" href="<?= e(url('/admin/journal')) ?>">Réinitialiser</a>
    </div>
</form>

<?php if ($logs === []): ?>
    <p>Aucune action ne correspond aux filtres. Modifiez les critères ou réinitialisez-les.</p>
<?php else: ?>
    <p><?= $total ?> résultat(s) · Page <?= $page ?> sur <?= $pages ?></p>

    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">Date et heure</th>
                    <th scope="col">Action</th>
                    <th scope="col">Auteur</th>
                    <th scope="col">Cible</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= e($log['local_time']) ?></td>
                        <td>
                            <?= e($actions[$log['action']]) ?>
                            <?php if ($log['old_role'] !== null): ?>
                                <br><?= e($log['old_role']) ?> → <?= e($log['new_role']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['actor_id'] === null): ?>
                                —
                            <?php else: ?>
                                #<?= (int) $log['actor_id'] ?> <?= e($log['actor_name']) ?>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($log['target_id'] === null): ?>
                                Compte non identifié
                            <?php else: ?>
                                <?= e($log['target_type']) ?> #<?= (int) $log['target_id'] ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($pages > 1): ?>
        <nav aria-label="Pagination du journal" class="mt-4">
            <?php if ($page > 1): ?>
                <a class="btn btn-default"
                   href="<?= e(url('/admin/journal?' . http_build_query($filters + ['page' => $page - 1]))) ?>">
                    Précédente
                </a>
            <?php endif; ?>
            <?php if ($page < $pages): ?>
                <a class="btn btn-default"
                   href="<?= e(url('/admin/journal?' . http_build_query($filters + ['page' => $page + 1]))) ?>">
                    Suivante
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
<?php endif; ?>
