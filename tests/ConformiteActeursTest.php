<?php

declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

use App\Contracts\ConvoqueReunionInterface;
use App\Contracts\PublieurValveInterface;
use App\Core\BaseDeDonnees;
use App\Core\Role;
use App\Models\Apparitaire;
use App\Models\Assistant;
use App\Models\Audio;
use App\Models\Doyen;
use App\Models\Enseignant;
use App\Models\Etudiant;
use App\Models\Fichier;
use App\Models\ViceDoyen;
use App\Repositories\CoursRepository;
use App\Repositories\ConvocationRepository;
use App\Repositories\UtilisateurRepository;
use App\Services\PolitiqueMessagerie;

function confirmer(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function doitEtreRefuse(callable $operation, string $message): void
{
    try {
        $operation();
    } catch (\DomainException) {
        return;
    }

    throw new RuntimeException($message);
}

$pdo = BaseDeDonnees::instance()->pdo();
$utilisateurs = new UtilisateurRepository($pdo);
$coursRepository = new CoursRepository($pdo);
$politique = new PolitiqueMessagerie($coursRepository);
$hash = password_hash('TestSolide@2026', PASSWORD_DEFAULT);

$etudiant = $utilisateurs->trouverParIdentifiant('etudiant@fasichat.test');
$enseignant = $utilisateurs->trouverParIdentifiant('enseignant@fasichat.test');
$assistant = $utilisateurs->trouverParIdentifiant('assistant@fasichat.test');
$etudiantAutrePromotion = $utilisateurs->trouverParIdentifiant('etudiant.l1@fasichat.test');
$doyen = $utilisateurs->trouverParIdentifiant('doyen@fasichat.test');
$viceDoyen = $utilisateurs->trouverParIdentifiant('vicedoyen@fasichat.test');
$apparitaire = $utilisateurs->trouverParIdentifiant('apparitaire@fasichat.test');
$rechercheCours = $pdo->prepare('SELECT id FROM cours WHERE code = :code');
$rechercheCours->execute(['code' => 'INFO-L2-WEB']);
$coursId = (int) $rechercheCours->fetchColumn();

confirmer($etudiant instanceof Etudiant, 'Le compte étudiant doit produire un Etudiant.');
confirmer($enseignant instanceof Enseignant, 'Le compte enseignant doit produire un Enseignant.');
confirmer($assistant instanceof Assistant, 'Le compte assistant doit produire un Assistant.');
confirmer(
    $etudiantAutrePromotion instanceof Etudiant,
    'Le compte étudiant d’une autre promotion doit être disponible.'
);
confirmer($doyen instanceof Doyen, 'Le compte doyen doit produire un Doyen.');
confirmer($viceDoyen instanceof ViceDoyen, 'Le compte vice-doyen doit produire un ViceDoyen.');
confirmer($apparitaire instanceof Apparitaire, 'Le compte apparitaire doit produire un Apparitaire.');

confirmer($assistant->peut('consulter_etudiants'), 'L’Assistant doit voir les étudiants.');
confirmer($assistant->peut('publier_message_cours'), 'L’Assistant doit publier sur le mur.');
confirmer($assistant->peut('envoyer_message_vocal'), 'L’Assistant doit envoyer des messages vocaux.');
confirmer(
    $assistant->peut('envoyer_message_prive_enseignant'),
    'L’Assistant doit pouvoir répondre aux enseignants de ses cours.'
);

confirmer($doyen instanceof ConvoqueReunionInterface, 'Le Doyen doit pouvoir convoquer.');
confirmer($viceDoyen instanceof ConvoqueReunionInterface, 'Le Vice-Doyen doit pouvoir convoquer.');
confirmer($doyen->peut('envoyer_message_vocal'), 'Le Doyen doit envoyer des messages vocaux.');
confirmer(
    $viceDoyen->peut('envoyer_message_vocal'),
    'Le Vice-Doyen doit envoyer des messages vocaux.'
);
confirmer(
    $doyen->rolesConvoquables() === [Role::ENSEIGNANT, Role::ASSISTANT],
    'Une convocation doit cibler Enseignants et Assistants.'
);

confirmer(!$doyen instanceof PublieurValveInterface, 'Le Doyen ne doit pas gérer le Valve.');
confirmer(!$viceDoyen instanceof PublieurValveInterface, 'Le Vice-Doyen ne doit pas gérer le Valve.');
confirmer($apparitaire instanceof PublieurValveInterface, 'L’Apparitaire doit gérer le Valve.');
confirmer(!$apparitaire->peut('envoyer_message'), 'L’Apparitaire ne doit pas converser.');

$autreEtudiant = new Etudiant(
    1001,
    'ET-AUTRE',
    'ETUDIANT',
    'Autre',
    'autre.etudiant@example.test',
    $hash,
    $etudiant->getPromotionId()
);
$autreEnseignant = new Enseignant(
    1002,
    'ENS-AUTRE',
    'ENSEIGNANT',
    'Autre',
    'autre.enseignant@example.test',
    $hash
);
$assistantSansCoursCommun = new Assistant(
    1003,
    'ASS-AUTRE',
    'ASSISTANT',
    'Autre',
    'autre.assistant@example.test',
    $hash
);

$politique->autoriserMessagePrive($etudiant, $autreEtudiant);
$politique->autoriserMessagePrive($enseignant, $autreEnseignant);
$politique->autoriserMessagePrive($enseignant, $assistant);
$politique->autoriserMessagePrive($assistant, $enseignant);
$politique->autoriserMessagePrive($doyen, $viceDoyen);
$politique->autoriserMessagePrive($viceDoyen, $doyen);

doitEtreRefuse(
    fn () => $politique->autoriserMessagePrive($etudiant, $enseignant),
    'Un étudiant ne doit pas écrire en privé à un enseignant.'
);
doitEtreRefuse(
    fn () => $politique->autoriserMessagePrive($enseignant, $assistantSansCoursCommun),
    'Un enseignant ne doit écrire qu’aux assistants de ses cours.'
);
doitEtreRefuse(
    fn () => $politique->autoriserMessagePrive($apparitaire, $etudiant),
    'L’Apparitaire ne doit participer à aucune conversation.'
);

$politique->autoriserPublicationCours($etudiant, $coursId);
$politique->autoriserPublicationCours($enseignant, $coursId);
$politique->autoriserPublicationCours($assistant, $coursId);
doitEtreRefuse(
    fn () => $politique->autoriserPublicationCours($apparitaire, $coursId),
    'L’Apparitaire ne doit pas publier sur le mur pédagogique.'
);

confirmer(
    count($coursRepository->listerEtudiants($coursId)) >= 1,
    'Un intervenant doit pouvoir obtenir les étudiants de son cours.'
);
confirmer(
    $coursRepository->promotionIdPourCours($coursId) === $etudiant->getPromotionId(),
    'Le cours doit exposer la promotion qui contrôle son accès.'
);
confirmer(
    $coursRepository->listerPourEtudiant((int) $etudiantAutrePromotion->getId()) === [],
    'Un étudiant ne doit pas voir les cours d’une autre promotion.'
);
confirmer(
    count(array_filter(
        $coursRepository->listerEtudiants($coursId),
        static fn (array $inscrit): bool =>
            (int) $inscrit['id'] === (int) $etudiantAutrePromotion->getId()
    )) === 0,
    'Un intervenant ne doit pas voir les étudiants d’une autre promotion.'
);
confirmer(
    is_array((new ConvocationRepository($pdo))->listerPourUtilisateur(
        (int) $enseignant->getId()
    )),
    'Les convocations doivent être filtrables selon le rôle du destinataire.'
);
confirmer(
    $viceDoyen->peut('affecter_enseignant_cours'),
    'Le Vice-Doyen doit porter le droit d’affectation.'
);
confirmer(
    count(array_filter(
        $utilisateurs->listerIntervenantsPourMessagerie(
            (int) $enseignant->getId(),
            Role::ENSEIGNANT
        ),
        static fn ($intervenant): bool =>
            $intervenant->getId() === $assistant->getId()
    )) === 1,
    'L’enseignant doit voir les assistants affectés à ses cours.'
);
confirmer(
    count(array_filter(
        $utilisateurs->listerIntervenantsPourMessagerie(
            (int) $assistant->getId(),
            Role::ASSISTANT
        ),
        static fn ($intervenant): bool =>
            $intervenant->getId() === $enseignant->getId()
    )) === 1,
    'L’Assistant doit voir les enseignants de ses cours.'
);

$audio = Fichier::creer(
    null,
    (int) $etudiant->getId(),
    'message.webm',
    'storage/uploads/message.webm',
    'audio/webm',
    2048
);
confirmer($audio instanceof Audio, 'Un message vocal doit produire un fichier Audio.');

echo "Conformité des acteurs validée." . PHP_EOL;
