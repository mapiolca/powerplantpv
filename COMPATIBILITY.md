# Compatibility

Copyright (C) 2026  Pierre Ardoin <developpeur@lesmetiersdubatiment.fr>

## Version minimum

Dolibarr v20.0.

## Traductions et courriels de tickets (1.12.4)

Pour les tickets portant le champ Centrale, le déclencheur de priorité 40 prépare les libellés en mémoire avant `TicketEmail` (priorité 50). Il écoute `TICKET_CREATE` et `TICKET_ASSIGNED`. Les codes sans traduction conservent leur libellé personnalisé. La liaison avec la centrale reste gérée à la priorité 99. Dolibarr conserve la gestion des envois.

Contrôle local sous PHP 8.4.22 avec les sources de Dolibarr 20.0.0 à 24.0.0 et 25.0.0-alpha (`97f54083`), aux révisions fixées par la matrice de tests. Les tests utilisent les catalogues natifs. La simulation du courriel d’attribution utilise le gestionnaire de déclencheurs et le code de composition natifs, avec des objets de test et sans transport SMTP. Elle couvre l’attribution sur les six révisions et l’attribution à la création à partir de la v21. Les révisions 21.0.0 et 22.0.0 génèrent deux messages identiques à la création, avant comme après correction.

L’aide du masque de numérotation utilise les codes de date intégrés à `GenericMaskCodes` sur les v20 et v21 et la clé distincte `GenericMaskCodes1` à partir de la v22.

## Tarif de rachat (1.12.3)

Le module conserve le champ de type `price` et la colonne `double`. Seul le rendu en saisie utilise le type natif `real` pour éviter la troncature par `MAIN_MAX_DECIMALS_SHOWN`. La précision de stockage reste celle de la colonne existante.

## Contacts et signatures (1.12.2)

Dolibarr 20 à 25 fournit `Fichinter::add_contact()` et `liste_contact()`. Le type `INTERVENING` est inactif dans le dictionnaire initial de la 24.0.4. Le module respecte le paramétrage existant. Si le type attendu est indisponible, l’opération native sur l’intervention continue avec un avertissement dans le journal. L’enregistrement et la signature du rapport signalent l’échec d’affectation.

## Libellés sous les références (1.12.1)

Les listes des centrales et des maintenances conservent leur présentation en v20 à v23.
Le thème Eldy fournit `small opacitymedium` en 24.0.0 et 24.0.1, puis `spantitle` à partir de 24.0.2
(`htdocs/theme/eldy/global.inc.php`). Le rendu suit la liste des projets de la v25.0.0-beta
(`htdocs/projet/list.php`, révision `f59f84743ed6`). Vérification des sources le 14 décembre 2026.
Pour retrouver le filtre et le tri du libellé, afficher la colonne « Libellé » dans la liste des centrales.

## Version 1.5.0 — attestations

Le classement utilise les codes du dictionnaire photovoltaïque existant du module. Il ne dépend d'aucune nouvelle
API core et conserve la résolution native des produits et le périmètre `getEntity('product')`.
Les conversions W/VA vers kW/kVA, zéro valide et refus des totaux incomplets restent inchangés.
Les valeurs par défaut de tiers et de projet utilisent les contrôles natifs d'accès et les liaisons existantes de
la centrale. Elles restent soumises aux droits de lecture, aux entités et à l'unicité du projet accessible.
Voir la [matrice de validation et ses limites](docs/release/v1.5.0-attestations-validation.md).

## Version 1.5.0 — projets

La vue d’ensemble utilise les hooks natifs `llxHeader`, `completeListOfReferent`, `printOverviewProfit` et
`printOverviewDetail`, présents dans les sources v20–v25 examinées. Les actions devis sont traitées avant toute
sortie HTML, avec les méthodes natives `Project::update_element()` / `remove_element()` et une redirection.
Sur les sources v20–v24 examinées, les anciens liens de retrait sans token sont complétés côté interface lorsque
JavaScript est actif ; le serveur refuse tout token absent ou invalide. Aucune protection core n’est désactivée.

Les liaisons multiples, les bannières réciproques et les totaux techniques signés des projets utilisent les objets,
liens, champs complémentaires et hooks natifs disponibles à partir de v20. Les unités sont présentées par les
métadonnées CSS natives, sans dépendance au hook plus récent `showOutputExtraField`.
Voir la [matrice de validation et ses limites](docs/release/v1.5.0-projects-validation.md).

## Multicompany

- Les centrales utilisent la colonne `entity` et suivent le périmètre natif `getEntity('powerplant')`.
- La référence d'une centrale est unique dans le périmètre d'entités partagées par Multicompany, mais peut être réutilisée dans deux entités non partagées.
- La numérotation des centrales expose le partage Multicompany `powerplantnumber`; le contrôle de séquence utilise l'union de `getEntity('powerplant')` et `getEntity('powerplantnumber')`.
- Les lignes de composition matérielle sont rattachées à l'entité propriétaire de la centrale.
- Les numéros de série importés utilisent `llx_powerplantpv_serialnumber.entity` et sont rattachés à la centrale, à la ligne de composition, au produit et à la catégorie PV.
- Les sources PV Free importées utilisent `llx_powerplantpv_product_datasource.entity` et restent rattachées au produit Dolibarr enrichi.
- Les sources CSV/XLSX importées utilisent aussi `llx_powerplantpv_product_datasource.entity` et restent rattachées au produit Dolibarr enrichi.
- Les attestations utilisent la colonne `entity` et suivent le périmètre natif `getEntity('attestation')`.
- La numérotation des attestations expose le partage Multicompany `attestationnumber`; le contrôle de séquence utilise l'union de `getEntity('attestation')` et `getEntity('attestationnumber')`.
- Les fichiers d'attestation utilisent le répertoire documentaire de l'entité propriétaire via `getMultidirOutput()` avec fallback sur `multidir_output[$object->entity]`.
- Le dictionnaire photovoltaïque `c_powerplantpv_categorypv` reste déclaré comme dictionnaire Multicompany personnalisable par entité.
- Les dictionnaires maintenance `c_powerplantpv_intervention_nature`, `c_powerplantpv_maintenance_service` et `c_powerplantpv_index_type` portent `entity` et sont déclarés comme dictionnaires Multicompany personnalisables par entité.
- Le dictionnaire historique `c_powerplantpv_report_section` porte toujours `entity`, mais il n'est plus exposé comme dictionnaire d'administration actif depuis le moteur de modèles de rapports.
- Les modèles de rapports, sections, champs, options de champs et mappings prestations -> sections portent `entity` et sont administrés séparément par entité.
- Les liaisons maintenance stockent uniquement des clés `fk_*` vers les prestations, modèles et sections ; les libellés restent dans les tables sources.

## Fonctionnalités avec compatibilité limitée

| Fonctionnalité | Version requise | Raison | Impact si version inférieure |
|---|---:|---|---|
| Ligne `Centrale` dans `categories/index.php` | v23.0 | La page globale des catégories v23 parcourt `Categorie::$MAP_ID` et tient compte du hook `constructCategory`. | En v20-v22, les catégories restent utilisables sur la fiche centrale, mais la ligne n'apparaît pas dans l'index global natif. |
| Import et export XLSX des numéros de série | v20.0 + PhpSpreadsheet disponible | L'analyse et la génération XLSX utilisent la bibliothèque PhpSpreadsheet livrée par Dolibarr. | Si PhpSpreadsheet est absent ou non chargeable, l'import CSV et l'export CSV restent disponibles et l'onglet Compatibilité indique l'indisponibilité XLSX. |
| Connecteur PV Free | v20.0 + accès HTTPS sortant | Les appels passent par `getURLContent()` et ne sont déclenchés que par action utilisateur. | Si PV Free est désactivé ou inaccessible, aucun appel automatique n'est fait et l'import reste indisponible. |
| Import XLSX des caractéristiques produit | v20.0 + lecteur XLSX disponible | L'analyse XLSX utilise d'abord une lecture ZIP/XML native, puis PhpSpreadsheet si disponible. | Si aucun lecteur XLSX n'est disponible, l'import CSV reste disponible et l'onglet Compatibilité indique l'indisponibilité XLSX. |
| Socle données maintenance | v20.0 | Dictionnaires, droits et extrafields utilisent les APIs Dolibarr disponibles en v20. | Le socle, l'onglet Rapport, le PDF dynamique et l'avancement automatique sont disponibles. |
| Onglet Maintenance centrale et moteur d'échéances | v20.0 | Le calcul s'appuie sur les liens natifs `element_element`, les contrats validés, les lignes de contrat ouvertes, les extrafields de période et les interventions Dolibarr v20. | La prochaine période initiale doit être configurée sur le contrat ; après couverture, l'avancement automatique applique la récurrence configurée. |
| Moteur de modèles de rapports | v20.0 | Les classes métier, tables normalisées et pages d'administration utilisent les APIs Dolibarr disponibles en v20 et PHP 8.0. | L'administration des modèles, l'onglet Rapport et la génération PDF dynamique sont disponibles. |
| Attestations PowerPlantPV | v20.0 | L'objet, les listes, les documents, les triggers, les notifications et les réglages utilisent les APIs Dolibarr disponibles en v20. | La fonctionnalité est masquée si le module est désactivé ou si les droits dédiés sont absents. |
| Modèles PDF d'attestation | v20.0 | Les modèles héritent du générateur PDF Dolibarr et écrivent dans le répertoire documentaire Multicompany de l'objet. | Les modèles V1 restent des squelettes fonctionnels à valider métier avant usage contractuel. |
| Signature en ligne d'attestation | v20.0 + `hash_file()` disponible | La signature utilise en priorité le schéma natif Dolibarr `source/ref/securekey` via `/public/onlinesign/newonlinesign.php` lorsque le core supporte explicitement `powerplantpv_attestation`. Sinon, le module fournit une page publique alternative reproduisant le flux natif. | Si `hash_file()` est indisponible ou si la page alternative du module est absente, l'onglet Compatibilité signale l'indisponibilité de la signature en ligne et aucun lien n'est affiché. |

## Fonctionnalités avec rétrocompatibilité

| Fonctionnalité | Version native | Rétrocompatibilité | Fichier |
|---|---:|---|---|
| Sélection des catégories dans une fiche objet | v23.0 | Fallback local vers `select_all_categories()` + `multiselectarray()` quand `Form::selectCategories()` est absent. | `lib/powerplantpv_powerplant.lib.php` |
| Liaison multi-projets | v20.0 | Utilise `llx_element_element`; l'ancien `fk_project` est conservé en base et migré en lien objet à l'activation. | `core/modules/modPowerPlantPV.class.php` |
| Import CSV des numéros de série | v20.0 | Lecture CSV dédiée au module avec `fgetcsv()` et validation métier PowerPlantPV. | `lib/powerplantpv_serialnumber.lib.php` |
| Import CSV des caractéristiques produit | v20.0 | Lecture CSV dédiée au module avec détection de séparateur et mapping d'alias FR/EN. | `class/powerplantpvfileimport.class.php` |

## Dictionnaire consommation / raccordement — révision 1.6.1

Le dictionnaire `c_powerplantpv_connection_type` est un référentiel transversal commun aux entités, comme les types natifs globaux. Les objets métier conservent leurs droits, partages et filtres d’entité. Le descripteur et l’éditeur natif des dictionnaires portent l’administration ; aucun écran parallèle ni fichier core modifié.

Les valeurs sont liées au `code` stable du dictionnaire, sans conversion des colonnes varchar historiques en identifiants numériques. Le type natif `sellist` et sa clé texte sont présents dans les sources officielles v20.0.0 examinées. La préparation des métadonnées par `formObjectOptions` conserve le choix désactivé existant sur les fiches ; les hooks de métadonnées conservent un retour neutre et laissent le rendu aux composants natifs. L’absence de ce hook en v20 ne déclenche aucun appel à une API absente.

Validation locale : PHP 8.4.22, sources Dolibarr 25 alpha en cache, objets/helpers natifs et adaptateur SQLite. Les versions 20–24 restent à exécuter ; aucune compatibilité d’instance complète ni validation de l’installateur n’est déduite de la lecture des sources.

Dynamic LMDB Lead dictionary choices require Dolibarr 24+ and its native `completeFetchNameOptionalsLabel` hook. The module adapts only its own dictionary-bound definition to a native plain select in memory, matching LMDB Lead's accepted types. On Dolibarr 20–23 the existing lead select remains intact; the dynamic capability is reported unavailable in Compatibility. In the initial v20 core, filtered sellists produce an invalid `AND` without `WHERE`; the module uses the native unfiltered sellist definition there and prepares active card choices before rendering. Other supported versions keep the native USF filter.

## Compléments de centrale depuis un rapport de maintenance — validation de la branche 1.11

| Dolibarr | Contrôle exécuté |
|---|---|
| 20.0 | Tests locaux des compléments, des mesures et de la génération PDF avec les sources natives. Recette web MariaDB non exécutée. |
| 21.0 | Non exécuté. |
| 22.0 | Non exécuté. |
| 23.0 | Non exécuté. |
| 24.0 | Tests locaux des compléments, des mesures et de la génération PDF avec les sources natives. Recette web MariaDB non exécutée. |
| 25.0.0-alpha | Recette web sur develop avec MariaDB 10.11.19 le 25 novembre 2026, commit PowerPlantPV `0594bea6`. La version finale de Dolibarr 25 reste à tester. |

Les rapports fictifs FI2611-0024 et FI2611-0025 couvrent les deux ordres de signature sur les mêmes deux centrales. Les compléments sont restés en attente après la première signature. La tâche native de cinq minutes et son lancement manuel ont transféré les propositions après la dernière signature. FI2611-0024 a aussi vérifié les zéros initiaux du PRM/PDL, les sélecteurs de raccordement sur bureau et le transfert d’un onduleur avec MPPT et chaîne.

Pour FI2611-0026, un numéro de série concurrent sur la centrale B a laissé cette centrale en **À vérifier**. La centrale A est passée en **Transféré** et le rapport est resté signé. Un rejeu du travail planifié a traité zéro ligne. Depuis TEST 2, les accès directs au rapport et à la centrale de TEST 1 ont été refusés. Les données fictives ont été conservées.

La recette distante utilisait un modèle sans visa technique et un seul compte interne. Le retrait de droits, le partage interentités autorisé, la concurrence des relances, la signature publique v20 et le rendu sur téléphone restent à vérifier sur instance.

### Recette après intégration de main — 26 novembre 2026

Le commit `88beef6c` a été testé sur develop (Dolibarr 25.0.0-alpha, MariaDB 10.11.19). Sur FI2611-0027, le Select2 a permis de choisir un onduleur avec une largeur de 390 pixels et de reprendre le brouillon enregistré. Après la signature interne seule, la proposition était en attente des signatures. Après la signature du client, elle était en attente de transfert.

Deux lancements manuels ont été soumis depuis deux onglets. Le rapport est passé en **Transféré** et MariaDB a confirmé une seule ligne d’équipement portant le repère de recette. L’essai valide l’absence de doublon pour ces deux soumissions. Leur chevauchement en base reste à mesurer. Le rapport FI2611-0026 a gardé ses signatures et les états **Transféré** pour A et **À vérifier** pour B.

Sous PHP 8.4.22, 25 contrôles ciblés, 94 contrôles sur les classes natives et deux suites PDF (74 et 78 contrôles) ont réussi avec chacun des cores locaux 20.0.0 et 24.0.0. Le visa technique était désactivé dans TEST 1. Le cas de retrait de droits, le partage autorisé et le parcours client v20 restent à vérifier sur instance. La branche précédente et la désactivation de la tâche ont été rétablies sur develop.

### Recette de b0cc0e7a — 26 novembre 2026

Essai web sur develop avec Dolibarr 25.0.0-alpha et MariaDB 10.11.19. Le SHA servi `b0cc0e7a` a été vérifié dans Git Version Control. Les rapports de recette concernent les deux centrales fictives A et B de TEST 1.

| Rapport | Ordre des signatures | État après la première signature | Résultat après les deux signatures et le travail natif |
|---|---|---|---|
| FI2611-0030 | Client, puis intervenant | Deux compléments en attente, aucune centrale mise à jour | A et B transférées, un onduleur par centrale |
| FI2611-0031 | Intervenant, puis client | Deux compléments en attente, aucune centrale mise à jour par le rapport | A transférée et B à vérifier à cause d’un numéro de série divergent. Le numéro déjà présent sur B a été conservé. |

MariaDB a confirmé les quatre états, les repères uniques et le numéro conservé sur B. Les deux rapports sont restés signés. Le lien du PDF signé de FI2611-0031 restait disponible. Le rejeu manuel du travail a traité zéro ligne.

Le compte de recette a accédé aux deux rapports et aux deux centrales dans TEST 1. Depuis TEST 2, les quatre accès directs ont été refusés. Le partage autorisé et le retrait de droits individuels restent hors des vérifications de cet essai. Le contexte TEST 1, la tâche désactivée et la branche initiale de develop `fix/pv-from-closed-order` à `08ba1dff` ont été rétablis. Les données fictives ont été conservées.

### Recette des rapports FR37 et C&I — 30 novembre et 1er décembre 2026

Sur develop, Dolibarr 25.0.0-alpha avec Multicompany et MariaDB 10.11.20.

- **FR37 FI2611-0032.** Le numéro de série d’un micro-onduleur existant a été conservé dans le brouillon. Après les signatures de l’intervenant puis du client, le travail planifié a transféré le numéro de série. La relance a traité zéro ligne. Dolibarr proposait le PDF signé.
- **Autocontrôle C&I FI2611-0033, commit `0a271b66`.** Les six parties et les deux visas internes ont été signés. Le lien de signature client est devenu disponible après le dernier visa interne. La signature client a mis le complément en attente. Le lancement natif a traité une proposition, puis zéro à la relance. MariaDB a confirmé le PRM `00000000854035`, un seul onduleur `REC-8DC-CI-35`, et une chaîne sur MPPT 1, entrée PV 1, avec un module `RECETTE-PV-450W` sur les trois ajoutés à la composition. Dolibarr proposait le PDF signé.
- **Multicompany.** Les accès directs au rapport C&I et à la composition de sa centrale ont été refusés depuis TEST 2. Le compte `utilisateur.test` a signé le visa correspondant à son affectation sur la centrale et a reçu un refus sur la fiche du travail planifié. Le dernier visa du service technique a été vérifié séparément sur FI2612-0034.

Le contexte TEST 1, la tâche désactivée et la branche initiale `fix/pv-from-closed-order` au commit `08ba1dff` ont été rétablis. Les rapports et données fictives ont été conservés.

### Visa technique obligatoire — FI2612-0034, 1er décembre 2026

Sur `0a271b66`, develop (Dolibarr 25.0.0-alpha, Multicompany, MariaDB 10.11.20), un complément de numéro de série a été enregistré pour OND02 de la centrale fictive PROV9. Avec l’option de visa technique activée dans TEST 1, le client en ligne puis l’intervenant ont signé. Le rapport est resté « En attente des signatures ». Le travail natif a traité `0 / 0`. MariaDB a confirmé les deux signatures, l’absence de visa, la proposition en attente et l’absence du numéro de série dans la composition. La page publique n’a pas affiché de lien vers un PDF signé sur ce scénario, alors que la signature client est enregistrée en base.

Le visa du superviseur direct Pierre Ardoin a mis FI2612-0034 en attente de transfert. Le travail planifié a traité `1 / 1` et le rapport est passé à « Transféré ». La relance a traité `0 / 0`. MariaDB a confirmé le statut signé, le visa et une seule occurrence du numéro `REC-111-VISA-47` sur PROV9. Le PDF principal et son annexe figuraient dans les fichiers joints après le visa.

Le partage Multicompany TEST 1 vers TEST 2 a été enregistré temporairement. PowerPlantPV étant désactivé dans TEST 2, l’accès à la centrale partagée a été refusé. Le partage et le contexte d’entité initiaux ont été rétablis, ainsi que la tâche, le réglage de visa et le commit servi `08ba1dff`. L’accès avec PowerPlantPV actif dans les deux entités et le retrait du droit de l’auteur avant transfert restent à vérifier sur instance.

### Recette 1.12.0 — 8 décembre 2026

Sur develop, Dolibarr 25.0.0-alpha / PHP 8.3.37, Multicompany, MariaDB. Branche `fix/maintenance-report-plant-completion` déployée au SHA `66905f91` (vérifié dans cPanel Git Version Control et par le `ChangeLog.md` servi). Module rechargé dans TEST 1 : table `llx_powerplantpv_report_plant_completion` créée, tâche `PowerPlantPVCompletionCron` (146) activée en TEST 1 et présente active (148) en TEST 2.

Parcours neuf : centrale fictive (PROV14), intervention FI2612-0035 (nature Maintenance préventive, validée), rapport 34 finalisé avec un complément (PRM `00000000001212`, autoconsommation, 3 modules, 1 onduleur `SN-REC-1201`). Signatures technicien interne puis client : `signed_status = 9`, `fk_user_technician_sign = 8`. Transfert exécuté en entité 1 : `1 / 1`, complément passé à « Transféré » ; la centrale a reçu le PRM, le raccordement, 3 modules et l'onduleur avec son numéro de série. Relance : `0 / 0`. Détail dans `docs/release/v1.12.0-report-plant-completion.md`.

Les trois comportements relevés pendant la recette automatisée se sont révélés être des faux positifs après diagnostic : la révision du complément est régénérée à chaque rendu de la page (contrôle de concurrence par design, rejet « PowerPlantPVCompletionConflict » uniquement lorsque la recette curl réutilisait une révision périmée) ; la signature en ligne publique rejouée avec la clé en GET passe le contrôle securitykey (HTTP 200, l'échec initial venait du securekey envoyé en POST) ; le lancement manuel réel (`confirm_execute`) bascule le core vers l'entité du job et le cron système actif traitait déjà la file (`0 / 0` correct avant les signatures). Aucune correction de code nécessaire. Le partage avec PowerPlantPV actif des deux côtés, le retrait de droits avant transfert, la concurrence des relances, le parcours client v20, le mobile et Dolibarr 25 final restent à vérifier sur instance.
