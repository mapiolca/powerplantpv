# LMDBWeather — cahier des charges et point de reprise

> Statut : **spécification uniquement, aucun développement engagé**. Document temporairement hébergé dans PowerPlantPV ; à transférer dans le futur dépôt `mapiolca/lmdbweather`. Date : 2026-12-23.

## 1. Objectif et périmètre

Créer un module Dolibarr autonome **LMDBWeather** (nom anglais, utilisable internationalement), fournisseur transversal de prévisions météorologiques géolocalisées. Il ne doit dépendre ni de PowerPlantPV ni de LMDBZoning. PowerPlantPV exploite les données pour la planification des maintenances (PR #77), mais conserve ses propres règles métier.

**Responsabilités :**
- LMDBWeather : fournisseurs météo, coordonnées, prévisions, normalisation, cache, rafraîchissement, API PHP réutilisable.
- LMDBZoning : localisation, distances, temps routiers et optimisation des trajets.
- PowerPlantPV : contraintes météorologiques **par prestation**, évaluation de faisabilité, planification, reports et alertes métier.
- NotifHub : canal de diffusion optionnel, sous réserve de vérifier ses interfaces réelles.

## 2. Fonctionnalités requises — LMDBWeather

- [ ] Module Dolibarr installable/désinstallable proprement, compatible avec les versions Dolibarr cibles à confirmer (viser Dolibarr 24 sans supposer la compatibilité).
- [ ] Configuration administrateur : fournisseur, clés API si nécessaires, unités, fuseau horaire, pays/langue, fréquence de mise à jour, durée du cache, horizon maximal et journalisation.
- [ ] Adaptateur de fournisseur météo interchangeable ; évaluer Open-Meteo et Météo-France (couverture internationale, licences, quotas, granularité, disponibilité et coûts à vérifier).
- [ ] Récupération de prévisions horaires par latitude/longitude et intervalle de dates ; inclure température, précipitations/probabilité, vent et rafales, orages si disponibles, humidité si disponible.
- [ ] Normalisation des champs, unités et heures ; indiquer explicitement les données absentes, la source, l'heure de publication et la fraîcheur des prévisions.
- [ ] Gestion de la géolocalisation à partir de coordonnées GPS ; stratégie de repli explicite si coordonnées indisponibles, sans supposer qu'une adresse est fiable.
- [ ] Cache persistant, déduplication des appels, invalidation et rafraîchissement, respect des limites et quotas des fournisseurs.
- [ ] Gestion des erreurs : indisponibilité API, dépassement quota, réponses incomplètes, données périmées ; ne jamais présenter une absence de données comme « météo favorable ».
- [ ] Service/API PHP interne documenté : `getForecast(lat, lon, from, to, granularity)` (signature indicative à stabiliser) ; objets de réponse versionnés et stables.
- [ ] Tâches planifiées Dolibarr pour actualiser les prévisions nécessaires ; pas de dépendance à la navigation de l'utilisateur.
- [ ] Permissions Dolibarr, protection des secrets, validation des entrées, requêtes HTTP sécurisées, logs sans identifiants sensibles.
- [ ] Internationalisation FR/EN au minimum, unités configurables, dates et fuseaux corrects.
- [ ] Interface minimale d'administration et de diagnostic (test fournisseur, dernier rafraîchissement, erreurs, quotas si disponibles).
- [ ] Documentation d'installation, configuration, dépendances, contrats d'API, exemples d'intégration et procédure de migration vers son propre dépôt.

## 3. Intégration PowerPlantPV — PR #77

### Tournées et reports
- [ ] Sélection manuelle des centrales à maintenir, suggestions de centrales proches avec maintenances à prévoir.
- [ ] Optimisation du **temps routier** (pas seulement kilomètres), boucle **dépôt → centrales → dépôt**, respect des horaires des équipes, durées des prestations et contraintes clients.
- [ ] Si la sélection ne tient pas dans une journée : afficher durée estimée (interventions, trajets et retour), proposer **plusieurs jours**, **réviser la sélection**, ou **sous-ensemble conseillé**.
- [ ] Critères d'arbitrage choisis par l'utilisateur : proximité, échéance de maintenance, météo ; aucune priorité métier imposée en dur.
- [ ] Une tournée commencée ne se réoptimise pas intégralement automatiquement. Une fiche validée mais non exécutée, non signée et non clôturée peut être retirée et réaffectée.
- [ ] Conserver identifiant/historique de fiche, centrale et contrat ; mettre à jour rattachement `element_element`, horaires, intervenants et `ActionComm` existant sans doublon.
- [ ] Sans nouvelle date, remettre la fiche dans « à replanifier ». Une intervention reportée ne compte pas comme maintenance réalisée ; fiches signées/clôturées figées.

### Météo liée aux prestations
- [ ] Contraintes configurables **par type de prestation**, et non simple statut météo de la centrale : exemple contrôle d'onduleur en local technique versus nettoyage de modules en toiture.
- [ ] Croiser les prévisions **à l'heure prévue** avec les prestations et conditions d'accès ; seuils pluie, vent/rafales, orage, température et humidité selon pertinence.
- [ ] Différencier météo favorable, défavorable et risque sécurité ; les seuils et procédures de l'entreprise prévalent, avec évaluation sur site.
- [ ] Avant validation : avertir et proposer report/remplacement par intervention compatible. Après validation : signaler le risque et proposer maintien, report intégral ou réalisation partielle.
- [ ] **Aucune modification automatique** d'une tournée validée ou annulation d'intervention : arbitrage humain. La réalisation partielle peut engendrer un second déplacement ; ne pas la privilégier automatiquement.
- [ ] Lors d'un report : conserver la fiche et synchroniser la planification et l'agenda, sans déclarer la maintenance réalisée.

### Horizons et alertes
- [ ] Lors de la planification lointaine (ex. 30 jours), afficher une tendance **seulement si le fournisseur la propose**, avec incertitude et sans fausse précision horaire.
- [ ] Surveillance active des interventions programmées sur **7 jours glissants**, configurable, vigilance renforcée à **48 h**.
- [ ] Contrôle périodique **2 fois par jour** via tâche planifiée Dolibarr, indépendant des sessions utilisateur.
- [ ] Alerte détaillée : centrale, date/heure, prestations concernées, motif, intensité, lien direct vers la fiche.
- [ ] Canaux : notification dans Dolibarr selon mécanisme disponible, courriel configurable et intégration optionnelle NotifHub après validation de son API.
- [ ] Anti-doublons et cycle d'état : alerter à l'apparition, aggravation et disparition d'un risque ; conserver l'historique et les décisions utilisateur.
- [ ] Les alertes n'entraînent jamais de report automatique.

## 4. Architecture indicative

- `core/modules/modLMDBWeather.class.php` : déclaration module, permissions, configuration, tâches planifiées.
- `class/` ou `lib/` : modèles de prévisions normalisées, adaptateurs fournisseurs, service météo, cache et erreurs.
- `admin/` : configuration, vérification de connexion et état du cache.
- `langs/fr_FR/`, `langs/en_US/` : traductions.
- `sql/` : tables de cache/état uniquement si justifiées, avec migration et désinstallation maîtrisées.
- `test/` : tests unitaires des adaptateurs, normalisation, cache, quotas, fuseaux et intégrations.

Les noms de classes et dossiers sont indicatifs : les aligner sur les conventions Dolibarr réellement utilisées avant implémentation. Prévoir une interface fournisseur stable et éviter les accès directs aux tables d'autres modules.

## 5. Sécurité, qualité et exploitation

- [ ] Examiner les licences et conditions d'usage des données météo (y compris redistribution/cache).
- [ ] Éviter les secrets dans Git, les logs et les réponses d'API.
- [ ] Tester les indisponibilités, latences, quotas, erreurs réseau, changement d'heure, données manquantes et prévisions révisées.
- [ ] Tester les sites proches mais de conditions différentes, les interventions multi-prestations et les risques modifiés entre deux contrôles.
- [ ] Tester les notifications sans doublons, le maintien/report manuel et la non-modification des fiches signées.
- [ ] Prévoir configuration et suivi des tâches planifiées, diagnostics et stratégie de repli.
- [ ] Aucun seuil météo ne vaut autorisation de travail ; l'évaluation des risques et les règles de sécurité restent déterminantes.

## 6. Ordre de réalisation proposé

1. Valider les versions Dolibarr, les interfaces de PowerPlantPV/NotifHub, les licences et les fournisseurs météo.
2. Créer le dépôt autonome privé `mapiolca/lmdbweather`, puis y transférer ce document.
3. Développer le socle module, configuration, fournisseur météo et normalisation.
4. Ajouter cache, tâches planifiées, API PHP, gestion des erreurs et tests.
5. Intégrer les règles par prestation et la consultation météo à la planification de la PR #77.
6. Ajouter surveillance sur sept jours, notifications, anti-doublons et décisions de report.
7. Recette fonctionnelle, sécurité, documentation et publication éventuelle après validation.

## 7. Points à confirmer

- Fournisseur initial, coûts/quota et couverture internationale ; horizon réel de prévision exploitable.
- Versions Dolibarr/PHP minimales et stratégie de compatibilité.
- Interface réelle de NotifHub et mécanisme de notification native.
- Seuils de sécurité par prestation, profils d'accès (toiture/sol/local), responsabilités de validation.
- Horaires et fréquence des alertes, destinataires, escalade, conservation des historiques.
- Emplacement et signature définitive de l'API PHP ; format du cache et migrations.

**Décision de cadrage :** LMDBWeather fournit les données météorologiques ; PowerPlantPV décide des impacts métier et propose des actions sans les exécuter automatiquement.
