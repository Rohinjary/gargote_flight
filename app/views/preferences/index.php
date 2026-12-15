<section class="form-panel" aria-labelledby="preferences-title">
    <h1 id="preferences-title">Mes préférences</h1>

    <dl>
        <dt>Langue</dt>
        <dd><?= e($preferences['language'] === 'fr' ? 'Français' : $preferences['language']) ?></dd>
    </dl>

    <form method="post" action="<?= e(url('/preferences')) ?>">
        <?= Csrf::field() ?>

        <fieldset class="form-group">
            <legend>Notifications facultatives</legend>
            <div class="radio">
                <label for="notifications-enabled">
                    <input id="notifications-enabled" name="notifications_enabled" type="radio"
                           value="1" <?= (int) $preferences['notifications_enabled'] === 1 ? 'checked' : '' ?>>
                    Activées
                </label>
            </div>
            <div class="radio">
                <label for="notifications-disabled">
                    <input id="notifications-disabled" name="notifications_enabled" type="radio"
                           value="0" <?= (int) $preferences['notifications_enabled'] === 0 ? 'checked' : '' ?>>
                    Désactivées
                </label>
            </div>
        </fieldset>

        <button class="btn btn-primary" type="submit">Enregistrer mes préférences</button>
    </form>
</section>
