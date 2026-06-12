<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Core\Role;
use App\Models\Etudiant;
use App\Models\Session;

function verifierSession(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function constanteSession(string $nom): mixed
{
    $constante = (new ReflectionClass(Session::class))->getReflectionConstant($nom);

    if ($constante === false) {
        throw new RuntimeException("Constante de session {$nom} introuvable.");
    }

    return $constante->getValue();
}

Session::deconnecter();
$jetonAnonyme = Session::jetonCsrf();
$idAnonyme = session_id();
$parametresCookie = session_get_cookie_params();

verifierSession(!Session::estConnecte(), 'Une nouvelle session doit être anonyme.');
verifierSession(
    preg_match('/^[a-f0-9]{64}$/', $jetonAnonyme) === 1,
    'Le jeton CSRF doit contenir 32 octets aléatoires encodés en hexadécimal.'
);
verifierSession(Session::verifierCsrf($jetonAnonyme), 'Le jeton CSRF courant doit être accepté.');
verifierSession(!Session::verifierCsrf(null), 'Un jeton CSRF absent doit être refusé.');
verifierSession(!Session::verifierCsrf('invalide'), 'Un faux jeton CSRF doit être refusé.');
verifierSession($parametresCookie['httponly'], 'Le cookie de session doit être HttpOnly.');
verifierSession(
    ($parametresCookie['samesite'] ?? null) === 'Lax',
    'Le cookie de session doit utiliser SameSite=Lax.'
);
verifierSession(ini_get('session.use_strict_mode') === '1', 'Le mode strict doit être actif.');
verifierSession(ini_get('session.use_only_cookies') === '1', 'La session doit utiliser les cookies.');

$utilisateur = new Etudiant(
    42,
    'ET-SESSION',
    'Session',
    'Test',
    'session@example.test',
    password_hash('MotDePasse@2026', PASSWORD_DEFAULT),
    7
);

Session::connecter($utilisateur);
$jetonConnecte = Session::jetonCsrf();

verifierSession(Session::estConnecte(), 'La connexion doit authentifier la session.');
verifierSession(session_id() !== $idAnonyme, 'L’identifiant doit changer après la connexion.');
verifierSession(Session::idUtilisateur() === 42, 'La session doit restituer le bon utilisateur.');
verifierSession(Session::role() === Role::ETUDIANT, 'La session doit restituer le bon rôle.');
verifierSession(Session::autoriser([Role::ETUDIANT]), 'Le rôle attendu doit être autorisé.');
verifierSession(!Session::autoriser([Role::DOYEN]), 'Un autre rôle doit être refusé.');
verifierSession(
    !Session::verifierCsrf($jetonAnonyme),
    'Le jeton CSRF anonyme doit être invalidé après la connexion.'
);
verifierSession(
    $jetonConnecte !== $jetonAnonyme,
    'Un nouveau jeton CSRF doit être créé pour la session authentifiée.'
);

$cleDerniereActivite = constanteSession('CLE_DERNIERE_ACTIVITE');
$dureeInactivite = constanteSession('DUREE_INACTIVITE');
$_SESSION[$cleDerniereActivite] = time() - $dureeInactivite - 1;

verifierSession(!Session::estConnecte(), 'Une session inactive doit expirer.');
verifierSession(
    !Session::verifierCsrf($jetonConnecte),
    'Le jeton CSRF d’une session expirée doit être refusé.'
);

Session::connecter($utilisateur);
$cleCreation = constanteSession('CLE_CREATION');
$dureeMaximale = constanteSession('DUREE_MAXIMALE');
$_SESSION[$cleCreation] = time() - $dureeMaximale - 1;

verifierSession(!Session::estConnecte(), 'Une session trop ancienne doit expirer.');

Session::connecter($utilisateur);
$_SESSION['utilisateur']['role'] = strtolower(Role::ETUDIANT);

verifierSession(
    !Session::estConnecte(),
    'Un rôle de session non canonique doit être rejeté.'
);

Session::connecter($utilisateur);
$jetonAvantDeconnexion = Session::jetonCsrf();
Session::deconnecter();

verifierSession(!Session::estConnecte(), 'La déconnexion doit supprimer l’authentification.');
verifierSession(
    !Session::verifierCsrf($jetonAvantDeconnexion),
    'La déconnexion doit invalider le jeton CSRF.'
);

echo "Cycle de vie des sessions validé." . PHP_EOL;
