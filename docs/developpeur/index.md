---
title: Documentation développeur
nav_order: 4
has_children: true
permalink: /developpeur/
---

# Documentation développeur

Pour qui reprend le code du plugin. Clé technique : `satisfactionclient` (dossier, tables) ; nom affiché :
« Satisfaction client ».

| Page | Contenu |
|---|---|
| [Architecture](architecture.md) | Fichiers, classes, crochets GLPI, parcours d'une enquête (schémas), page publique |
| [Données](donnees.md) | Tables, réglages, états d'une enquête, format d'export |
| [Tests et CI](tests.md) | Ce que vérifie la CI, les essais au navigateur, publier une version |

## En bref

- **Fenêtre** : ajoutée à la page du ticket (crochet `post_show_item`) dans l'interface simplifiée, pour un ticket
  résolu que l'utilisateur peut approuver, si c'est son tour. Son script intercepte le bouton **Approuver**
  (`add_close`), ouvre la fenêtre, puis recopie les réponses (ou le « Passer ») dans le formulaire d'approbation.
- **Clôture** : `pre_item_update` / `item_update` de `Ticket` repèrent le passage à « Clos » et son origine
  (approbation, clôture automatique, clôture directe). Hors approbation par le client, une enquête par mail est
  préparée pour chaque demandeur dont c'est le tour.
- **Envoi** : l'action automatique `sendsurveys` crée le lien (jeton gardé haché), met le mail en file par la file
  des notifications de GLPI, et fait expirer les liens.
- **Page publique** : `public/survey.php` (sans compte, sans état de session), mêmes questions et conditions, contrôlées
  aussi côté serveur.
- **Lecture** : onglet **Satisfaction** du ticket et liste native **Enquêtes de satisfaction**, derrière le droit
  `plugin_satisfactionclient_answer`.

## Deux branches, deux versions de GLPI

| Branche | GLPI | Version | Particularités |
|---|---|---|---|
| `GLPI_11` | 11.0.x | 1.0.0 | Branche par défaut ; `csrf_compliant`, jeton CSRF dans les formulaires, `include('../../../inc/includes.php')` en tête des pages `front/`, propriétés héritées sans type. |
| `GLPI_12` | 12.0.x | 1.0.0 | Propriétés typées (`public static string $rightname`), pas de jeton CSRF, API de GLPI 12. |

Toute correction se fait sur les **deux** branches ; les fichiers `inc/` sont les mêmes, à la propriété typée près.
