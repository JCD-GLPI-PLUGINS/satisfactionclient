---
title: Répondre dans la fenêtre
parent: Guide utilisateur
nav_order: 1
---

# Répondre dans la fenêtre

**Qui :** le client qui a ouvert le ticket (le demandeur), connecté à GLPI dans l'interface simplifiée.

**Quand :** son ticket est **résolu** : le technicien a proposé une solution et attend son approbation.

## 1. Approuver la solution

Dans le ticket, sous la solution, la zone **Approbation de la solution** propose **Refuser** et **Approuver**.

![L'approbation de la solution](../images/approbation.png)

- **Refuser** rouvre le ticket, comme d'habitude : pas d'enquête.
- **Approuver** ouvre l'enquête, si c'est le moment de la proposer à ce client (voir plus bas).

## 2. L'enquête

Une fenêtre **Votre avis sur ce ticket** s'ouvre, avec le texte d'introduction et les questions préparées par
l'administrateur. Une étoile rouge marque les questions obligatoires.

![L'enquête](../images/enquete.png)

- **La note** : un clic sur un des boutons, du rouge (*Pas satisfait*) au vert (*Excellent*). L'enquête peut poser
  plusieurs notes (par exemple *Rapidité* puis *Qualité de la solution*) : une ligne de boutons par note.
- **Oui / Non** : un clic sur l'un des deux boutons.
- **Le commentaire** : une zone de texte libre.

Avec plusieurs notes, chacune a sa ligne de boutons et sa propre échelle (ici deux notes sur 10 et une sur 5) :

![L'enquête avec plusieurs notes](../images/enquete_plusieurs_notes.png)

Selon les réponses, d'autres questions peuvent apparaître ou devenir obligatoires. Par exemple, une note basse fait
apparaître un **Commentaire** obligatoire, pour dire ce qui n'a pas convenu :

![L'enquête après une note basse](../images/enquete_note_basse.png)

## 3. Valider

| Bouton | Effet |
|---|---|
| **Valider et approuver** | Enregistre les réponses **et** approuve la solution : le ticket est clos. Une question obligatoire sans réponse est signalée en rouge, sans rien envoyer. |
| **Passer** | Présent seulement si l'administrateur le permet. Approuve la solution **sans répondre** ; aucun mail d'enquête ne suit. |
| **Annuler** | Ferme la fenêtre sans rien approuver : le ticket reste résolu, en attente de l'approbation. |

Le commentaire tapé dans la zone **Commentaires** de l'approbation, avant le clic sur **Approuver**, est gardé : il
devient le suivi d'approbation du ticket, comme sans le plugin.

## Pourquoi la fenêtre ne s'ouvre pas toujours

La fenêtre ne s'ouvre pas, et **Approuver** approuve directement, quand :

- ce n'est pas le tour de ce client : l'administrateur a réglé une **fréquence** (une enquête au premier ticket, puis
  un ticket sur X) ;
- le ticket appartient à une **entité exclue**, ou l'adresse du client à un **domaine exclu** ;
- le client a déjà répondu (ou passé) pour cette solution, dans la fenêtre ou par le mail reçu à la solution.

Le client qui a reçu le mail d'enquête et n'y a pas encore répondu a quand même la fenêtre : la première réponse
compte, et le mail pas encore parti est annulé.

Un même client ne répond qu'une fois par solution : si le ticket est rouvert puis résolu de nouveau, une nouvelle
enquête peut accompagner la nouvelle solution.
