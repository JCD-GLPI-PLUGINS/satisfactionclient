---
title: Architecture
parent: Documentation développeur
nav_order: 1
---

# Architecture

## Les fichiers

| Fichier | Rôle |
|---|---|
| `setup.php` | Version, bornes GLPI, crochets, page publique (`Firewall`, chemin sans état), classes à onglets, menu. |
| `hook.php`, `sql/install.php` | Installation, mise à jour (même code, sans perte) et désinstallation. |
| `inc/survey.class.php` | `PluginSatisfactionclientSurvey` : fenêtre et son script, rendu commun des questions (fenêtre et page), conditions côté serveur, enregistrement des réponses, mails des conditions. |
| `inc/request.class.php` | `PluginSatisfactionclientRequest` : enquêtes proposées (liste native), fréquence, clôture du ticket, tâche `sendsurveys`, modèle de notification, page publique. |
| `inc/answer.class.php` | `PluginSatisfactionclientAnswer` : onglet **Satisfaction** du ticket, corriger et supprimer des réponses. |
| `inc/profile.class.php` | `PluginSatisfactionclientProfile` : droit `plugin_satisfactionclient_answer`, onglet des profils. |
| `inc/question.class.php` | Questions : lecture, ajout, modification, ordre, contrôles (au moins une note active) ; échelle commune des notes (`commonScale`, `toScale`). |
| `inc/rule.class.php` | Conditions (affichage, obligation, mail) et opérateurs. |
| `inc/config.class.php` | Réglages (table `…_configs`, source unique `COLUMNS`) et entités exclues (configuration de GLPI). |
| `inc/mailqueue.class.php` | Mail par la file des notifications de GLPI, repli en envoi direct. |
| `front/config.form.php` | Page de configuration : réglages, texte, import / export, questions et conditions. |
| `front/request.php`, `front/request.form.php` | Liste et fiche des enquêtes. |
| `front/answer.form.php` | Corriger / supprimer depuis l'onglet du ticket. |
| `public/survey.php` | Page de l'enquête reçue par mail (`/plugins/satisfactionclient/survey.php?t=…`). |

## Crochets GLPI

| Crochet | Fonction | Effet |
|---|---|---|
| `post_show_item` | `PluginSatisfactionclientSurvey::postShowItem` | Ajoute la fenêtre et son script à la page d'un ticket résolu que l'utilisateur de l'interface simplifiée peut approuver, si `windowWanted()` le permet. |
| `item_add` (`ITILFollowup`) | `PluginSatisfactionclientSurvey::handleFollowupAdd` | Sur un suivi d'approbation (`_close`) venu de la fenêtre : réponses enregistrées (canal `window`) ou « Passer » noté, conditions de mail évaluées. |
| `pre_item_update` (`Ticket`) | `PluginSatisfactionclientRequest::preTicketUpdate` | Retient l'origine d'une clôture : GLPI retire `_auto_update` de la saisie avant `item_update`. |
| `item_update` (`Ticket`) | `PluginSatisfactionclientRequest::handleTicketUpdate` | Passage à « Clos » : approbation du client (laissée à la fenêtre, ou comptée pour la fréquence), sinon enquête par mail préparée par demandeur. |
| `change_profile` | `PluginSatisfactionclientProfile::initProfile` | Recharge le droit du profil en session. |
| `config_page` | — | Lien *Configurer* de la liste des plugins. |
| `menu_toadd` (`helpdesk`) | `PluginSatisfactionclientRequest` | **Assistance → Enquêtes de satisfaction**, avec le droit Lecture. |

## Le parcours d'une enquête

```mermaid
sequenceDiagram
    participant T as Technicien / GLPI
    participant G as GLPI (Ticket)
    participant S as Satisfaction client
    participant Q as File des notifications
    participant C as Client
    T->>G: clôture (approbation, délai, « Clos »)
    G->>S: pre_item_update (origine) puis item_update
    alt le client approuve lui-même
        S-->>C: la fenêtre a déjà répondu (ou compte pour la fréquence)
    else autre clôture, mail activé
        S->>S: une enquête « À envoyer » par demandeur dont c'est le tour
    end
    Note over S: action automatique sendsurveys
    S->>S: jeton aléatoire, gardé haché ; validité
    S->>Q: mail (modèle de notification)
    Q->>C: « Donner mon avis »
    C->>S: public/survey.php?t=… : réponses
    S->>S: contrôle serveur, réponses (canal mail), historique du ticket
    S->>Q: mails des conditions (note basse…)
```

## La fréquence

`glpi_plugin_satisfactionclient_frequencies` tient, par client (compte GLPI, ou adresse pour un demandeur sans
compte), le nombre de tickets clos depuis sa dernière enquête. `isTurn()` : pas de ligne (premier ticket) → oui ;
sinon `nb_since + 1 >= fréquence`. Une enquête proposée (fenêtre, « Passer » ou mail préparé) remet le compteur à
zéro (`markProposed()`) ; un ticket clos sans enquête l'incrémente (`countTicket()`).

## La page publique

`public/survey.php` est déclarée sans contrôle d'accès (`Firewall::STRATEGY_NO_CHECK`) et sans état de session
(`SessionManager::registerPluginStatelessPath`, ce qui la sort aussi du contrôle CSRF de GLPI 11). Tout le contrôle
est dans `PluginSatisfactionclientRequest::publicPage()` : jeton de 64 caractères hexadécimaux, recherché par son
empreinte SHA-256, enquête à l'état *Envoyée* et dans sa validité ; la réponse passe la ligne à *Répondue* par une mise
à jour conditionnelle (`status = 'sent'`), ce qui interdit une seconde réponse. Réponses nettoyées par type et
conditions rejouées côté serveur (`cleanAnswers()`), questions obligatoires exigées. En-têtes : `no-store`,
`noindex`, `no-referrer`, `X-Frame-Options: DENY`.

L'historique du ticket s'écrit sans session : l'horloge de GLPI (`glpi_currenttime`) est posée le temps de l'appel.
