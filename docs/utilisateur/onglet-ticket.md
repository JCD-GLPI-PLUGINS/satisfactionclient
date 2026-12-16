---
title: L'onglet Satisfaction du ticket
parent: Guide utilisateur
nav_order: 3
---

# L'onglet Satisfaction du ticket

**Qui :** les profils qui ont le droit **Satisfaction client → Lecture** (interface standard).

**Où :** dans le ticket, onglet **Satisfaction** ; le nombre à côté du nom compte les enquêtes répondues.

![L'onglet Satisfaction](../images/onglet_ticket.png)

## Ce qu'il montre

Une carte par client qui a répondu :

- la **note**, en pastille colorée (du rouge au vert) ; quand l'enquête a plusieurs notes, la pastille donne leur
  **moyenne** (*Moyenne 3,67 / 5*) et chaque note reste lisible dans les réponses ;
- le **client** (nom et adresse), la **date** et le **canal** de la réponse (*Fenêtre à l'approbation* ou *Mail*) ;
- le **technicien** retenu pour la statistique : celui qui a passé le plus de temps sur le ticket, sinon le premier
  technicien attribué ;
- toutes les réponses, question par question.

Ici trois notes, 3 / 10, 4 / 10 et 2 / 5 : la note sur 5 est ramenée sur 10 (3,25), d'où la pastille
*Moyenne 3,42 / 10* :

![Une enquête à plusieurs notes dans l'onglet Satisfaction](../images/onglet_ticket_moyenne.png)

Sous les cartes, **Enquêtes sans réponse** liste les enquêtes proposées sur ce ticket et pas (encore) répondues :
envoyée, passée, expirée, annulée… avec leur date.

## Corriger une réponse

Avec le droit **Mettre à jour** : **Modifier** ouvre les réponses du client sous la carte. Changez la valeur, puis
**Enregistrer**.

![Corriger une réponse](../images/onglet_modifier.png)

Chaque changement s'inscrit dans l'historique du ticket, par exemple : *Satisfaction client : réponse « Note du
service (1-5) » modifiée (1 / 5 → 2 / 5)*. La note de l'enquête (la moyenne de ses notes) est recalculée, dans la
liste des enquêtes et dans les statistiques.

## Supprimer les réponses

Avec le droit **Supprimer définitivement** : **Supprimer** retire, après confirmation, toutes les réponses de ce client pour ce
ticket. L'enquête reste dans la liste, à l'état **Réponse supprimée**, et l'historique du ticket le note : *Satisfaction
client : réponses de … supprimées*.

Le client, lui, ne voit jamais cet onglet.
