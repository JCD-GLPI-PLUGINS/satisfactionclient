---
title: Droits par profil
parent: Guide administrateur
nav_order: 2
---

# Droits par profil

**Où :** **Administration → Profils**, un profil de l'interface standard, onglet **Satisfaction client**.

![Le droit Satisfaction client d'un profil](../images/droits.png)

## Ce que donne chaque case

| Case | Ce qu'elle permet |
|---|---|
| **Lecture** | Voir l'onglet **Satisfaction** des tickets et la liste **Assistance → Enquêtes de satisfaction** (et sa fiche). |
| **Mettre à jour** | Corriger une réponse dans l'onglet du ticket ; **Envoyer maintenant** ou **Annuler l'envoi** d'une enquête à envoyer. |
| **Supprimer définitivement** | Supprimer les réponses d'un client sur un ticket ; supprimer de la liste les enquêtes sans réponse. |

Chaque correction et chaque suppression s'inscrit dans l'historique du ticket.

## Ce qui ne dépend pas de ce droit

| Action | Droit de GLPI demandé |
|---|---|
| Répondre à l'enquête (fenêtre ou lien du mail) | Aucun : le demandeur approuve sa solution, ou ouvre son lien personnel. |
| Régler le plugin (questions, conditions, réglages, import / export) | **Configuration → Mettre à jour** |
| Lire les résultats dans Statistiques | Droit **Satisfaction** du plugin Statistiques |

## Au départ

À la première installation (ou à la mise à jour qui crée ce droit) :

| Profil | Droit posé |
|---|---|
| Profils qui modifient la configuration de GLPI (Super-Admin…) | Lecture, mise à jour, suppression |
| Profils de l'interface standard qui voient tous les tickets (techniciens, superviseurs, observateurs…) | Lecture |
| Les autres, dont Self-Service | Aucun |

Ensuite, le plugin ne touche plus aux profils : ce que vous réglez reste.
