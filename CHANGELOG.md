# Changelog
All notable changes to this project will be documented in this file.

Ce changelog documente les correctifs de sécurité identifiés lors de la publication. Libriciel ne garantit pas l'exhaustivité des correctifs, notamment concernant les vulnérabilités découvertes ultérieurement ou présentes dans les dépendances transitives.

## [3.0.0] - XXXX-XX-XX

Version majeure : voir la section « Mise à jour depuis la version 2.x » du README. Prise en charge de l'API de
LsMessage 1.4.0.

### Évolutions
- [Technique] **PHP 8.4 minimum** (au lieu de 8.3), imposé par PHPUnit 13. #10
- [Technique] Mise à jour des dépendances de développement en dernière version majeure : PHPUnit 13.5, PHPStan 2.4,
ECS 13.3. #10
- [Technique] Image Docker de développement en PHP 8.6, CI sur PHP 8.4, 8.5 et 8.6. #10
- [Technique] La plateforme Composer est fixée à PHP 8.4.1 pour que le `composer.lock` reste installable sur la version
minimale. #10
- [Technique] Fichier compose renommé en `compose.dev.yaml` (les cibles `make` l'utilisent). #10
- [Technique] Mise à jour du composant CI `check-libriciel-standards` (3.3.1) et de l'image `sonar-scanner-cli`. #10
- [Technique] Mise à jour des dépendances : PHPUnit 13.5.4, ECS 13.3.27, sebastian/diff 9.0.2. #11
- [Technique] Mise à jour des images Docker : PHP 8.4.29, 8.5.14 et 8.6.1, Composer 2.11.4. #11
- Champ facultatif `service` à l'envoi (`new Sms(..., service: 'Convocations')`), transmis à `/send` et à `/send-bulk`
(celui du premier SMS pour un lot) et validé comme dans LsMessage. #12
- Messages sur plusieurs SMS : paramètre `maxSegments` de `Sms` (1 par défaut, jusqu'à `Sms::MAX_SMS_PER_MESSAGE`,
soit 10), à aligner sur le nombre de SMS par message autorisé pour la structure dans LsMessage. #12
- Nouvelles méthodes `statistics()`, `structureStatistics()`, `groupStatistics()`, `groupBalance()` et
`groupStructuresBalance()` pour les nouveaux endpoints de statistiques et de soldes (clés de structure et de groupe). #12
- `info()` documente les nouveaux champs de LsMessage 1.4.0 : destinations autorisées (`authorizedCountries`) et
longueur maximale d'un message (`messageLimit`). #12
- Nouvelle méthode `maxSmsPerMessage()` : plafond de SMS par message de la structure, lu dans `info()`, à passer à
`maxSegments` (1 face à une version de LsMessage antérieure à 1.4.0). #12
- Nouvelle méthode `SmsCounter::unicodeCharactersForSegments()` : capacité d'un message en Unicode. #12
- Nouvelles méthodes `LsMessageWrapper::countSegments()` et `Sms::countSegments()` : nombre de SMS facturés. #12
- Nouvelle classe `SmsCounter` (et `SmsAnalysis`) : décompte d'un message identique à celui de LsMessage. #12

### Modifications
- Le décompte suit celui de LsMessage 1.4.0 : `’`, `”` et `Œ` sont remplacés par `'`, `'` et `OE` ; les caractères de
la table d'extension GSM comptent double ; un caractère que les SMS ne savent pas transmettre (`…`, émoji…) fait
basculer le message en Unicode (70 caractères par SMS, 67 concaténé), et l'erreur le nomme. #12
- La limite d'un message est exprimée en SMS : « Le message ne doit pas dépasser 160 caractères, soit 1 SMS. ». #12
- `Sms::MAX_CHARACTERS_MESSAGE` est dépréciée au profit de `Sms::MAX_CHARACTERS_SINGLE_SMS`. #12

### Limitations connues
- Xdebug ne supporte pas encore PHP 8.6 : en 8.6, les tests tournent sans couverture de code. La couverture envoyée à
Sonar est celle de PHP 8.4. #10
- L'image PHP 8.6 n'embarque plus `mbstring` : le Dockerfile la compile. #10

## [2.0.2] - 2026-12-21

### Évolutions
- [Technique] Mise à jour des dépendances : PHPUnit 12.5.50, ECS 13.3.27, sebastian/diff 7.0.2. #11
- [Technique] Mise à jour des images Docker : PHP 8.3.38, 8.4.29 et 8.5.14, Composer 2.11.4. #11

## [2.0.1] - 2026-12-09

### Évolutions
- La plateforme Composer est fixée à PHP 8.3.0 pour que le `composer.lock` reste installable sur la version minimale.
- Mise à jour mineure des dépendances de développement : PHPUnit 12.5.48, PHPStan 2.4, ECS 13.3.25.
- Fichier compose renommé en `compose.dev.yaml` (les cibles `make` l'utilisent).
- Mise à jour du composant CI `check-libriciel-standards` (3.3.1) et de l'image `sonar-scanner-cli`.

## [2.0.0] - 2026-09-18

Version majeure : voir la section « Mise à jour depuis la version 1.x » du README pour les changements incompatibles.

### Evolutions socle technique
- Mise à jour de l'environnement : image Docker PHP 8.3, PHPUnit 12, PHPStan (niveau 10), ECS (PSR-12),
  CI sur PHP 8.3, 8.4 et 8.5.

### Evolutions
- Les exceptions `LsMessageException` conservent l'exception d'origine (`getPrevious()`), par exemple l'erreur réseau du
client HTTP.
- Typage complet de l'API publique (types natifs et annotations), exploitable par l'analyse statique des projets qui
utilisent la lib.

### Modifications
- Modernisation du code (syntaxe PHP 8, `declare(strict_types=1)`), sans changement de l'API publique.

### Corrections
- Un message de 160 caractères est désormais accepté (il était refusé alors que la limite annoncée est de 160).
- Une réponse de l'API qui n'est pas du JSON valide lève une `LsMessageException` (code 500) au lieu d'une `TypeError`.
- Un contenu de SMS mal encodé (UTF-8 invalide) lève une `LsMessageException` (code 400) au lieu d'envoyer une requête vide.
- Une URL ou une clé d'API se terminant par un retour à la ligne est désormais refusée.
- La barre finale de l'URL est supprimée : `https://exemple.fr/` n'aboutit plus à des appels du type `https://exemple.fr//api/v1/send`.

### Suppressions
- Suppression du champ `version` du `composer.json` : la version est désormais déterminée par les tags git.
- Suppression des cibles `make up`, `up-log`, `down`, `logs` et `ps`, inutiles pour une bibliothèque.

## [1.1.5] - 2025-10-08

### Evolutions
- Mise à jour de sécurité

### Modifications
- Calcul du nombre de caractères suite au correctif du prestataire.
- Modification des caractères remplacés suite au correctif du prestataire.

## [1.1.4] - 2025-09-17

### Evolutions
- Mise à jour de sécurité
- Mise en place de la constante "REMPLACEMENTS_CARACTERES" qui permet de connaître tous les caractères qui sont remplacés.

### Corrections
- Correction du calcul du nombre de caractères en fonction de l'encodage GSM.

### Suppressions
- Suppression de la validation du numéro de téléphone.

## [1.1.3] - 2025-08-20

### Evolutions
- Mise à jour de sécurité

### Corrections
- Correction du calcul du nombre de caractères en fonction de l'encodage GSM.

## [1.1.2] - 2025-01-07

### Evolutions
- Mise à jour de sécurité

### Modifications
- [Expéditeur] Modification des règles de validation. L’expéditeur doit être composé uniquement de caractères alphabétiques (lettres) ou alphanumériques (lettres et chiffres). Il ne doit contenir ni espaces ni caractères spéciaux.

## [1.1.1] - 2024-04-30

### Evolutions
- Mise à jour de sécurité
- Amélioration du message d'erreur quand le nombre de caractère du contenu du message est dépassé.
- Amélioration du message d'erreur quand le contenu du message est vide.
- Amélioration du message d'erreur quand l'expéditeur du message est vide.
- Amélioration du message d'erreur quand le nombre de caractère maximum de l'expéditeur est dépassé (max 11 caractères).
- Amélioration du message d'erreur quand le nombre de caractère minimum de l'expéditeur est dépassé (min 3 caractères).
- Amélioration du message d'erreur quand un caractère spécial est utilisé pour l'expéditeur.
- Ajout de la règle de validation concernant un nombre minimum de caractères pour l'expéditeur (min 3 caractères).

### Corrections
- Correction du nombre maximum de caractère autorisé pour le contenu du message par API (160 caractères)
- Correction du nombre minimum de caractère autorisé pour l'expéditeur du message par API et front (3 caractères)

### Suppressions
- Suppression de la règle de validation concernant l'obligation pour l'expéditeur de commercé par une lettre.

## [1.1.0] - 2023-07-24