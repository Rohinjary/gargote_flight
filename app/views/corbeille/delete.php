<section class="form-panel" aria-labelledby="trash-delete-title">
    <h1 id="trash-delete-title">Supprimer définitivement</h1>

    <p class="alert alert-warning">
        Vous allez supprimer <strong><?= e($item['name']) ?></strong>.
        Cette action est irréversible. Elle sera refusée si d’autres données dépendent de cet élément.
    </p>

    <?php $path = '/corbeille/' . $type . '/' . (int) $item['id'] . '/supprimer'; ?>
    <form method="post" action="<?= e(url($path)) ?>">
        <?= Csrf::field() ?>
        <button class="btn btn-primary btn-destructive" type="submit">Confirmer la suppression</button>
        <a class="btn btn-link" href="<?= e(url('/corbeille')) ?>">Annuler</a>
    </form>
</section>
