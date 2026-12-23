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
| `inc/request.class.php` | `PluginSatisfactionclientRequest` : enquêtes proposées (liste native), fréquence, solution et clôture du ticket, tâche `sendsurveys`, modèles de mails (`defaultTemplate()`, `mailDefs()`, `templateMail()`), page publique. |
| `inc/answer.class.php` | `PluginSatisfactionclientAnswer` : onglet **Satisfaction** du ticket, corriger et supprimer des réponses. |
| `inc/profile.class.php` | `PluginSatisfactionclientProfile` : droit `plugin_satisfactionclient_answer`, onglet des profils. |
| `inc/question.class.php` | Questions : lecture, ajout, modification, ordre, contrôles (au moins une note active) ; échelle commune des notes (`commonScale`, `toScale`). |
| `inc/rule.class.php` | Conditions (affichage, obligation, mail) et opérateurs. |
| `inc/config.class.php` | Réglages (table `…_configs`, source unique `COLUMNS`) et entités exclues (configuration de GLPI). |
| `inc/mailqueue.class.php` | Mail par la file des notifications de GLPI, repli en envoi direct. |
| `inc/mailtemplate.class.php` | `PluginSatisfactionclientMailtemplate` : présentation des mails, suivi des modèles (à jour, livré avant, modifié), carte **Modèles de mails**, images en envoi direct. |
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
| `item_update` (`Ticket`) | `PluginSatisfactionclientRequest::handleTicketUpdate` | Solution ajoutée (« Résolu », ou « Clos » d'un coup) : enquête par mail préparée par demandeur (`reason` = `solved`). Solution refusée : mails `pending` et `sent` du ticket annulés. « Clos » après « Résolu » : rien de plus, sauf l'approbation du client sans fenêtre, comptée pour la fréquence quand le mail ne l'a pas déjà fait. « Clos » sans solution : mail si `mail_on_close` (`reason` = `closed`). |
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
    T->>G: solution (ticket « Résolu »)
    G->>S: item_update
    S->>S: mail activé : une enquête « À envoyer » par demandeur dont c'est le tour
    opt le client approuve lui-même avant d'avoir répondu au mail
        C->>S: fenêtre : réponse ou « Passer »
        S->>S: le mail du même client et de la même solution passe « Annulée »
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
compte), le nombre de tickets résolus depuis sa dernière enquête. `isTurn()` : pas de ligne (premier ticket) → oui ;
sinon `nb_since + 1 >= fréquence`. Une enquête proposée (fenêtre, « Passer » ou mail préparé) remet le compteur à
zéro (`markProposed()`) ; un ticket sans enquête l'incrémente (`countTicket()`). Avec l'enquête par mail active,
le tour d'un demandeur qui a une adresse se décide à la solution (`mailCovers()`) : la fenêtre ne le recompte pas, et
s'ouvre seulement si son mail attend encore une réponse (`mailWaiting()`).

## La page publique

`public/survey.php` est déclarée sans contrôle d'accès (`Firewall::STRATEGY_NO_CHECK`) et sans état de session
(`SessionManager::registerPluginStatelessPath`, ce qui la sort aussi du contrôle CSRF de GLPI 11). Tout le contrôle
est dans `PluginSatisfactionclientRequest::publicPage()` : jeton de 64 caractères hexadécimaux, recherché par son
empreinte SHA-256, enquête à l'état *Envoyée* et dans sa validité ; la réponse passe la ligne à *Répondue* par une mise
à jour conditionnelle (`status = 'sent'`), ce qui interdit une seconde réponse. Réponses nettoyées par type et
conditions rejouées côté serveur (`cleanAnswers()`), questions obligatoires exigées. En-têtes : `no-store`,
`noindex`, `no-referrer`, `X-Frame-Options: DENY`.

L'historique du ticket s'écrit sans session : l'horloge de GLPI (`glpi_currenttime`) est posée le temps de l'appel.
