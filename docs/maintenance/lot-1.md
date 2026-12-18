# Lot 1 — Estimation des interventions

PowerPlantPV 1.13.0 · Spécification à implémenter

## Périmètre du brouillon

Cette PR prépare la version 1.13.0 dans le descripteur, le README et le ChangeLog. Elle centralise les lots 2 à 6 avant intégration dans main. Le développement fonctionnel reste à réaliser.

## Objectif et décisions métier validées le 14/12/2026

- Ajouter un onglet **« Estimation des temps »** sur la fiche du contrat de maintenance, avec une ligne par centrale et par prestation : durée estimée de prestation (préparation et exécution, hors déplacement), effectif prévu, charge en heures-personnes calculée. Les valeurs sont modifiables manuellement.
- Distinguer durée estimée de prestation (référence pour le créneau planning), charge de travail (durée × effectif) et déplacements, traités séparément. Le parcours doit fonctionner sans LMDBZoning.
- **Modèle prédictif progressif** : lors de la saisie ou correction manuelle d'une durée estimée pour une prestation, enregistrer une observation avec les caractéristiques physiques et d’accès de la centrale détaillées ci-dessous. Pour une nouvelle centrale, suggérer une estimation fondée sur une médiane pondérée de cas comparables. Ne jamais écraser une valeur corrigée manuellement.
- Conserver les observations individuelles et des statistiques agrégées mises à jour lors des modifications, afin d'éviter un recalcul à chaque affichage et de permettre la correction d'anciennes données.
- **Apprentissage par entité Dolibarr par défaut** ; mutualisation inter-entités uniquement sur choix explicite de l'administrateur, en privilégiant les cas comparables (résidentiel vs grandes centrales professionnelles).
- **Deux sources distinctes d'observations en V1 :** estimations contractuelles validées et temps réels déclarés à la validation des rapports d'intervention de maintenance, lorsque leur rattachement à une centrale est certain. Ne pas confondre ces populations ni écraser les estimations par les réalisations ; préciser la stratégie de pondération lors de l'implémentation. Aucun chronomètre ni pointage supplémentaire dans Timesheet Week.
- Les temps réels sont saisis sur le rapport de maintenance par le signataire, en une seule saisie d'équipe ; pas de saisie individuelle par salarié ni d'obligation de créer une tâche Dolibarr par centrale.
- Ne pas imposer dès maintenant une grille de valeurs préétablies dans le dictionnaire. Le choix entre extrafields et champs dédiés reste technique et à arbitrer à l'implémentation.


## Historisation du modèle — décision métier du 14/12/2026

- En l'absence de données historiques comparables pour une prestation, laisser la durée suggérée vide et demander une première estimation manuelle. Cette saisie constitue la première observation du modèle.
- **Archiver les évolutions des durées et les recalculs prédictifs**, à l'image de l'historique des prix, afin de permettre une analyse ultérieure des dérives (ex. temps estimé de nettoyage par module doublant au fil des années).
- Conserver un historique **append-only** des événements pertinents : horodatage, entité, prestation, centrale/contrat concernés, ancienne et nouvelle valeur, unité, origine (saisie/correction/recalcul), version du modèle, nombre d'observations et paramètres ou référence du contexte ayant produit la prédiction. Préserver la traçabilité des corrections sans compter deux fois une observation remplacée dans les statistiques courantes.
- Conserver aussi des instantanés des agrégats recalculés (avec dates et périmètre), pour suivre l'évolution des estimations agrégées même si les caractéristiques du parc changent.
- **Pas d'interface d'analyse, d'alerte de dérive ni d'exploitation automatique des logs en V1** : uniquement la collecte et la conservation structurée, consultable techniquement pour un développement futur.
- À préciser techniquement : politique de rétention/volumétrie et modalités d'historisation des recalculs, pour éviter de journaliser inutilement chaque simple affichage.

### Recette supplémentaire

- Première prestation sans historique : suggestion vide, estimation manuelle enregistrée.
- Modification d'une durée : nouvelle valeur prise en compte dans l'agrégat courant et historique avant/après conservé.
- Recalcul prédictif : nouvelle statistique historisée, avec périmètre et date, sans écraser l'historique antérieur.


### Règle de correction et exploitation future — validée le 14/12/2026

- Pour un même enregistrement d'estimation (centrale × prestation × contrat), **la dernière durée validée remplace la précédente dans les statistiques courantes** ; une correction ne crée pas une nouvelle observation statistique. L'historique des valeurs successives est conservé intégralement, avec horodatage et contexte.
- Le principe d'affinement progressif est analogue à une moyenne actualisée, sans confondre les observations distinctes et les révisions d'une même observation.
- Historiser les **caractéristiques techniques pertinentes au moment de chaque estimation/recalcul** (ex. type de refroidissement d'onduleur, présence de ventilateurs et filtres lorsqu'ils sont renseignés), afin qu'une évolution future puisse expliquer une dérive par changement de technologie ou de méthode, et non seulement afficher une courbe.
- Préserver les unités et périmètres de mesure pour des comparaisons futures cohérentes (par onduleur, par module, par prestation ou par intervention) ; ne pas interpréter une durée globale comme une durée unitaire sans donnée explicite.
- **Hors périmètre V1 :** graphiques historiques, alertes et analyses causales avancées. La saisie obligatoire de l'équipe et de sa durée à la validation du rapport de maintenance constitue l'exception métier validée le 18/12/2026.

### Recette complémentaire

- Corriger 30 min en 60 min sur la même prestation : une seule observation active de 60 min dans les statistiques courantes, deux valeurs datées dans l'historique.
- Vérifier que l'historique permet de retrouver les attributs techniques présents lors du calcul, même s'ils changent ensuite sur la fiche centrale.


### Changement des caractéristiques techniques — décision validée le 14/12/2026

- Lorsqu'une caractéristique technique pertinente d'une centrale ou d'un équipement change (ex. remplacement d'onduleur), recalculer **une suggestion** de durée pour les prestations potentiellement concernées, en conservant la valeur actuellement retenue.
- Informer explicitement l'utilisateur du changement, de son impact potentiel et de la nouvelle durée proposée, avec possibilité **d'accepter ou de refuser**. Aucun remplacement automatique d'une durée déjà validée.
- En cas d'acceptation, actualiser l'estimation active de la prestation pour cette centrale ; cette valeur remplace l'ancienne dans les statistiques courantes et déclenche la mise à jour des agrégats, sans créer une seconde observation pour le même couple centrale/prestation/contrat. Conserver les anciennes et nouvelles valeurs, le motif technique et la décision dans l'historique.
- En cas de refus, conserver la durée validée et historiser la proposition et son refus, sans modifier les agrégats.
- À préciser lors du développement : liste des changements techniques déclencheurs, gestion des propositions répétées et affichage des suggestions si plusieurs prestations sont affectées.

### Recette complémentaire

- Remplacement d'onduleur : afficher ancienne durée et nouvelle suggestion, sans changement tant que l'utilisateur n'a pas accepté.
- Acceptation : mise à jour de l'estimation active et des agrégats une seule fois, historique conservé.
- Refus : estimation active et agrégats inchangés, décision tracée.


### Validation de plusieurs suggestions — décision métier du 14/12/2026

- Si un changement technique affecte plusieurs prestations, présenter une liste des suggestions **par prestation**, avec durée actuelle, durée proposée, écart et motif du recalcul.
- Permettre **accepter/refuser individuellement** chaque proposition, ainsi qu'une action de masse **« Tout accepter »** (avec confirmation). Ne jamais appliquer automatiquement des propositions non validées.
- S'inspirer du parcours ergonomique déjà utilisé par le module **DynamicPrices** pour les mises à jour de prix fournisseurs dans les commandes ; inspecter son implémentation avant de réutiliser ses composants ou conventions, sans supposer une API identique.
- Appliquer et historiser chaque décision indépendamment ; seules les propositions acceptées modifient les estimations actives et les agrégats prédictifs.
- Recette : plusieurs prestations concernées ; accepter l'une, refuser l'autre, puis vérifier valeurs, agrégats et historiques ; tester l'action « Tout accepter ».


### Déclenchement des propositions à la revalidation de la centrale — décision du 14/12/2026

- **Ne pas afficher la modale à chaque édition de matériel.** L'utilisateur peut passer une centrale en brouillon pour modifier/remplacer plusieurs composants.
- Au moment de la transition **brouillon → validé**, comparer les composants et caractéristiques pertinents à l'état précédemment validé, puis identifier les prestations des contrats de maintenance liés à cette centrale potentiellement affectées.
- Avant de finaliser la revalidation, afficher une **modale récapitulative** (inspirée de DynamicPrices) indiquant les changements matériels, les contrats concernés (numéro/référence), les prestations, l'estimation retenue actuelle, la nouvelle suggestion, l'écart et la justification du recalcul.
- L'utilisateur choisit d'accepter/refuser chaque suggestion, avec option « Tout accepter » ; les durées validées ne changent pas sans accord. Historiser les décisions et recalculer les agrégats uniquement pour les propositions acceptées.
- Si aucun changement pertinent ni aucune prestation affectée, pas de modale superflue. Éviter de reproposer les mêmes écarts après leur traitement sans nouvelle modification pertinente.
- **Point technique à vérifier dans le code avant implémentation :** cycle exact des statuts de centrale et hook de validation, ainsi que comportement transactionnel en cas d'annulation de la modale ou d'échec de validation. Ne pas supposer que le workflow décrit est déjà implémenté tel quel.
- Recette : modifier plusieurs composants en brouillon sans modale ; à la revalidation, afficher une seule synthèse pour les contrats liés ; décisions individuelles ; aucune modification d'estimation en cas de refus ; revalidation sans changement sans modale.


### Fermeture de la modale sans action — décision validée le 14/12/2026

- **Ne jamais bloquer la revalidation de la centrale** à cause de suggestions d'estimation non traitées.
- Si l'utilisateur ferme la modale, l'ignore ou ne choisit aucune proposition, **conserver toutes les estimations existantes** (statu quo), sans mise à jour des statistiques prédictives ; la centrale peut néanmoins être revalidée.
- Les modifications techniques de la centrale et sa validation restent indépendantes de l'acceptation des durées proposées. Prévoir une action explicite « Conserver les estimations actuelles » et un comportement équivalent à la fermeture.
- Historiser, si pertinent, le fait que des suggestions n'ont pas été appliquées, sans le confondre avec une acceptation.
- Recette : fermer la modale sans décision ; centrale revalidée, estimations et agrégats inchangés, aucune erreur bloquante.

### Mutualisation des prestations regroupées — décision validée le 14/12/2026

- Conserver les estimations individuelles indépendantes. Proposer initialement leur somme pour les prestations réalisées ensemble sur une même centrale.
- Permettre à l'utilisateur de saisir une durée globale différente pour tenir compte des opérations communes. Ne jamais redistribuer artificiellement l'écart entre les prestations ni modifier leurs observations individuelles.
- Apprendre séparément un coefficient statistique de mutualisation par combinaison exacte de prestations (A+B+C distincte de A+C+D), indépendamment de leur ordre, sur des cas comparables et selon les règles d'isolation par entité déjà définies.
- Exemple : 2 + 3 + 5 = 10 h théoriques ; 8 h retenues donnent un coefficient de 0,8 (gain de 20 %). Historiser la combinaison, les durées individuelles de référence, le total théorique, le total retenu, le coefficient et le contexte. Une correction remplace l'observation globale active sans doublon, tout en conservant son historique.
- Sans observation comparable pour la combinaison, proposer la somme simple si toutes les durées sont renseignées ; ne pas assimiler une durée manquante à zéro. Les suggestions restent modifiables et seules les valeurs globales explicitement retenues alimentent cet apprentissage. Les observations réelles globales restent séparées de l'apprentissage des durées individuelles ; aucun déplacement intégré.
- Recette : vérifier le calcul 10 h → 8 h, l'absence de modification des statistiques individuelles, l'indépendance des combinaisons, l'invariance à l'ordre, le comportement sans historique et la correction sans doublon.
- Appliquer les principes de pondération, de récence et de fiabilité détaillés ci-dessous aux observations de mutualisation également, sans mélanger les combinaisons.

### Reconduction et revalorisation des contrats — décision du 14/12/2026

- Ne pas modifier automatiquement les estimations ou conditions commerciales des contrats existants à tacite reconduction du seul fait de leur renouvellement.
- Prévoir une tâche planifiée mensuelle produisant un récapitulatif des contrats approchant leur échéance de décision (tenir compte du préavis de dénonciation lorsqu'il est applicable et renseigné), avec un plan indicatif de revalorisation : références, échéances, durées actuelles et suggérées, écarts et impact potentiel sur la charge. Aucune modification automatique des tarifs ou des contrats.
- L'utilisateur décide de reconduire en l'état ou d'engager une renégociation/dénonciation selon les conditions contractuelles.
- Aucun envoi ni notification si aucun contrat n'est concerné. Prévoir des destinataires configurables par entité et les canaux décrits ci-dessous. Horizon d'anticipation et calcul financier éventuel à préciser.
- Recette : vérifier le récapitulatif mensuel, l'absence d'envoi sans contrat concerné et l'absence de modification automatique.

## Critères physiques et contexte des estimations — décisions complémentaires

- Ne pas utiliser la puissance crête (kWc) comme critère de comparaison du modèle V1 : l'évolution du rendement des modules rend ce rapprochement trompeur. La conserver éventuellement comme métadonnée existante, sans poids prédictif.
- Exploiter automatiquement la composition réelle de la centrale à partir des produits Dolibarr liés, de leurs quantités, catégories photovoltaïques et caractéristiques disponibles : nombre de modules, type d'intégration/toiture, nombre et types d'onduleurs (y compris micro-onduleurs si présents), nombre de coffrets par catégorie (AC, DC, coupure, TDPV, etc.). Exploiter la surface ou autres attributs techniques déjà disponibles lorsqu'ils sont pertinents pour la prestation. Ne pas imposer de ressaisie des équipements ni de formulaire déclaratif redondant.
- Pondérer les caractéristiques selon la prestation : modules, intégration et accès pour le nettoyage ; onduleurs et coffrets par catégorie pour la maintenance électrique, par exemple. Ne pas confondre quantité inconnue et zéro ; utiliser les catégories existantes sans double comptage.
- Décrire les conditions d'accès sur la centrale, en réutilisant les champs existants : accès libre, sur demande, rendez-vous avec propriétaire/locataire, accompagnement ou horaires imposés, contraintes physiques et moyens d'accès lorsqu'ils sont connus. Ajouter seulement les champs indispensables. Apprendre leur incidence sur les durées à partir des observations, sans coefficient de durée arbitrairement imposé dans un dictionnaire.
- En V1, retenir une estimation globale moyenne représentative des prestations sur l'année, intégrant préparation administrative et travail technique, sans saisies séparées. Exclure les trajets. Distinguer durée par occurrence et charge annuelle selon la fréquence contractuelle ; préciser la convention de stockage à l'implémentation pour éviter tout double comptage et conserver un créneau de planification cohérent.
- Pour le chiffrage commercial des déplacements, compter un aller-retour indépendant depuis l'agence de rattachement de la centrale pour chaque visite. L'optimisation ultérieure des tournées est un gain interne de production, non une réduction prévisionnelle du déplacement facturé. Utiliser LMDBZoning si disponible, sans rendre ce module obligatoire ni inventer de trajet lorsque les données manquent. Ne jamais intégrer les trajets au modèle d'estimation des prestations.

## Modèle statistique, fiabilité et valeurs atypiques

- Utiliser une **médiane pondérée par la similarité** des observations comparables, pour réduire l'influence des valeurs extrêmes sans les supprimer. Accorder davantage de poids aux cas techniquement proches et récents, avec une décroissance temporelle progressive ; conserver les observations anciennes et leur historique sans expiration automatique.
- Ne pas transformer une suggestion générée en observation supplémentaire du seul fait de son affichage. Respecter les règles de saisie, de correction et d'acceptation explicite prévues plus haut.
- Sans cas comparable, ne pas inventer d'estimation ; avec peu de cas, permettre une suggestion assortie d'une fiabilité faible. Calculer l'indice à partir du nombre d'observations exploitables, de leur similarité, de leur dispersion et de leur récence.
- Présenter un **indice de fiabilité qualitatif**, sous forme de jauge rouge → jaune → verte, sans pourcentage ni score chiffré exposé à l'utilisateur. Il traduit la solidité de l'échantillon d'estimations comparables, pas une probabilité d'exactitude mesurée sur les temps réellement constatés. Aucun indice artificiel en l'absence de suggestion.
- Lors d'une saisie atypique au regard des données comparables, signaler l'écart de manière non bloquante, permettre à l'utilisateur de corriger ou confirmer. Si confirmée, la valeur est conservée et intégrée au modèle comme toute estimation valide ; ne pas écarter automatiquement les valeurs extrêmes. Distinguer cette alerte des erreurs de saisie intrinsèquement invalides ; ne pas déclencher d'alerte statistique faute d'historique suffisant.
- Prévoir des valeurs par défaut opérationnelles et des réglages avancés par entité pour les pondérations, la décroissance temporelle, les seuils de détection et le calcul de la jauge. L'administrateur n'a pas à configurer ces paramètres pour que le module fonctionne. Documenter les valeurs retenues, les bornes, le traitement des données absentes et la version des paramètres afin de rendre les calculs historiques explicables. Les valeurs numériques exactes seront fixées et testées lors de l'implémentation.

## Notifications et intégration facultative de NotifHub

- Pour le récapitulatif mensuel des échéances et propositions de revalorisation, permettre de choisir par entité le canal : notifications natives Dolibarr (courriel via le mécanisme de notification), NotifHub si installé et activé, ou les deux. Utiliser les événements et les réglages de notification appropriés ; destinataires configurables, sans envoi si aucun contrat n'est concerné.
- Vérifier les mécanismes natifs compatibles avec Dolibarr v20 et l'interface d'intégration réelle de NotifHub avant développement ; ne pas supposer une API. NotifHub est une intégration facultative, jamais une dépendance obligatoire. Le canal natif reste disponible sans NotifHub. Prévenir les doublons lors des relances de tâche, indépendamment du choix volontaire des deux canaux.
- Le signalement de saisie atypique reste immédiat et non bloquant dans l'interface ; la jauge ne déclenche pas à elle seule une alerte de dérive historique (hors périmètre V1).

### Recette complémentaire

- Comparer deux centrales de puissance similaire mais de nombres de modules différents : privilégier la composition physique et non les kWc.
- Vérifier les quantités de produits et les catégories de coffrets, les données manquantes, les conditions d'accès et les critères propres à chaque prestation.
- Vérifier qu'une médiane pondérée reste robuste face à une valeur extrême, que les cas proches et récents pèsent davantage, et que les observations anciennes restent conservées.
- Tester l'absence d'historique, un échantillon faible et des cas nombreux et concordants ; vérifier une jauge qualitative sans chiffres trompeurs.
- Tester une estimation atypique corrigée puis une estimation atypique confirmée : absence de blocage, conservation et apprentissage uniquement de la valeur retenue.
- Vérifier les paramètres par défaut, l'isolation des réglages par entité et l'historisation de leur version.
- Vérifier le chiffrage des allers-retours par agence indépendamment des tournées optimisées.
- Tester le récapitulatif mensuel avec notification native seule, NotifHub seul, les deux, NotifHub absent, absence de contrat concerné et relance de tâche sans doublon.

## Recette à réaliser

- Avec 2 techniciens et 3 h de prestation planifiée, réserver 3 h et compter 6 h de travail hors déplacement.
- Contrat multi-centrales et multi-prestations : estimations indépendantes et total par centrale.
- Suggestion calculée puis correction manuelle : la correction reste prioritaire.
- Modification d'une observation : agrégats actualisés sans doublon.
- Isolation des données entre entités par défaut ; mutualisation seulement après activation explicite.
- Sur les rapports d'intervention de maintenance : intervenants réellement présents et durée globale d'équipe obligatoires à la validation, avec calcul des heures-personnes hors déplacement ; brouillon autorisé sans ces données.
- Vérifier le parcours sans LMDBZoning.

## Contrôles effectués (brouillon initial)

Diff Git vérifié. Syntaxe du descripteur vérifiée sous PHP 8.4.22.

**Statut : spécification actualisée, développement fonctionnel restant à réaliser.**

## Intégration

Les cinq branches filles ciblent le lot 1. La version reste inchangée sur ces branches. Intégrer les lots avant de proposer la version complète sur `main`.

1. Estimation des interventions
2. Carte des maintenances à prévoir
3. Tournée journalière
4. Planification sur plusieurs jours
5. Programmation des interventions
6. Comparaison du prévu et du réalisé


## Arbitrages finaux du 18/12/2026 — statistique et validation globale du rapport

### Modèle prédictif et jauge

- **Priorité à la pertinence plutôt qu'au volume** : deux observations sur des centrales presque identiques peuvent peser davantage que cinquante observations sur des centrales éloignées techniquement ; la fiabilité reste faible si l'échantillon proche est réduit.
- Les observations récentes pèsent davantage que les anciennes, sans suppression ni péremption automatique. Les temps réellement constatés, lorsqu'ils sont fiables et attribuables, doivent progressivement avoir davantage de poids que les estimations contractuelles ; conserver séparément leurs origines et leurs historiques pour éviter tout double comptage.
- Conserver la **médiane pondérée** par la comparabilité, la récence et la qualité/origine des observations. La jauge qualitative rouge → jaune → verte reflète le nombre de cas comparables, leur proximité, la dispersion des durées et leur récence ; ne pas afficher de faux pourcentage de précision.
- Les coefficients numériques, seuils d'atypie et bornes de jauge auront des valeurs par défaut documentées et seront configurables par entité ; leur calibration et les tests restent à réaliser à l'implémentation.

### Rapport multi-centrales : validation et signature uniques

- Le **rapport de maintenance est un objet global**, même s'il contient plusieurs centrales. La saisie des intervenants réellement présents et de la durée se fait **pour chaque centrale**, et le PDF détaille ces informations par centrale.
- Il n'y a **qu'une seule validation finale et une seule signature pour le rapport entier**. Si une seule centrale manque d'intervenants ou de durée, bloquer la finalisation et la signature du rapport complet, avec identification claire des sections incomplètes.
- Le brouillon demeure enregistrable à tout moment avec des sections incomplètes. Aucune validation ou signature partielle par centrale ; toutes les observations réelles sont enregistrées à partir de la validation du rapport global, chacune rattachée à sa centrale.
- Recette : deux centrales, l'une complète et l'autre incomplète → brouillon autorisé, signature globale refusée ; une fois les deux complètes → signature unique autorisée, PDF détaillé par centrale et deux observations distinctes.

## Compléments métier validés le 18/12/2026 — contrats et temps réels

### Éligibilité des estimations contractuelles

- Alimenter le modèle uniquement depuis les contrats Dolibarr **validés ou clôturés** et des estimations renseignées et exploitables ; une durée absente n'est jamais égale à zéro.
- Exclure brouillons, annulés et abandonnés du calcul ; conserver les estimations écartées dans l'historique lorsqu'elles existent. Ne pas inventer un statut natif « signé » : vérifier le cycle réel de Dolibarr.
- Une reconduction tacite à l'identique ne crée aucune nouvelle observation. Une correction d'une même estimation remplace sa version active, tout en préservant les versions précédentes dans l'historique.

### Rapports d'intervention : équipe réellement présente

- Un rapport de maintenance peut regrouper **plusieurs centrales**, même sous un même contrat. Prévoir une section indépendante par centrale, avec intervenants réellement présents et durée propre à chacune. Chaque centrale produit son observation statistique distincte ; le total du rapport n'est qu'une agrégation, jamais une observation supplémentaire.\n- À la **validation/clôture du rapport de maintenance**, rendre obligatoires la sélection des utilisateurs Dolibarr réellement présents et la durée globale de présence de l'équipe, **hors déplacement**. En brouillon, la saisie reste facultative ; si les champs manquent à la validation, afficher un message explicite et empêcher cette validation.
- Déduire le nombre d'intervenants de la liste (ne pas le saisir une seconde fois) et calculer la charge réelle en heures-personnes = nombre d'intervenants × durée d'équipe, sous l'hypothèse explicite d'une présence commune sur toute la durée. Conserver durée calendaire, effectif et charge séparément.
- Pour chaque centrale, afficher sous le sélecteur « Intervenants » les noms des intervenants de sa dernière intervention connue et une action facultative **« Reprendre cette équipe »**. Aucun préremplissage automatique ni modale ; la reprise ne se produit qu'au clic, reste entièrement modifiable et ne copie jamais la durée. En l'absence d'historique, ne rien suggérer. Ne pas confondre cette aide avec le planning du jour.\n- La **liste déclarée dans le rapport est la source de vérité**, distincte du créateur et du signataire. Ni le créateur ni le signataire ne sont comptés comme intervenants sauf s'ils figurent explicitement dans cette liste ; le signataire peut être présélectionné mais doit pouvoir être retiré.
- À la validation, synchroniser les **contacts/adresses de la fiche d'intervention au rôle « intervenant »** avec cette liste : ajouter les présents manquants, retirer de ce rôle les personnes prévues mais absentes, préserver explicitement les rôles **« Client »** et **« Responsable technique »**, y compris lorsqu'une même personne cumule plusieurs rôles. Les trois rôles métier identifiés sont « Intervenant », « Client » et « Responsable technique » ; vérifier leurs identifiants techniques dans le code. Rejouer la synchronisation après correction autorisée du rapport.
- Historiser un instantané de l'équipe et des temps à chaque validation, puis toute correction (ancienne/nouvelle valeur, date, auteur). Pour une même fiche, une seule version corrigée est active dans les statistiques ; les interventions successives demeurent des observations distinctes.
- Une fiche multi-prestations ne fournit qu'une observation **globale** de temps réel : aucune ventilation fictive entre prestations individuelles. Les temps réels non attribuables sans ambiguïté à une centrale ne participent pas aux statistiques détaillées.
- Les analyses futures pourront comparer les durées selon les équipes ou utilisateurs sur des interventions comparables, sans conclure à une performance individuelle sur la seule vitesse ; tenir compte de la complexité, des conditions et de la qualité, et réserver l'accès aux personnes autorisées.

### Intégration et vérifications techniques préalables

- Les tâches sont créées manuellement dans les projets Dolibarr et leurs temps saisis dans Timesheet Week. Un projet ou un contrat peut regrouper plusieurs centrales ; ne pas en déduire automatiquement une centrale ni imposer une modification de Timesheet Week.
- **Clarification métier du 18/12/2026 :** les fiches/suivis sont rattachés aux centrales concernées, mais un **même rapport** peut contenir plusieurs centrales. Vérifier dans le code la granularité exacte fiche/rapport/ligne de suivi et adapter la saisie par centrale sans supposer un rapport mono-centrale. Vérifier également les rôles natifs de contacts/adresses et le parcours réel de validation/signature/correction avant d'implémenter la synchronisation.
- Si le lien fiche → centrale n'est pas univoque, ne pas attribuer arbitrairement le temps à une centrale ; prévoir un rattachement explicite adapté au parcours existant.

### Recette complémentaire

- Contrat validé, clôturé, brouillon, abandonné : seules les observations éligibles alimentent le modèle ; durée vide exclue ; reconduction identique sans doublon.
- Rapport en brouillon incomplet autorisé ; validation sans équipe ou durée refusée ; validation complète acceptée et charge calculée correctement.
- Créateur ou signataire absent de l'équipe déclarée : ne pas l'ajouter artificiellement ; contacts « intervenant » synchronisés et autres rôles préservés.
- Correction après clôture : historique avant/après conservé, contacts resynchronisés et une seule observation active ; plusieurs interventions successives conservées.
- Rapport multi-centrales : saisie et validation par centrale, équipes éventuellement différentes, durées indépendantes, observations distinctes ; reprise facultative de la dernière équipe de chaque centrale sans copier les durées.\n- Rapport multi-prestations ou fiche sans centrale univoque : aucune ventilation artificielle des temps.
