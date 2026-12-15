<?php
declare(strict_types=1);

class PreferencesController
{
    public static function show(): void
    {
        if (!Garde::verifier()) {
            Flight::halt(403, 'Connectez-vous pour accéder à vos préférences.');
            return;
        }

        $repository = new UserPreferenceRepository(Flight::db());
        $preferences = $repository->findForUser((int) Auth::id());
        if ($preferences === null) {
            Flight::halt(500, 'Vos préférences sont indisponibles. Réessayez plus tard.');
            return;
        }

        page('preferences/index', ['preferences' => $preferences], t('Mes préférences'), [
            ['label' => 'Mon profil', 'url' => '/profil'],
            ['label' => 'Mes préférences'],
        ]);
    }

    public static function update(): void
    {
        if (!Garde::verifier()) {
            Flight::halt(403, 'Connectez-vous pour modifier vos préférences.');
            return;
        }

        $token = Flight::request()->data->_csrf_token;
        if (!Csrf::isValid(is_string($token) ? $token : null)) {
            Flight::halt(403, 'Rechargez le formulaire, puis réessayez.');
            return;
        }

        $language = Flight::request()->data->language;
        $enabled = Flight::request()->data->notifications_enabled;
        if (!is_string($language) || !in_array($language, ['fr', 'mg'], true)) {
            Flash::add('error', 'Choisissez une langue valide.');
            Flight::redirect(url('/preferences'), 303);
            return;
        }
        if (!is_string($enabled) || !in_array($enabled, ['0', '1'], true)) {
            Flash::add('error', 'Choisissez si vous souhaitez recevoir les notifications.');
            Flight::redirect(url('/preferences'), 303);
            return;
        }

        $repository = new UserPreferenceRepository(Flight::db());
        if (!$repository->updatePreferences((int) Auth::id(), $language, $enabled === '1')) {
            Flash::add('error', 'Vos préférences n’ont pas pu être enregistrées. Réessayez.');
            Flight::redirect(url('/preferences'), 303);
            return;
        }

        $_SESSION['app_language'] = $language;
        Flash::add('success', t('Vos préférences ont été enregistrées.'));
        Flight::redirect(url('/preferences'), 303);
    }
}
