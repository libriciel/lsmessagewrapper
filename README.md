# lsMessageWrapper

Wrapper PHP de l'API LsMessage. La lib vérifie aussi la validité du contenu des SMS avant l'envoi.

### Prérequis

- PHP 8.4 ou supérieur, avec les extensions `json` et `mbstring`
- Un client HTTP [PSR-18](https://www.php-fig.org/psr/psr-18/) et une fabrique de requêtes
[PSR-17](https://www.php-fig.org/psr/psr-17/)

### Installation

```bash
composer require libriciel/ls-message-wrapper
```

### Mise à jour depuis la version 2.x

```bash
composer require libriciel/ls-message-wrapper:^3.0
```

La version 3.0 relève le minimum à **PHP 8.4** (la lib est testée sur PHP 8.4, 8.5 et 8.6) et prend en charge l'API
de LsMessage 1.4.0. Les nouveautés (champ `service`, messages sur plusieurs SMS, statistiques) sont facultatives :
aucune modification de code n'est nécessaire. Seuls changent le décompte des caractères, aligné sur celui de LsMessage
1.4.0, et le texte de l'erreur d'un message trop long. Les projets restés en PHP 8.3 continuent d'utiliser la 2.x.

### Mise à jour depuis la version 1.x

```bash
composer require libriciel/ls-message-wrapper:^2.0
```

La version 2.0 introduit des changements incompatibles :

- **PHP 8.3 minimum** (au lieu de 7.4). La lib est testée sur PHP 8.3, 8.4 et 8.5.
- **URL en `https://` uniquement** : `setUrl()` refuse désormais les URL en `http://`, pour que la clé d'API ne
transite jamais en clair. Avant de mettre à jour, vérifier qu'aucune URL LsMessage enregistrée n'utilise `http://`.
- **La classe `Sms` est `final`** et ne peut plus être étendue.
- **`Sms::jsonSerialize()`** déclare le type de retour `array`.

En dehors de ces points, l'API publique est inchangée : aucune autre modification n'est nécessaire, sauf pour un projet
qui étendait `Sms`.

## Utilisation

### Initialisation

Dans un projet Symfony, le plus simple est de déclarer `LsMessageWrapper` comme sérvice et de l'injécter.
Sinon, par exemple avec Guzzle :

```php
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Libriciel\LsMessageWrapper\LsMessageWrapper;

$lsMessage = new LsMessageWrapper(new Client(), new HttpFactory());
$lsMessage->setUrl('https://lsmessageurl.fr');
$lsMessage->setApiKey('structure_api_key');
```

#### Envoi d'un SMS

```php
use Libriciel\LsMessageWrapper\Sms;

// nom, numéro de téléphone, contenu, expéditeur
$sms = new Sms('seance idelibre', '0601020304', 'Vous avez reçu une notification', 'libriciel');
$result = $lsMessage->sendOne($sms);
```

Le constructeur de `Sms` vérifie les données et lève une `LsMessageException` (code 400) si :

- le nom est vide ou fait 255 caractères ou plus ;
- le contenu est vide ou dépasse le nombre de SMS autorisé (`maxSegments`, 1 par défaut, soit 160 caractères GSM) ;
- l'éxpediteur ne fait pas entre 3 et 11 caractères alphanumériques (sans espace ni caractère spécial) ;
- le service, s'il est fourni, contient autre chose que des lettres, espaces, apostrophes ou traits d'union, ou dépasse
255 caractères.

#### Service et messages longs (LsMessage 1.4.0 et plus)

```php
$sms = new Sms(
    'seance idelibre',
    '0601020304',
    'Vous avez reçu une notification',
    'libriciel',
    service: 'Convocations', // facultatif : créé sous le produit de la clé d'API au premier envoi
    maxSegments: 3,          // nombre de SMS par message autorisé pour la structure dans LsMessage (1 à 10)
);
```

Le plafond de la structure se lit dans LsMessage (1.4.0 et plus) avec `maxSmsPerMessage()` ; face à une version
antérieure, la méthode renvoie 1 :

```php
$sms = new Sms('seance idelibre', '0601020304', $texte, 'libriciel', maxSegments: $lsMessage->maxSmsPerMessage());
```

Sans `maxSegments`, un message est limité à un SMS (160 caractères), comme dans les versions précédentes. LsMessage
refuse en 400 un message qui dépasse le plafond de la structure.

#### Envoi de SMS par lots

```php
$smsArray = [
    new Sms('seance idelibre', '0601020304', 'Vous avez reçu une notification', 'libriciel'),
    new Sms('seance idelibre', '0601020305', 'Vous avez reçu une notification', 'libriciel'),
];
$result = $lsMessage->sendMultiple($smsArray);
```

Le nom, l'expéditeur et le service du premier SMS sont utilisés pour tout le lot. LsMessage refuse le lot entier si un
seul message ou numéro est invalide.

### Informations du compte

```php
$info = $lsMessage->info();
```

Depuis LsMessage 1.4.0, la réponse donne, en plus du nom (`name`) et du solde (`balance`) de la structure :

- `authorizedCountries` : les destinations autorisées (`code`, `dialCode`, `label`), par exemple
`['code' => 'RE', 'dialCode' => 262, 'label' => 'La Réunion']` ;
- `messageLimit` : la longueur maximale d'un message, en SMS (`maxSms`) et en caractères, dans l'alphabet GSM
(`maxCharacters`) et en Unicode (`maxCharactersUnicode`).

### Statistiques et soldes (LsMessage 1.4.0 et plus)

Chaque méthode exige la permission correspondante sur la clé d'API ; sinon LsMessage répond 403.

```php
// Clé de structure
$lsMessage->statistics('2026-01', '2026-06');                  // produit de la clé (statistics:read:product)
$lsMessage->structureStatistics(origin: 'p:idelibre');         // toute la structure (statistics:read:structure)

// Clé de groupe
$lsMessage->groupStatistics('2026-01', null, [$structureId]);  // group:statistics:read
$lsMessage->groupBalance();                                    // group:balance:read
$lsMessage->groupStructuresBalance();                          // group:structures:balance:read
```

Les périodes sont au format `AAAA-MM`. L'origine vaut `manual`, `api` ou `p:<produit>`.

### Comptage de caractères

Le décompte est celui de LsMessage. Certains caractères sont remplacés avant l'envoi (voir
`Sms::REMPLACEMENTS_CARACTERES`), ceux de la table d'extension GSM comptent double (`€`, retour à la ligne), et un
caractère que les SMS ne savent pas transmettre (`…`, émoji…) fait passer le message en Unicode (70 caractères par SMS) :

```php
LsMessageWrapper::countGsmCharacters('Salut €'); // 8
LsMessageWrapper::countSegments(str_repeat('a', 161)); // 2
```

### Gestion des erreurs

Toutes les erreurs sont levées sous forme de `LsMessageException`. Son code vaut :

- le statut HTTP renvoyé par l'API en cas d'erreur de celle-ci ;
- 400 si les données fournies sont invalides ;
- 401 si la clé d'API est inconnue ou expirée, 403 s'il lui manque la permission de la route ;
- 500 si la réponse de l'API n'est pas un JSON valide.

```php
use Libriciel\LsMessageWrapper\LsMessageException;

try {
    $lsMessage->sendOne($sms);
} catch (LsMessageException $e) {
    // $e->getMessage(), $e->getCode(), $e->getPrevious()
}
```

## Développement

L'environnement de développement tourne dans Docker (PHP 8.6 par défaut, modifiable avec la variable `PHP_VERSION`,
par exemple `PHP_VERSION=8.4 make build`) :

| Commande | Rôle |
|---|---|
| `make build` | Construit l'image |
| `make composer-install` | Installe les dépendances |
| `make test` | Lance les tests (PHPUnit) |
| `make phpstan` | Analyse statique (PHPStan, niveau 10) |
| `make ecs` | Vérifie le style de code (ECS, PSR-12) |
| `make ecs-fix` | Corrige le style de code |
| `make shell` | Ouvre un terminal dans le conteneur |

La CI exècute les tests sur PHP 8.4, 8.5 et 8.6. Xdebug ne supportant pas encore PHP 8.6, la couverture de code
n'est mesurée qu'en 8.4 et 8.5.
