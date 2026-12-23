---
title: Guide administrateur
nav_order: 3
has_children: true
permalink: /administrateur/
---

# Guide administrateur

Ce guide s'adresse à la personne qui **installe** et **règle** Satisfaction client. Il suppose de connaître GLPI
(profils, interface simplifiée, approbation des solutions, notifications, actions automatiques).

## Mise en route, dans l'ordre

| Étape | Où | Détail |
|---|---|---|
| 1. Installer (ou mettre à jour) et activer le plugin | Configuration → Plugins | [Installation](installation.md) |
| 2. Donner le droit aux profils | Administration → Profils, onglet **Satisfaction client** | [Droits](droits.md) |
| 3. Préparer les questions et leurs conditions | Configuration → Plugins → **Satisfaction client** | [Questions et conditions](configuration.md) |
| 4. Régler quand demander l'avis : fréquence, exclusions, « Passer », mail | Même page, cartes du haut | [Quand demander l'avis](reglages.md) |
| 5. Vérifier les notifications par mail de GLPI et la tâche automatique | Configuration → Notifications ; Configuration → Actions automatiques | [Quand demander l'avis](reglages.md#la-tâche-automatique) |

Après la mise à jour, **l'enquête par mail est désactivée** : aucun mail ne part avant que vous l'activiez.

## Les pages de ce guide

- [Installation et mise à jour](installation.md)
- [Droits par profil](droits.md)
- [Questions et conditions](configuration.md)
- [Quand demander l'avis](reglages.md) : fréquence, domaines et entités exclus, « Passer », enquête par mail, modèles de mails
- [Dépannage](depannage.md)
