---
title: Retrouver les résultats
parent: Guide utilisateur
nav_order: 5
---

# Retrouver les résultats

Chaque réponse est rangée avec son ticket, son client, le technicien principal du ticket, son canal et sa date.

## Dans le plugin Statistiques

L'onglet **Stats satisfaction** du plugin **Statistiques** (*stats*) donne, avec des filtres par entité, technicien,
question, dates et **canal** :

- le nombre de réponses et la note moyenne, **question par question** ; avec plusieurs notes, un tableau **Notes par
  question** et la **moyenne globale** (moyenne de chaque enquête, chaque client compte pour un) ;
- le **taux de réponse** : mails envoyés, réponses par mail, réponses et fenêtres passées à l'approbation ;
- la **répartition** des notes et leur **évolution par mois** ;
- les **derniers commentaires** des clients, avec leur note et le lien vers le ticket ;
- les classements des clients et des techniciens, et le détail des réponses en un clic.

Voir sa documentation (dépôt `stats`, dossier `docs/`, page *Stats satisfaction*).

## Par mail, quand une condition se déclenche

L'administrateur peut prévoir un mail quand une réponse remplit une condition, par exemple une note inférieure ou
égale à 2. Le mail, intitulé *[Satisfaction] Ticket #… - condition déclenchée*, donne :

- le ticket, son entité et un bouton pour l'ouvrir ;
- la question de la condition et la réponse du client ;
- le demandeur et le technicien ;
- le canal de la réponse (*dans la fenêtre, à l'approbation* ou *par le lien reçu par mail*) ;
- toutes les réponses de l'enquête.

Il part aussitôt, par la file d'attente des notifications de GLPI, que la réponse vienne de la fenêtre ou du mail.

## Dans le ticket

L'onglet **Satisfaction** du ticket montre les réponses du client (voir
[L'onglet Satisfaction du ticket](onglet-ticket.md)).
