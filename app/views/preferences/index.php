<section class="form-panel" aria-labelledby="preferences-title">
    <h1 id="preferences-title"><?= e(t('Mes préférences')) ?></h1>

    <form method="post" action="<?= e(url('/preferences')) ?>">
        <?= Csrf::field() ?>

        <div class="form-group">
            <label for="language"><?= e(t('Langue')) ?></label>
            <select class="form-control" id="language" name="language" required>
                <option value="fr" <?= $preferences['language'] === 'fr' ? 'selected' : '' ?>><?= e(t('Français')) ?></option>
                <option value="mg" <?= $preferences['language'] === 'mg' ? 'selected' : '' ?>><?= e(t('Malagasy')) ?></option>
            </select>
        </div>

        <fieldset class="form-group">
            <legend><?= e(t('Notifications facultatives')) ?></legend>
            <div class="radio">
                <label for="notifications-enabled">
                    <input id="notifications-enabled" name="notifications_enabled" type="radio"
                           value="1" <?= (int) $preferences['notifications_enabled'] === 1 ? 'checked' : '' ?>>
                    <?= e(t('Activées')) ?>
                </label>
            </div>
            <div class="radio">
                <label for="notifications-disabled">
                    <input id="notifications-disabled" name="notifications_enabled" type="radio"
                           value="0" <?= (int) $preferences['notifications_enabled'] === 0 ? 'checked' : '' ?>>
                    <?= e(t('Désactivées')) ?>
                </label>
            </div>
        </fieldset>

        <button class="btn btn-primary" type="submit"><?= e(t('Enregistrer mes préférences')) ?></button>
    </form>
</section>
