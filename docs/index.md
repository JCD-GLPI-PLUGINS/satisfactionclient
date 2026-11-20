---
title: Accueil
nav_order: 1
permalink: /
---

# Satisfaction client

Satisfaction client est un plugin pour GLPI qui demande son avis au client **quand son ticket est clos** :

- **le client approuve lui-même la solution** dans l'interface simplifiée : une courte enquête s'ouvre au clic sur
  **Approuver** ;
- **le ticket est clos autrement** (approuvé par un technicien, clos automatiquement par GLPI, passé à « Clos ») :
  le client reçoit **un mail avec un lien** qui ouvre la même enquête, **sans compte GLPI**.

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
    A["Ticket résolu"] --> B{"Qui clôt ?"}
    B -->|"le client approuve<br/>(interface simplifiée)"| C["Fenêtre d'enquête"]
    B -->|"un technicien approuve,<br/>GLPI clôt après X jours,<br/>ou passage à « Clos »"| D["Mail au client<br/>lien sans compte"]
    C --> E["Réponses rangées<br/>avec le ticket"]
    D --> E
    E --> F["Onglet Satisfaction<br/>du ticket"]
    E --> G["Plugin Statistiques"]
    E -->|"condition remplie<br/>(note basse…)"| H["Mail au responsable"]
```

Ce qui décide si une enquête est proposée : la **fréquence** (une enquête au premier ticket d'un client, puis un
ticket sur X), les **domaines** et les **entités exclus**, et les cas de clôture choisis par l'administrateur. Voir
[Quand demander l'avis](administrateur/reglages.md).

## Versions

| GLPI | Version du plugin | Branche |
|---|---|---|
| GLPI 11.0.x | 1.0.0 | `GLPI_11` |
| GLPI 12.0.x | 1.0.0 | `GLPI_12` |

Les écrans sont les mêmes dans les deux versions. Les captures de cette documentation viennent d'une instance de
test : **toutes les données sont fictives** (clients, tickets, adresses, réponses).
