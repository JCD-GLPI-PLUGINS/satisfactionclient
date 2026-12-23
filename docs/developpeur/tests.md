---
title: Tests et CI
parent: Documentation développeur
nav_order: 3
---

# Tests et CI

Le workflow `.github/workflows/ci.yml` tourne à chaque poussée sur la branche (`GLPI_11` ou `GLPI_12`), sur les
demandes de fusion, et à la demande (*workflow_dispatch*), sur GitHub. Quand Actions est coupé dans
le dépôt, les mêmes contrôles se lancent à la main avant publication.

| Tâche | Ce qu'elle vérifie |
|---|---|
| **Syntaxe** | `php -l` sur chaque fichier, PHP 8.2 à 8.5 (GLPI 11) ou 8.3 à 8.5 (GLPI 12). |
| **GLPI — installation** | Vrai GLPI sur MariaDB, plugin installé et activé. |
| **GLPI — mise à jour** | Même chose en partant de la dernière version publiée de la branche, puis `plugin:install --force`. |
| **Chargement des classes** | `.github/ci/load_classes.php` : chaque classe chargée contre le code de GLPI (une propriété typée mal redéclarée ne se voit qu'ainsi). |
| **Parcours des pages** | `.github/ci/smoke.py` : pages de GLPI et du plugin ; échoue sur une erreur 500 ou une ligne nouvelle dans `php-errors.log`. |
| **Règles du plugin** | `.github/ci/test_regles.php` (ci-dessous). |

## Le test des règles

| Règle | Contrôle |
|---|---|
| Installation | Pas de colonne DATETIME ; les tables des enquêtes et de la fréquence, les colonnes `channel` / `requests_id` des réponses et les réglages existent ; action automatique `sendsurveys`, droit `plugin_satisfactionclient_answer` et modèles de notification créés ; enquête par mail coupée au départ. |
| Modèles de mails | Neutres (ni logo, ni société, ni image), balises présentes ; ancien texte remplacé sur place, texte modifié gardé. |
| Lecture sans effet | Plus d'ajout de colonne pendant la lecture des questions ou des conditions (seule l'installation le fait). |
| Page publique | `public/survey.php` existe et ne demande pas de session. |
| Lien du plugin | La documentation, plus `example.invalid`. |
| Textes | Question par défaut accentuée ; plus de textes sans accents connus dans la configuration, les messages et les mails. |

## Les essais au navigateur

L'enquête se vérifie sur le GLPI 12 de test (notifications coupées : rien ne part), avec un compte *Self-Service*
fictif et des tickets fictifs :

1. fenêtre : contrôle des questions obligatoires, note basse → commentaire obligatoire, réponses et suivi
   d'approbation enregistrés ;
2. fréquence 1 sur 2 : le deuxième ticket s'approuve sans fenêtre, le troisième la rouvre ; **Passer** ;
3. la solution prépare le mail ; le client qui approuve avant d'y répondre a la fenêtre, et sa réponse annule le
   mail ; solution refusée (mail annulé), nouvelle solution (nouvelle enquête) ; clôture directe sans solution ;
   demandeur sans compte, domaine exclu, entité exclue ;
4. **Envoyer maintenant** (lien affiché), page du mail au téléphone, réponse unique, refus serveur d'une réponse
   incomplète ou hors échelle, liens faux ;
5. onglet du ticket : corriger, supprimer, lignes d'historique ; liste, fiche ; rendu du modèle de mail ;
6. GLPI 11 : mise à jour par **Configuration → Plugins**, chargement des classes contre le cœur 11.0.12, pages
   ouvertes sans erreur.

## Avant de publier

- `php -l` sur les fichiers touchés, puis chargement des classes (GLPI 11 **et** 12) ;
- fichiers en LF (`git ls-files --eol`) ;
- appliquer d'abord sur `GLPI_12`, puis sur `GLPI_11` (mêmes fichiers `inc/`, à la propriété typée près) ;
- monter `PLUGIN_SATISFACTIONCLIENT_VERSION` et écrire la section du `CHANGELOG.md` quand la base change ; les colonnes
  se déclarent dans `sql/install.php` (et `PluginSatisfactionclientConfig::COLUMNS` pour un réglage).
