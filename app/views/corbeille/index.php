<h1 class="mb-4">Corbeille</h1>

<?php if ($canDelete): ?>
    <p>La suppression définitive est possible pour les éléments sans données liées.</p>
<?php else: ?>
    <p>La restauration remet l’élément dans les listes sans restaurer les autres éléments liés.</p>
<?php endif; ?>

<?php if ($items === []): ?>
    <p>La corbeille est vide. Les prochains éléments archivés apparaîtront ici.</p>
<?php else: ?>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th scope="col">Type</th>
                    <th scope="col">Élément</th>
                    <th scope="col">Archivé le</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $path = '/corbeille/' . $item['type'] . '/' . (int) $item['id']; ?>
                    <tr>
                        <td><?= e($types[$item['type']]) ?></td>
                        <th scope="row"><?= e($item['name']) ?></th>
                        <td><?= e((new DateTimeImmutable($item['deleted_at'], new DateTimeZone('UTC')))
                            ->setTimezone(new DateTimeZone('Indian/Antananarivo'))
                            ->format('d/m/Y à H:i')) ?></td>
                        <td>
                            <?php if ($canDelete): ?>
                                <a class="btn btn-primary btn-destructive" href="<?= e(url($path . '/supprimer')) ?>">
                                    Supprimer définitivement
                                </a>
                            <?php else: ?>
                                <form method="post" action="<?= e(url($path . '/restaurer')) ?>">
                                    <?= Csrf::field() ?>
                                    <button class="btn btn-default" type="submit">Restaurer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
