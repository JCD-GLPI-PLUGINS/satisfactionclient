---
title: Accueil
nav_order: 1
permalink: /
---

# Satisfaction client

Satisfaction client est un plugin pour GLPI qui demande son avis au client **quand son ticket est résolu** :

- **dès la solution**, le client reçoit **un mail avec un lien** qui ouvre l'enquête, **sans compte GLPI** (envoi
  après le délai réglé) ;
- **le client approuve lui-même la solution** dans l'interface simplifiée : la même enquête s'ouvre au clic sur
  **Approuver**, s'il n'a pas déjà répondu au mail. La première réponse compte.

Les réponses sont rangées avec le ticket. Le technicien les lit dans l'onglet **Satisfaction** du ticket, le
responsable dans le plugin **Statistiques**, et une condition peut prévenir un responsable par mail quand une note
est basse.

![L'enquête, au moment d'approuver la solution](images/enquete.png)

## Par où commencer ?

| Vous êtes… | Lisez | Ce que vous y trouverez |
|---|---|---|
| **Utilisateur** : client, technicien, responsable | [Guide utilisateur](utilisateur/index.md) | Répondre à l'enquête, lire et corriger les réponses, suivre les enquêtes envoyées |
| **Administrateur** : vous installez et réglez le plugin | [Guide administrateur](administrateur/index.md) | Installation, droits, questions et conditions, réglages de l'enquête, mail, dépannage |
| **Développeur** : vous reprenez le code | [Documentation développeur](developpeur/index.md) | Architecture, parcours d'une réponse, données, tests, différences GLPI 11 / 12 |

## Le parcours d'une enquête, en une image

```mermaid
flowchart LR
    A["Solution ajoutée<br/>(ticket résolu)"] --> D["Mail au client<br/>lien sans compte"]
    A --> B{"Le client approuve<br/>dans GLPI ?"}
    B -->|"oui, pas encore répondu<br/>(interface simplifiée)"| C["Fenêtre d'enquête"]
    C --> E["Réponses rangées<br/>avec le ticket"]
    D --> E
    E --> F["Onglet Satisfaction<br/>du ticket"]
    E --> G["Plugin Statistiques"]
    E -->|"condition remplie<br/>(note basse…)"| H["Mail au responsable"]
```

Ce qui décide si une enquête est proposée : la **fréquence** (une enquête au premier ticket d'un client, puis un
ticket sur X), les **domaines** et les **entités exclus**, et le délai d'envoi du mail. Voir
[Quand demander l'avis](administrateur/reglages.md).

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.0.3 | `GLPI_11` |
| GLPI 12.0.x | 1.0.3 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures de cette documentation viennent d'une instance de
test : **toutes les données sont fictives** (clients, tickets, adresses, réponses).
