# CHANGELOG MODULE POWERPLANTPV FOR [DOLIBARR ERP CRM](https://www.dolibarr.org)

## 1.12.4 — En préparation

- Les courriels d’attribution des tickets affichent les libellés traduits du type, de la catégorie et de la gravité. La ligne « Centrale » disparaît quand elle est vide.
- Correction des libellés manquants dans les réglages, les fiches et listes de centrales, les attestations, les interventions, les imports et le PDF de synthèse.
- Installer le module complet, y compris le nouveau déclencheur de priorité 40. Aucune migration ni réexpédition de courriel.

## 1.12.3 — 2026-12-23

La fiche centrale PV et la liste affichent le tarif de rachat à quatre décimales. Le formulaire et l’édition rapide conservent la précision du tarif enregistré, même si Dolibarr limite les décimales affichées pour les montants. Aucune migration n’est nécessaire. Les décimales déjà perdues doivent être ressaisies.

## 1.12.2 — 2026-12-18

- Une seule signature par rôle sur chaque rapport finalisé, y compris si le lien client est soumis plusieurs fois.
- Signature technique indépendante de la hiérarchie. Les deux rôles de signature sont accessibles au superadministrateur. Chaque case du PDF reprend uniquement son signataire et sa date de signature.
- Affectation automatique des contacts internes lors de la création, validation ou clôture d’une intervention et lors de l’enregistrement, de la finalisation ou de la signature du rapport. Les contacts existants sont conservés.
- Vérifier les types de contacts internes `INTERVENING` et `INTERREPFOLL` dans les dictionnaires Dolibarr. Aucune migration des rapports existants.

## 1.12.1 — 2026-12-16

- Sur les attestations de bridage statique et dynamique, la puissance installée du dossier Enedis est prioritaire. À défaut, le calcul utilise les puissances nominales jusqu’à 36 kVA inclus. Au-delà, il additionne les minima par onduleur avant arrondi supérieur. Sans répartition complète, le PDF indique une estimation haute. Une infobulle explique le calcul et ses limites.
- Dès Dolibarr 24, le libellé de la centrale apparaît sous sa référence dans les maintenances et dans la liste des centrales lorsque la colonne « Libellé » est masquée. Cette colonne reste disponible pour filtrer et trier. Elle est masquée par défaut, sans modifier les préférences enregistrées. Les versions 20 à 23 conservent leur affichage.
- Le PDF de maintenance préventive regroupe la synthèse, les contrôles, les relevés et les mesures DC par centrale. Chaque page rappelle la centrale concernée. Les données communes et les signatures terminent le rapport.
- Les contrôles DC utilisent les commandes natives de Dolibarr. Le contrôle de polarité enregistre la réponse « Non » dès la première sélection.

**Mise à jour** — Actualiser le module pour ajouter les champs facultatifs de puissance et d’unité aux attestations. Au-delà de 36 kVA, choisir kVA en BT ou kW en HTA. Sans unité, le PDF affiche la puissance active en kW. Les PDF existants restent inchangés.

## 1.12.0 — 2026-12-08

- Compléter une centrale depuis un rapport de maintenance, un autocontrôle C&I ou un rapport résidentiel FR37. Le brouillon conserve le PRM/PDL, le raccordement et les compléments de composition. La finalisation fige ces données dans le rapport.
- Après les signatures requises, un travail planifié transfère les compléments par centrale. Une centrale en conflit passe à « À vérifier » et les autres restent éligibles au transfert.
- Après la mise à jour, actualiser le module dans Dolibarr pour créer la table des compléments et déclarer la tâche native, puis vérifier que celle-ci est active dans les entités concernées.

## 1.11.0 — 2026-12-07

- Éclatement des kits Dolibarr à la création d’une centrale depuis une commande ou une proposition signée, et lors d’un ajout dans l’onglet Composition matérielle. Les quantités des kits imbriqués se multiplient. Seuls les produits physiques classés dans une catégorie Photovoltaïque sont ajoutés, à raison d’une ligne par unité entière.

## 1.10.4 — 2026-11-30

- Correction des rappels de maintenance renvoyés toutes les cinq minutes lorsque le cron s’arrêtait après expédition. Les envois sont enregistrés par destinataire et Dolibarr gère les fréquences hebdomadaire et mensuelle.
- Conversion automatique des tâches existantes réglées sur cinq minutes à l’actualisation du module ou au prochain passage du travail quotidien de maintenance. Les tâches conservent leur état et les échéances passées ne sont pas rejouées par la migration.

## 1.10.3 — 2026-11-26

- Le menu « Créer » des commandes clients clôturées propose « Créer centrale PV » lorsque la commande contient du matériel photovoltaïque éligible. La centrale reprend le matériel de la commande.

## 1.10.2 — 2026-11-26

- Ajout des quatre rubriques de sécurité FR37 au rapport résidentiel et à son PDF.
- Communication Internet par centrale et contrôle du monitoring par onduleur. Recalculer les brouillons après mise à jour pour reprendre les anciennes valeurs.
- Mode compact C / NC / SO dans les formulaires et identification de l’onduleur sous le titre de sa section.
- Sélection des membres de l’équipe toiture et du référent électricité parmi les utilisateurs de l’entité du rapport. Les champs Oui/Non utilisent des interrupteurs.
- Ajout des photos et documents de la prestation vendue, des emplacements et du calepinage par toiture.
- Saisie de strings classiques ou à micro-onduleurs, avec référence, numéros de série et maximum facultatif par chaîne dans les caractéristiques du produit.
- Les numéros de série manquants peuvent être justifiés par une preuve par chaîne ou commune. Les preuves sont reproduites en image dans le PDF et jointes à l’intervention et aux centrales concernées à la finalisation. Les preuves acceptent JPEG, PNG et, si la conversion serveur est disponible, la première page d’un PDF.
- Actualiser le module dans chaque entité concernée, puis recalculer les brouillons résidentiels existants. Les rapports finalisés conservent leur présentation historique. Le dépôt de photos requiert GD et, pour les JPEG, l’extension EXIF. La vérification du type réel des pièces utilise Fileinfo.

## 1.10.1 — 2026-11-26

- Le bouton « Annuler » du formulaire de création revient à la liste des attestations sans valider ni enregistrer la saisie.
- À la création d’une centrale, le lien « Remplir avec l’adresse du tiers » reprend l’adresse, le code postal, la ville et le pays sans recharger le formulaire. Depuis une commande, le tiers est présélectionné.
- Les projets se sélectionnent sous le tiers à la création. Les champs obligatoires reprennent le marquage natif Dolibarr, et le type de raccordement facultatif peut être laissé vide.

## 1.10.0 — 2026-11-25

- La nature d’intervention « Installation Autocontrôles C&I » reprend le rapport C&I en six étapes. L’actualisation du module renomme le libellé par défaut, en conservant la nature existante et ses liaisons.
- Ajout de la nature « Installation et Autocontrôles Résidentiels » et de son modèle PDF dédié. Inspiré du FR37-V01, le rapport regroupe la préparation du chantier, la sécurité, les travaux, les essais et la conclusion, avec les signatures du rapport complet.
- PDF résidentiel : titres numérotés, synthèse du chantier et de la centrale, et valeurs des tableaux alignées en badges. Les cadres de signature client et technicien ont la même hauteur.
- Chaque partie peut être validée et signée depuis le formulaire. Le signataire ou son responsable direct peut rouvrir une partie avec la permission de gestion des attestations et rapports signés. La réouverture archive la signature concernée et les visas finaux.
- La finalisation exige les six signatures. Le responsable technique peut signer le dossier finalisé si son option est activée. Les créations, validations, signatures, réouvertures et finalisations sont consignées par les événements natifs de l’Agenda.
- Le PDF affiche le projet disponible, un tableau de suivi avec badges et les heures de début et de fin séparées. Chaque conclusion reste sur la même page que sa signature.
- Les rapports de maintenance photovoltaïque et d’autocontrôle C&I ont chacun leur modèle PDF dans Dolibarr. Actualiser le module pour ajouter le modèle C&I et migrer les anciennes sélections par défaut. Les PDF existants et les modèles personnalisés sont conservés.
- Dans la partie 3 du rapport C&I, la section « Mesures réseau · Installation » regroupe la résistance de terre en ohms à la barrette de coupure ou au bornier du TGBT, les tensions U L-L et U L-N, la continuité PE, l’ordre des phases et la fréquence. Les résultats figurent dans le PDF. Après actualisation du module, recalculer les brouillons existants depuis leur modèle si leur état le permet.
- Les preuves sont jointes à l’intervention et se retirent du rapport avec l’icône de suppression Dolibarr. Les nouveaux liens HTTPS expirent après 30 jours par défaut. La durée est réglable par entité et indiquée dans le PDF. Recharger le module pour activer l’option sans expiration sur une installation existante.
- L’onglet Rapport utilise Select2 et affiche son sommaire uniquement dans le menu gauche. Recharger le module dans Dolibarr pour installer la nature, le modèle et les tables nécessaires.
- Les flèches Précédent et Suivant ouvrent les rapports par référence d’intervention.
- Les administrateurs disposent des permissions de PowerPlantPV sans attribution individuelle. Actualiser le module dans Dolibarr pour mettre à jour les menus et l’onglet Rapport.
- Centrales : attestation de mise en service avec date, résultats des sept contrôles préalables, références CONSUEL et observations.
- Attestations : deux modèles PDF, standard et rapport, avec choix du modèle par défaut dans les réglages de chaque entité. Les observations restent avec les signatures lorsque l’espace le permet. Le rapport aligne les badges de contrôle à droite et le modèle standard élargit les libellés des contrôles.
- Après mise à jour, actualiser le module dans Dolibarr pour ajouter les champs et enregistrer les deux modèles PDF.

## 1.9.2 — 2026-11-24

- Rapports de maintenance : le sommaire affiche un titre par centrale, avec ses sections en retrait et les onduleurs numérotés. Il se place sous le menu gauche sur ordinateur et en tête du rapport sur mobile.

## 1.9.1 — 2026-11-23

- Rapports de maintenance et PDF : retrait des index d’injection par onduleur et des photos associées. Les index de production par onduleur et le compteur d’injection général restent disponibles.
- Rapports et PDF : libellés français et anglais pour les réponses de contrôle, les listes d’options et les actions de configuration.
- PDF : blocs de contrôle des onduleurs sur toute la largeur, y compris lorsqu’un bloc se poursuit sur la page suivante.
- Rapports de maintenance : mémorisation des sections ouvertes ou repliées, commandes « Développer tout » et « Replier tout » et sommaire cliquable dans le menu gauche.

## 1.9.0 — 2026-11-20

- Dictionnaire des natures d’intervention : ajout et modification selon le partage Multicompany, enregistrement du modèle PDF facultatif et en-têtes traduits. Actualiser le module pour enregistrer le hook du dictionnaire natif.
- Rapports de maintenance avec photos obligatoires : une permission dédiée autorise la finalisation avec un index renseigné et une photo absente. Les autres contrôles de finalisation s’appliquent.
- Signatures internes tracées via le pavé Dolibarr pour l’intervenant affecté et le responsable technique. Le rapport PowerPlantPV affiche le tracé, le nom et la date dans les cadres correspondants.
- Le statut natif de l’intervention reflète les signatures internes requises et celle du tiers, quel que soit leur ordre. Le PDF signé par le client est conservé si une signature interne est ajoutée ensuite.
- Le dictionnaire des natures d’intervention peut imposer un modèle PDF natif. Le module enregistre ce choix sur la fiche Intervention et génère le modèle configuré à la finalisation.
- Actualiser le module dans Dolibarr pour ajouter les champs et attribuer la nouvelle permission aux utilisateurs ou groupes concernés.

## 1.8.1 — 2026-11-20

- PDF de maintenance : la synthèse de couverture compte aussi les contrôles figés au niveau du rapport, par exemple les coffrets lorsque la composition de la centrale ne contient aucun coffret. Leurs « Non conforme / observation » apparaissent désormais dans les points à signaler et les indicateurs, une seule fois, sur la première centrale.

## 1.8.0 — 2026-11-18

- Mesures DC : détail des chaînes dans le rapport principal. Une action par chaîne permet de reprendre dans les champs de tension vides les anciennes valeurs dont la mesure en volts est confirmée.
- Entrées PV : tri par onduleur, MPPT et numéro d’entrée, y compris pour les anciennes mesures saisies manuellement.
- Index : transfert à la centrale lors de la finalisation du rapport, sans doublon en cas de nouvelle finalisation. Les anciens index généraux sont rattachés lorsque le rapport concerne une seule centrale.
- Centrale : accès direct aux mesures DC des rapports finalisés depuis l’onglet Maintenance. Les champs vides sont libellés « Non renseigné ».

- Photos des index de production et d’injection, généraux ou par onduleur, avec obligation configurable par entité et affichage dans le PDF de maintenance pour les photos saisies dans le rapport.
- Mise à jour du schéma des relevés pour lier les nouveaux index manuels à un onduleur. Les anciens relevés non attribués restent consultables.
- Mesures DC en volts entre les pôles et la terre dans le modèle de rapport par défaut. Les résistances historiques conservent leur unité.
- En-têtes des tableaux DC alignés sur les cellules, couleur de pied de page native et noms traduits des modèles PDF.
- En-tête du rapport compact, barre de progression continue et légende de la photo avec référence, nom et ville de la centrale.
- Signature nominative du responsable hiérarchique direct sur les rapports finalisés, activable par entité et protégée par une permission dédiée.
- Trois cadres de signature de même largeur sur une seule ligne, avec le tracé, le nom et la date de la signature en ligne dans le cadre client. Actualiser le module par l’action native de Dolibarr pour enregistrer le hook de signature.

- Onduleurs installés : repère et identification individuels, repris dans les rapports, avec édition native et masques de numérotation par entité ; les chaînes sont numérotées par onduleur.
- Configuration MPPT / chaînes : ajout et modification dans des modales natives, sélection des modules de la composition, puissance automatique de chaîne et suivi des modules raccordés / restants.
- Rapports : matériels regroupés par référence, lien « Consulter la centrale » à la place des séries, mesures organisées par onduleur / MPPT / chaîne et séries des panneaux dans une annexe CSV séparée ; PDF lisibles par onduleur.
- Rapports existants : regroupement des anciens instantanés sans recalcul de leurs données historiques ni répétition des modules dans la composition. L’absence de repère ou d’identification historique ne bloque plus la finalisation ; les réponses obligatoires du modèle restent contrôlées.
- Relevés : production distincte par onduleur installé, historique N−1 fondé sur son identité source ; index des compteurs communs à la centrale. Les anciens relevés globaux renseignés restent conservés en lecture seule.
- PDF : synthèse illustrée, cartes de contrôle avec états, relevés et graphiques DC par onduleur ; illustration JPEG/PNG choisie dans les pièces jointes de la centrale. Matériel et lien de traçabilité placés en annexe, sans colonne de séries. Le nombre de centrales, onduleurs, chaînes et pages reste dynamique.
- PDF généraliste : la synthèse liste aussi les réponses « Non » ; encadré vert lorsque tout est conforme ; production des onduleurs en indicateur à défaut d’index. Relevés avec écart depuis N−1, sans carte vide, observation courte imprimée. Encadré « Aucune observation » sous chaque section, paragraphe « Conclusion : » mis en valeur. Graphique DC : isolement à 0 affiché séparément du statut de contrôle, note des mesures absentes seulement si une mesure manque. Bloc final de signatures (technicien, client et service technique en option) aligné sur la zone de la signature en ligne native.
- Relevés : index cumulés par onduleur, retrait de la production annuelle et de l’autoconsommation saisies manuellement des rapports. Autoconsommation calculée entre deux relevés comparables ; les anciennes valeurs restent stockées.
- Centrale, onglet Production / Consommation : saisie réservée aux index cumulés. L’autoconsommation s’affiche en kWh et en pourcentage de l’énergie produite lorsque les index de production et d’injection couvrent la même période. Les anciennes valeurs restent consultables dans l’historique.
- Réglages PDF par entité : masquer le matériel (annexe, références et séries des onduleurs), raccordement réduit (PRM, type, puissance) et cadre « Signature du service technique ». Désactivés par défaut : le rendu actuel reste inchangé.
- Saisie DC : retrait de l’ajout manuel et des lignes manuelles vides ; option de masquage des MPPT / entrées non exploités uniquement dans la saisie. Le PDF les conserve avec leur mention explicite ; les anciennes mesures manuelles renseignées sont préservées.
- Mobile : enregistrement par pictogramme, réduction et passage à la section suivante, conservation des sections ouvertes et du défilement après rechargement.
- Accès : filtrage des listes de centrales par affectation commerciale avant comptage et pagination. Actualiser le module par le parcours natif dans chaque entité pour appliquer les migrations conservatrices, sans perte des réglages ni des références existantes.

## 1.7.0 — 2026-11-13

- Accueil : deux tuiles natives pour les centrales (brouillons, validées, en service et hors service) et les maintenances (total des périodes requises, à prévoir et en retard), avec accès aux listes filtrées.
- Après publication, sur develop le 16 novembre 2026 (PR #44, `24ee4f2`), retrait de la ligne « Brouillon » de la tuile Centrales et regroupement de « En service » et « Hors service » sur une ligne, avec des liens distincts et des badges vert et rouge. « Validé » et le total des maintenances restent gris. « À prévoir » apparaît en orange et « En retard » en rouge, y compris à zéro.
- Correctif des tuiles après publication : infobulles sur les six badges pour distinguer les statuts des centrales, les périodes contractuelles et les interventions réalisées. Le rechargement du module actualise le nom de la feuille de style pour éviter l’utilisation de couleurs en cache.
- Les compteurs respectent les droits de lecture et les entités partagées ; les échéances reprennent le planificateur de maintenance existant, sans écriture métier à l’affichage.
- Cette release embarque également les évolutions intégrées depuis le tag 1.6.1 : dictionnaire natif partagé des types de raccordement et conservation des codes et choix historiques.
- Documents commerciaux : libellé « Raccordement » et affichage des champs photovoltaïques non vides sur les PDF compatibles ; réglages des autres entités et des autres champs préservés.
- Après mise à jour : actualiser le module dans chaque entité pour enregistrer le contexte d’accueil et les pictogrammes, en conservant les réglages existants.

## 1.6.1 — 2026-11-09

- Leads, devis, commandes et factures : libellé « Raccordement » ; puissance-crête, capacité et raccordement affichés sur les PDF compatibles uniquement si non vides (réglage natif 2). Les valeurs et les autres paramètres des champs sont conservés. Actualiser le module pour appliquer ce réglage aux champs existants.
- Types de consommation/raccordement administrables dans Configuration → Dictionnaires : référentiel commun aux entités, libellés modifiables, activation/désactivation et conservation des codes et valeurs enregistrées.
- Centrales, devis, commandes et factures utilisent le même référentiel. Les choix désactivés déjà enregistrés restent conservés sur les fiches ; les définitions personnalisées et les réglages existants sont préservés.
- LMDB Lead : champ de sélection historique conservé ; raccordement dynamique au dictionnaire à partir de Dolibarr 24, via le hook natif de chargement. Le seuil et les dépendances apparaissent dans Compatibilité. Aucune conversion des textes historiques ; la couverture JPSUN 1.25.1 conserve la résolution des libellés.
- Après mise à jour, actualiser PowerPlantPV dans chaque entité concernée, après activation de LMDB Lead et de son schéma d’extrafields si nécessaire. Modifier les libellés ou désactiver les lignes plutôt que renommer/supprimer des codes utilisés. Le sélecteur natif v20 évite son chemin de filtre SQL défectueux ; les fiches préparent les choix actifs avant le rendu natif.

## 1.6.0 — 2026-11-06

- Devis, commandes et factures : nouveau champ texte facultatif « Type de consommation », conservé lors des réactivations et utilisable dans les couvertures documentaires.
- API PHP de comptage des modules photovoltaïques d’un devis en lecture seule, selon la classification MODULE, les droits natifs et les entités autorisées ; aucun recalcul des totaux techniques.
- Après mise à jour : actualiser le module par le parcours natif pour créer l’extrafield manquant, sans écrasement d’une définition existante.

## 1.5.0 — 2026-10-27

- Vue d’ensemble des projets : affichage des centrales liées et de leur nombre, selon les droits et les entités
  accessibles. Le rattachement, le déplacement et le retrait d’un devis y recalculent automatiquement les deux
  totaux signés ; en cas d’échec, la liaison et les totaux sont annulés ensemble, sans recalcul manuel.
- Centrales et projets : sélection multiple native dans les bannières des deux objets et dans les formulaires
  des centrales, avec liens réciproques via `element_element`, respect des droits et partages et détection
  des modifications concurrentes. Les relations non visibles restent conservées. Le pictogramme soleil identifie
  les centrales dans la bannière projet ; leur édition réutilise le formulaire natif sans formulaire imbriqué.
- Projets : remplacement à l’affichage des six anciens champs photovoltaïques JPSUN par « Puissance-crête signée »
  et « Capacité signée », calculées depuis les devis signés ou facturés. Les données JPSUN sont conservées.
- Totaux signés : actualisation transactionnelle à la signature, y compris après la création automatique d’un
  projet par JPSUN, puis lors des réouvertures, refus, suppressions, changements de projet depuis le devis et modifications des données sources.
  Une capacité incomplète reste inconnue ; zéro reste une valeur valide.
- Unités : affichage de `kWc` et `kWh` après la valeur des nouveaux champs projets, sans unité dans le libellé.
  Les parcours ne permettant qu’un projet préremplissent ce projet uniquement si la liaison est unique.
- Attestations : proposition par défaut du tiers et du projet unique liés à la centrale, à la création et lors de
  l'édition des champs vides. Les choix manuels sont conservés et les valeurs sont enregistrées avec l'attestation.
- Attestations PDF : classement par code de catégorie photovoltaïque ; les accessoires d'onduleur ne bloquent plus
  leur puissance apparente totale. Les nouvelles attestations de bridage et de fréquence sélectionnent uniquement
  les onduleurs. Régénérer explicitement les PDF concernés avec les droits appropriés ; les documents existants,
  notamment signés, et les données historiques ne sont pas réécrits automatiquement.
- Mise à jour : réactiver le module dans chaque entité pour enregistrer les hooks et champs, puis recalculer
  les puissances et capacités commerciales et les totaux signés depuis les réglages. La migration des anciens
  liens est exécutée une fois par entité, sans rétablir ensuite les liens supprimés. Les anciennes surcharges
  de hooks de l’entité réactivée sont retirées pour permettre le chargement des nouveaux contextes.

## 1.4.3

- Attestations : conversion des puissances actives et apparentes des onduleurs de W en kW et de VA en kVA,
  sans nouvelle conversion des puissances déjà exprimées en kW ou kWc ; zéro reste une valeur valide.
- PDF de bridage dynamique, de bridage statique et de fréquence maximale : utilisation des puissances apparentes
  des onduleurs ; le total reste indisponible si une caractéristique manque ou si un équipement ne peut pas être résolu.
- Composition : ajout d'un sélecteur d'état commun et d'un bouton compact « Appliquer à toutes les lignes » dans
  la modification des états en masse, avec ajustement individuel possible avant l'enregistrement.
- Après mise à jour : régénérer explicitement les attestations PDF concernées avec les droits appropriés.
  Les données historiques et les documents existants, notamment signés, ne sont pas réécrits automatiquement.

## 1.4.2

- Caractéristiques techniques : les valeurs numériques en modification utilisent le helper natif `price()` afin de
  respecter la précision Dolibarr sans afficher les zéros de stockage superflus.
- Import administrateur : correction des erreurs HTTP 500 sur Dolibarr v20 lors du téléchargement des modèles CSV/XLSX
  et de l'envoi d'un fichier, avec validation CSRF compatible avec toutes les versions supportées.

## 1.4.1

- Multicompany : les fiches, onglets et documents des centrales et attestations utilisent désormais les clés de partage
  canoniques `powerplant` et `attestation`, afin qu'un objet partagé soit ouvrable avec le droit de lecture tout en
  conservant les restrictions de tiers et le refus des objets non partagés.
- Documents : le droit de lecture permet de consulter et télécharger les documents existants depuis le répertoire de
  l'entité propriétaire ; génération, téléversement et suppression restent réservés aux droits d'écriture dédiés.
- Widgets maintenance : les quatorze widgets sont déclarés comme choix facultatifs sans être imposés sur l'accueil ;
  l'activation nettoie leurs anciennes activations globales automatiques tout en conservant les choix des utilisateurs.
- États vides : les widgets et tableaux du tableau de bord affichent le libellé natif `NoRecordFound` après prise en
  compte de toutes les données locales et partagées accessibles.
- Graphiques : les répartitions par statut et par catégorie n'appellent plus `DolGraph` avec une série vide ; les trois
  graphiques historiques de puissance installée restent activés par défaut.

## 1.4.0

- Installation : suppression de copies accidentelles de scripts SQL susceptibles d'être exécutées hors de l'ordre natif par le chargeur Dolibarr.
- Attestations : ajout des libellés traduits des valeurs par défaut de fréquence maximale et de puissance de bridage dans les cinq langues livrées par le module.
- Batteries et stockage : ajout des catégories produit `BATTER` et `BATACC`, des caractéristiques détaillées nécessaires à un futur configurateur sous contraintes, des rôles d'accessoires et de leurs règles de compatibilité normalisées.
- Kits batteries : utilisation des compositions natives Dolibarr pour les gammes multi-capacités, avec résolution récursive des quantités, inventaire terminal en lecture seule et détection explicite des cycles.
- Cycle commercial : ajout et mise à jour automatique de la `Capacité de stockage (kWh)` sur les devis, commandes et factures, y compris via les kits imbriqués, avec état incomplet non bloquant et recalcul global depuis les réglages.
- Caractéristiques techniques : structuration des plages min/nominal/max, du cos φ inductif/nominal/capacitif et des seuils à comparateur pour les modules PV, onduleurs et batteries, avec migration prudente des anciennes valeurs compactes.
- Onduleurs intégrés : ajout des phases et caractéristiques de sortie secours/EPS, réutilisées par les systèmes de stockage tout-en-un, et présentation native alignée des MPPT avec leurs entrées PV.
- Unités techniques : centralisation des unités dans les registres typés, valeurs numériques sans unité en base et rendu harmonisé après la valeur en consultation comme en modification pour les modules PV, onduleurs, MPPT, entrées PV et batteries.
- Dictionnaires techniques : stockage relationnel des protocoles de communication, certifications et protections, partagé par entité et exploité par les modules PV, onduleurs et batteries.
- Imports CSV/XLSX : prise en charge des batteries et de la mise à jour multi-produit, modèles auto-documentés avec type, unité, format et cardinalité, compatibilité avertie avec les anciens en-têtes et rejet des unités contradictoires.
- Import administrateur : prévalidation, aperçu, traçabilité, transactions indépendantes par produit et résolution interactive des codes techniques inconnus ou inactifs, avec contrôles de droits et jetons CSRF.
- Activation et migration : évolutions de schéma, dictionnaires, relations techniques et extrafields ajoutés de manière idempotente, sans perte des réglages ni recréation des liaisons supprimées.

## 1.3.0

- Tableau de bord maintenance : affichage du nom du tiers de la centrale dans la répartition par client, y compris lorsqu'aucun contrat validé n'est lié.

- Composition matérielle : ajout d'un accès direct à la configuration MPPT / strings pour chaque onduleur installé sur la centrale.
- Liste maintenance : positionnement natif des boutons de filtre et du sélecteur de colonnes selon le réglage Dolibarr, avec enregistrement automatique des colonnes lors de la fermeture du menu.
- Liste maintenance : exclusion des valeurs vides `-1` envoyées par les sélecteurs Dolibarr, centrage de l'entête `Statut` et maintien des centrales non éligibles en fin de liste.
- Maintenance : les prestations associées à un service partagé suivent désormais le périmètre Multicompany natif des produits/services.
- Maintenance : ajout du statut `scheduled` / `Programmée`, avec intervention programmée séparée de l'intervention couvrante et mode par entité `created` ou `validated`.
- Rappels : fenêtres glissantes J+6/J+29, conservation de tous les retards, langue et droits par destinataire, liens absolus, rattrapage sans rafale, verrou par entité et gestion explicite des erreurs SMTP/persistance.
- Liste maintenance : pagination dans le formulaire natif, tri en liste blanche avant pagination, totaux corrigés et colonne Environnement Multicompany filtrable.
- Statistiques maintenance : alternance et surbrillance des lignes confiées aux classes de liste natives du thème Dolibarr.
- Correction de l'idempotence d'activation/réactivation : les scripts SQL de création de tables utilisent `IF NOT EXISTS` et les extrafields déjà conformes ne sont plus réenregistrés inutilement.
- Maintenance : ajout des rappels automatiques hebdomadaires et mensuels des maintenances à prévoir, en cours ou en retard, avec destinataires configurables, modèle d'email optionnel et délai de bascule `Couverte` vers `À prévoir`.
- Maintenance : alignement des couleurs des badges d'état sur la grille métier et affichage du libellé dans les tableaux.
- Administration maintenance : séparation des switches d'activation dans une colonne dédiée sur les listes de modèles de rapport, prestations déclenchant des sections et natures d'intervention.
- Maintenance : liaison automatique d'une intervention de maintenance au contrat actif de la centrale via les liens natifs Dolibarr, sans remplacer un contrat déjà fourni.
- Maintenance : avancement automatique d'une période de contrat récurrente lorsqu'une intervention clôturée ou signée couvre la période courante, avec travail planifié natif de rattrapage pour les signatures sans trigger Dolibarr.
- Maintenance : une intervention clôturée ou signée sans période native peut désormais couvrir une période contractuelle via un fallback sur sa date de finalisation disponible.
- Maintenance : correction de la navigation du calendrier en décembre, qui pouvait provoquer une erreur fatale sur le mois suivant.
- Stabilisation finale v1.3 Maintenance : audit de cohérence, documentation utilisateur, administrateur, technique et checklist de release.
- Harmonisation de l'onglet `Rapport` des interventions : boutons de soumission alignés sur les formulaires Dolibarr, sans modifier le workflow de sauvegarde, upload, suppression de fichier ou ajout de mesure DC.
- Conservation renforcée des modèles documentaires lors de l'activation/réactivation : les modèles PowerPlantPV et Attestation manquants sont ajoutés sans suppression/réinsertion des lignes déjà présentes.
- Ajout du socle données maintenance préventive : dictionnaires des natures d'intervention, services de maintenance, sections de rapport et types de relevés.
- Ajout des tables de liaison services/sections et des champs de gabarit de rapport de maintenance, avec données par défaut idempotentes et par entité.
- Ajout des droits Dolibarr dédiés à la maintenance et des champs complémentaires sur contrats, produits/services et interventions.
- Déclaration des dictionnaires maintenance dans le partage Multicompany et dans l'onglet de compatibilité.
- Ajout du moteur configurable de modèles de rapports d'intervention : modèles, sections, champs, options de champs, mappings prestations -> sections et association nature d'intervention -> modèle.
- Migration du socle PR1 pour que la maintenance préventive soit portée par le modèle préinstallé `preventive_maintenance`, sans logique de rapport codée en dur.
- Ajout des écrans d'administration internes aux réglages PowerPlantPV pour créer, modifier, désactiver, dupliquer et réordonner les éléments du moteur de modèles.
- Retrait du dictionnaire historique `c_powerplantpv_report_section` de l'administration active ; il reste conservé comme source de migration.
- Ajout de la documentation technique `docs/technical/v1.3-pr2-report-template-engine.md`.
- Ajout de l'onglet `Maintenance` sur la fiche centrale, avec affichage des contrats liés, services actifs, prestations de maintenance, interventions liées et statut de prochaine maintenance.
- Ajout du moteur `PowerPlantPVMaintenanceScheduler` calculant les statuts `not_required`, `planned`, `due`, `overdue`, `covered` et `incomplete` depuis les liens natifs, les périodes configurées sur contrat et les interventions couvrantes clôturées/signées.
- Ajout d'un bouton de création d'intervention de maintenance préventive depuis l'onglet centrale, avec préremplissage centrale, contrat, nature et période de contexte.
- Ajout de la documentation technique `docs/technical/v1.3-pr4-maintenance-tab-scheduler.md`.
- Ajout de l'onglet `Rapport` sur les fiches interventions, généré depuis la nature d'intervention, le modèle associé, les prestations actives et les centrales liées.
- Ajout des tables de rapport généré `powerplantpv_report`, sections, champs, fichiers, équipements, centrales et prestations sources, avec snapshot figé au premier enregistrement.
- Ajout de la sauvegarde brouillon/simple, du recalcul depuis le modèle avec conservation des valeurs par clé stable et du verrouillage en lecture seule quand l'intervention est signée ou clôturée.
- Ajout de la documentation technique `docs/technical/v1.3-pr6-intervention-report-tab.md`.
- Complétude du modèle préinstallé `preventive_maintenance` : sections de base, sections conditionnelles, champs N-1/N, options thermographie et mappings prestations -> sections, avec seed d'activation non destructif.
- Ajout de la documentation technique `docs/technical/v1.3-pr7-preventive-template.md`.
- Ajout du support multi-centrales dans le rapport d'intervention : prestations résolues par centrale, sections groupées par centrale et sections équipement répétées uniquement sur les équipements concernés.
- Ajout de la configuration installée MPPT / entrées PV / strings sur les onduleurs de composition centrale, avec préremplissage non destructif depuis les caractéristiques produit.
- Ajout des mesures DC spécialisées `powerplantpv_report_dc_measure`, générées automatiquement depuis la topologie installée, avec mode manuel et conservation des valeurs au recalcul par clé stable.
- Extension du snapshot équipement de rapport avec source équipement, marque, modèle, position et snapshot technique JSON.
- Ajout de la documentation technique `docs/technical/v1.3-pr8-multi-equipment-dc-measures.md`.
- Ajout de l'onglet centrale `Production/consommation`, de l'archive `powerplantpv_index_reading`, de la saisie manuelle des relevés et de la synchronisation des champs `PRODUCTION_READING` des rapports finalisés.
- Préremplissage non éditable des champs `N-1` depuis le dernier relevé archivé et ajout des champs `SELF_CONSUMPTION_N_MINUS_1` / `SELF_CONSUMPTION` au modèle préinstallé.
- Ajout de la documentation technique `docs/technical/v1.3-pr9-production-consumption.md`.
- Ajout du modèle PDF Fichinter `powerplantpvreport`, généré dynamiquement depuis le snapshot du rapport d'intervention sans créer de snapshot pendant la génération.
- Ajout du dataset PDF `PowerPlantPVReportPdfDataset`, du rendu multi-centrales, multi-équipements, mesures DC, relevés N-1/N, thermographie, fichiers et signatures.
- Ajout du réglage par entité `POWERPLANTPV_REPORT_PDF_LEGAL_NOTICE` pour les mentions légales du PDF et de la documentation technique `docs/technical/v1.3-pr10-dynamic-pdf.md`.
- Ajout de la documentation consolidée `docs/user/v1.3-maintenance-user-guide.md`, `docs/admin/v1.3-maintenance-admin-guide.md`, `docs/technical/v1.3-maintenance-technical-overview.md` et `docs/release/v1.3-maintenance-release-checklist.md`.
- Notes de migration : réactiver le module en recette avant release, vérifier l'absence de doublons de dictionnaires/modèles, vérifier que les personnalisations de modèles de rapport et modèles documentaires sont conservées, puis dérouler la checklist de release v1.3.
- Dette historique conservée hors PR12 : les anciens triggers custom non-CRUD du périmètre PowerPlant/Attestation restent présents pour compatibilité Agenda/Notifications existante et ne sont pas étendus par la maintenance v1.3.


## 1.2.1

- Complétude des modèles et de la mécanique d'import CSV/XLSX des onduleurs avec tous les champs généraux peuplables, hors lignes MPPT et entrées PV.
- Ajout d'un réglage par entité pour exclure certaines catégories photovoltaïques du contrôle des numéros de série, avec coffrets AC, coffrets DC et systèmes d'intégration ignorés par défaut tant que le réglage n'a jamais été enregistré.

## 1.2.0

Cette version ajoute le périmètre des attestations PowerPlantPV :
- nouvel objet métier `PowerPlantPVAttestation` avec quatre types d'attestations : bridage dynamique onduleur, bridage statique onduleur, réglage fréquence maximale 51,5 Hz et installateur inférieur à 100 kWc ;
- tables SQL principales et lignes d'équipements, avec `entity`, références, liens centrale/tiers/projet, données gelées, métadonnées de signature et documents ;
- listes, fiches, onglet documents, onglet agenda et signature en ligne strictement déléguée au process natif Dolibarr lorsque le core supporte la source `powerplantpv_attestation` ;
- modèles PDF fonctionnels pour les quatre types, prêts pour validation métier des contenus légaux ;
- droits Dolibarr dédiés, menus internes au module, numérotation native, réglages par entité, partage Multicompany et colonne Environnement en liste lorsque nécessaire ;
- triggers Agenda et Notifications natifs pour création, validation, génération PDF, envoi en signature, signature, annulation et suppression ;
- complétude des traductions pour les événements automatiques, notifications et statuts longs/courts des centrales PV et attestations ;
- traductions `fr_FR`, `en_US`, `es_ES`, `it_IT` et `de_DE` mises à jour.
- Ajout du droit spécifique `powerplantpv / attestation / manage_signed` permettant, avec le droit de lecture, de modifier, supprimer et régénérer les PDF des attestations signées.
- Ajout d'un bouton d'action `Créer une attestation` sur la fiche centrale et affichage du projet lié dans la bannière de la fiche attestation.
- Ajout d'une signature en ligne alternative pour les attestations lorsque le core Dolibarr ne supporte pas nativement la source `powerplantpv_attestation`, avec page publique module, endpoint Ajax sécurisé et génération du PDF signé via les modèles existants.
- Ajout dans l'onglet `Fichiers joints` des centrales d'un tableau natif listant les attestations liées, avec date de validation dédiée et colonne Environnement seulement lorsque nécessaire en Multicompany.
- Précision des unités attendues sur les caractéristiques détaillées des onduleurs et conservation des champs numériques vides en `NULL` lors de la saisie manuelle, sans convertir les valeurs existantes.

## 1.1.0

Cette version améliore la fiche Centrale PV, le modèle PDF et l'intégration Multicompany :
- fusion des sections Réseau et harmonisation des champs de raccordement ;
- affichage des unités `kWc` et `kVA` sur la fiche et dans le PDF ;
- remplacement du type de raccordement par un choix Select2 avec clés techniques stables et compatibilité avec les anciennes valeurs ;
- correction de la couleur du tableau Contacts dans le PDF Centrale PV ;
- repositionnement du Tiers après le Libellé dans la création et la liste ;
- ajout de l'affichage conditionnel de l'environnement Multicompany en fiche et en liste.
- ajout de l'import CSV/XLSX des numéros de série par catégorie PV de composition, avec validation, table dédiée, droits spécifiques, export CSV/XLSX et traçabilité ;
- ajout de l'onglet de réglages Compatibilité pour signaler les fonctionnalités disponibles ou indisponibles, notamment le lecteur XLSX PhpSpreadsheet ;
- ajout d'un import PV Free depuis l'onglet Caractéristiques détaillées des produits Dolibarr ;
- alimentation des tables techniques existantes des modules PV et onduleurs, sans référentiel composant séparé ;
- ajout d'une table de traçabilité des sources importées ;
- ajout des réglages PV Free, des stratégies d'écrasement et des datasets par défaut ;
- les détails MPPT / entrées DC des onduleurs ne sont pas écrasés automatiquement et restent à vérifier manuellement.
- ajout de l'import CSV/XLSX des caractéristiques détaillées depuis un produit existant ;
- ajout des modèles CSV/XLSX téléchargeables et de la modale d'import depuis l'onglet produit ;
- prévisualisation des champs reconnus, ignorés et modifiés avant confirmation ;
- sélection d'une ligne lorsque le fichier contient plusieurs lignes ;
- réutilisation de la traçabilité des sources avec `source = csv` ou `source = xlsx` et nom du fichier importé ;
- les détails MPPT / entrées DC restent exclus de l'import automatique et doivent être vérifiés manuellement.

## 1.0.1

Cette version corrige principalement une erreur 500 lors du clonage / de la création d’une centrale PV depuis un document commercial.

Elle améliore aussi l’intégration Dolibarr du module avec :
- correction Multicompany des références de Centrales : unicité par entité et numérotation dans le périmètre partagé natif ;
- complétude des réglages Multicompany : partage des Centrales, partage de la numérotation et dictionnaire photovoltaïque traduit ;
- affichage des réglages de partage Multicompany PowerPlantPV dans toutes les entités via les hooks dédiés ;
- rattachement des lignes de composition à l'entité propriétaire de la Centrale ;
- alignement de l'affichage du Tiers dans la bannière Centrale ;
- ajout de l'onglet Localisation/Accès des Centrales et de l'adresse formatée dans la bannière ;
- ajout du modèle PDF Centrale PV pour générer une synthèse autonome des caractéristiques d'une centrale ;
- correction de la migration de la colonne Consignes d'accès à l'activation du module ;
- amélioration de l'affichage de la Centrale dans les mails de création de tickets ;
- création directe d’une centrale PV depuis devis ou commande ;
- meilleure gestion des liens entre objets Dolibarr ;
- recalcul automatique de la puissance crête sur devis, commandes et factures ;
- ajout du prix par Wc dans les informations de marge ;
- nouveaux widgets de suivi de puissance installée annuelle, mensuelle et hebdomadaire ;
- les widgets kWc utilisent désormais la puissance-crête des commandes client livrées et leur date de clôture ;
- ajout d'un diagnostic explicite lorsque les widgets kWc n'ont aucune commande livrée/clôturée dans le périmètre affiché ;
- amélioration des messages d’erreur et des traductions.

## 1.0

Initial version
