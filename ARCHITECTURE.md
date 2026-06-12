# Architecture POO de FasiChat Classroom

## 1. Arborescence

```text
FasiChatClassRoom/
|-- app/
|   |-- Contracts/          Interfaces de capacités
|   |-- Controllers/        Contrôleurs HTTP
|   |-- Core/               Autoload, PDO et rôles
|   |-- Factories/          Construction polymorphique
|   |-- Models/             Entités métier
|   |-- Repositories/       Accès SQL préparé
|   |-- Services/           Cas d'utilisation
|   `-- Views/              Vues PHP protégées
|-- assets/                 CSS et JavaScript existants
|-- config/db.php           Configuration par variables d'environnement
|-- database/schema.sql     Schéma MySQL de référence
|-- storage/uploads/        Fichiers téléversés
|-- bootstrap.php           Initialisation de l'application
|-- index.php               Contrôleur frontal
`-- router.php              Routeur sécurisé du serveur PHP intégré
```

## 2. UML textuel

```text
AuthentifiableInterface <|.. Utilisateur
Utilisateur <|-- Etudiant
Utilisateur <|-- Enseignant
Enseignant <|-- Assistant
Utilisateur <|-- AutoriteAcademique
AutoriteAcademique <|-- Doyen
AutoriteAcademique <|-- ViceDoyen
Utilisateur <|-- Apparitaire

ConvoqueReunionInterface <|.. AutoriteAcademique
PublieurValveInterface <|.. Apparitaire

Message <|-- MessagePrive
Message <|-- MessagePublic
MessagePublic <|-- Convocation
MessagePublic <|-- AnnonceValve
MurPedagogique "1" o-- "0..*" MessagePublic

Fichier <|-- Image
Fichier <|-- Video
Fichier <|-- Audio
Fichier <|-- Document

Promotion "1" -- "0..*" Etudiant
Promotion "1" -- "0..*" Cours
Enseignant "0..*" -- "0..*" Cours : enseignant_cours
Utilisateur "1" -- "0..*" Message : auteur
Valve "1" o-- "0..*" AnnonceValve
```

`AutoriteAcademique` contient toutes les règles partagées entre le Doyen et le
Vice-Doyen: convocation, publication au Valve, gestion des cours et promotions.
Les deux classes ne redéfinissent que leur rôle et leurs permissions propres.

## 3. Classes, attributs et méthodes

### Utilisateurs

- `Utilisateur` (abstraite): `id`, `matricule`, `nom`, `prenom`, `email`,
  `motDePasseHash`, `actif`, `dateCreation`. Méthodes d'encapsulation,
  `verifierMotDePasse()`, `changerMotDePasse()`, `permissions()`, `peut()`,
  `versSession()`, `getRole()` et `getRouteTableauDeBord()` abstraites.
- `Etudiant`: `promotionId`; `rejoindrePromotion()`, permissions de cours.
- `Enseignant`: `grade`; permissions de publication pédagogique.
- `Assistant`: spécialise `Enseignant`, rôle et permissions réduites.
- `AutoriteAcademique` (abstraite): implémente uniquement les capacités communes
  du Doyen et du Vice-Doyen, notamment les convocations.
- `Doyen`: administration complète et gestion des utilisateurs.
- `ViceDoyen`: administration académique et messagerie confidentielle.
- `Apparitaire`: seul rôle autorisé à publier, modifier et supprimer les annonces.

### Communication

- `Message` (abstraite): `id`, `auteurId`, `contenu`, `fichierId`,
  `dateCreation`; `getType()` et `estVisiblePar()` sont polymorphes.
- `MessagePrive`: `destinataireId`; visible seulement par les deux membres.
- `MessagePublic`: `coursId`, `promotionId`; visible selon la promotion.
- `Convocation`: `objet`, `dateReunion`, `lieu`, `rolesDestinataires`, `statut`.
- `AnnonceValve`: `titre`, `categorie`, `dateExpiration`, `active`.
- `Valve`: collection d'annonces; `annoncesActives()`, `filtrerParCategorie()`.
- `MurPedagogique`: encapsule l’autorisation, la publication et la consultation
  des messages publics d’un cours.

### Académique et fichiers

- `Cours`: `id`, `code`, `intitule`, `promotionId`, `enseignantIds`.
- `Promotion`: `id`, `nom`, `niveau`, `anneeAcademique`.
- `Session`: connexion, déconnexion, rôle courant, autorisation et jeton CSRF.
- `BaseDeDonnees`: connexion PDO unique, paresseuse, options sécurisées et
  transactions avec rollback.
- `Fichier` (abstraite): métadonnées, limite de 20 Mo et fabrique `creer()`.
- `Image`, `Video`, `Audio`, `Document`: valident chacun leur liste de types MIME.
- `CompressionMediaService`: redimensionne et réencode les images avec GD et
  transcode les vidéos avec FFmpeg avant stockage.
- `StockageFichierService`: contrôle le MIME réel, impose 20 Mo avant et après
  compression, choisit une extension sûre et persiste les métadonnées.

## 4. Règles exactes des acteurs

- Un `Etudiant` publie seulement dans les cours de sa promotion et échange en
  privé seulement avec un autre étudiant.
- Un `Enseignant` publie et consulte les étudiants uniquement dans les cours
  auxquels il est affecté. Ses conversations privées ciblent des enseignants.
- Un `Assistant` hérite de la consultation des étudiants et de la publication
  sur le mur. Il reçoit les convocations, sans obtenir de droit privé non prévu.
- Le `Doyen` et le `ViceDoyen` utilisent la même implémentation de convocation.
  Les convocations ciblent obligatoirement tous les rôles `ENSEIGNANT` et
  `ASSISTANT`.
- La messagerie privée administrative autorise uniquement le couple
  Doyen/Vice-Doyen.
- Seul le `ViceDoyen` peut affecter un Enseignant ou un Assistant à un cours.
- L’`Apparitaire` ne peut utiliser aucune conversation. Il est le seul à pouvoir
  créer, modifier et supprimer une annonce du Valve.

## 5. Encapsulation, héritage et polymorphisme

Les attributs métier sont `private` ou `protected` et ne sont modifiés qu'avec
des méthodes validantes. Le routeur manipule un `Utilisateur` sans connaître sa
classe concrète. `getRole()`, `permissions()`, `estVisiblePar()` et
`getCategorie()` produisent un comportement différent selon l'objet réel.

`UtilisateurFactory` lit le discriminateur `roles.nom` et retourne
automatiquement un `Etudiant`, `Assistant`, `Doyen`, etc.

## 6. PDO et authentification

- Requêtes préparées pour toute donnée utilisateur.
- Toutes les lectures et écritures des repositories passent par `PDO::prepare()`
  puis `execute()`, y compris lorsqu’aucun paramètre n’est nécessaire.
- `PDO::ATTR_EMULATE_PREPARES = false`.
- Exceptions PDO masquées à l'utilisateur et envoyées au journal PHP.
- Mots de passe avec `password_hash()` et `password_verify()`.
- Régénération de l'identifiant de session après connexion.
- Rotation du jeton CSRF lors de la connexion.
- Expiration après 30 minutes d'inactivité et après 12 heures au maximum.
- Cookies `HttpOnly`, `SameSite=Lax` et `Secure` sous HTTPS.
- Actions d'écriture et déconnexion protégées par jeton CSRF.
- Le rôle n'est jamais accepté depuis le formulaire: il vient de MySQL.
- `Validateur` centralise les textes obligatoires, longueurs maximales,
  identifiants positifs, listes de choix et formats de date.
- Toutes les valeurs dynamiques des vues sont échappées avec
  `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.

Exemple de création d'un hash:

```bash
php -r "echo password_hash('MotDePasseSolide', PASSWORD_DEFAULT), PHP_EOL;"
```

## 7. Contrôleurs et routes

| Route | Contrôleur | Rôle |
|---|---|---|
| `?route=login` | `AuthController::formulaire` | Public |
| `?route=inscription` | `InscriptionController::formulaire` | Public |
| `?route=inscription.creer` | `InscriptionController::inscrire` | Public, POST |
| `?route=connexion` | `AuthController::connecter` | Public, POST |
| `?route=deconnexion` | `AuthController::deconnecter` | Connecté, POST |
| `?route=dashboard` | `DashboardController::index` | Selon session |
| `?route=message.envoyer` | `MessageController::envoyer` | Connecté, POST |
| `?route=message.mur` | `MessageController::murCours` | Membre du cours |
| `?route=message.prives` | `MessageController::conversationPrivee` | Couple de rôles autorisé |
| `?route=convocation.creer` | `ConvocationController::creer` | Doyen/Vice-Doyen |
| `?route=valve` | `ValveController::index` | Connecté |
| `?route=valve.publier` | `ValveController::publier` | Apparitaire |
| `?route=valve.modifier` | `ValveController::modifier` | Apparitaire |
| `?route=valve.supprimer` | `ValveController::supprimer` | Apparitaire |
| `?route=cours.etudiants` | `CoursController::etudiants` | Enseignant/Assistant affecté |
| `?route=cours.affecter` | `CoursController::affecterEnseignant` | Vice-Doyen |
| `?route=fichier.televerser` | `FichierController::televerser` | Connecté, POST |

## 8. Vues de l'application

| Vue | Responsabilité |
|---|---|
| `app/Views/auth/login.php` | Formulaire de connexion |
| `app/Views/auth/inscription.php` | Inscription publique des étudiants |
| `app/Views/dashboards/etudiant.php` | Vue de `Etudiant` |
| `app/Views/dashboards/enseignant.php` | Vue commune de `Enseignant` et `Assistant` |
| `app/Views/dashboards/doyen.php` | Vue de `Doyen` |
| `app/Views/dashboards/vice-doyen.php` | Vue de `ViceDoyen` |
| `app/Views/valve.php` | Vue de l’Apparitaire et du Valve en lecture |

Toutes les pages passent par `index.php`. Les vues PHP protégées ne sont chargées
qu’après contrôle de la session et du rôle.

La messagerie privée autorise les échanges entre enseignants. Un enseignant et
un assistant peuvent également échanger lorsqu’ils sont affectés à au moins un
cours commun.

## 9. Installation

1. Définir au besoin `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`.
2. Installer le schéma et les six comptes de démonstration:

```bash
php database/install.php
```

Le mot de passe temporaire est `FasiChat@2026`. Il peut être remplacé lors de
l'installation:

```bash
php database/install.php "UnAutreMotDePasseSolide"
```

3. Lancer depuis la racine:

```bash
php -S localhost:8000
```

Pour appliquer également le blocage des répertoires internes avec le serveur
intégré:

```bash
php -S localhost:8000 router.php
```

4. Ouvrir `http://localhost:8000/index.php?route=login`.

Sous Apache, `.htaccess` bloque les répertoires internes et l’indexation. En
production, la configuration du serveur doit également désactiver l’affichage des
erreurs PHP et imposer HTTPS.
