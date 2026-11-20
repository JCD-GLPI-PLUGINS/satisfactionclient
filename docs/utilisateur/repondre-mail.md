---
title: Répondre par mail
parent: Guide utilisateur
nav_order: 2
---

# Répondre par mail

**Qui :** chaque demandeur du ticket qui a une adresse mail, avec ou sans compte GLPI.

**Quand :** le ticket a été clos **sans que le client approuve lui-même** la solution :

| Le ticket a été… | Exemple |
|---|---|
| **approuvé par un autre que le client** | le technicien a ouvert le ticket pour le client et approuve la solution lui-même |
| **clos automatiquement par GLPI** | la solution n'a pas été approuvée dans le délai réglé pour l'entité |
| **passé à « Clos » par un technicien** | clôture directe, sans approbation |

L'administrateur choisit les cas qui déclenchent le mail, son délai d'envoi et la fréquence (voir
[Quand demander l'avis](../administrateur/reglages.md)).

## 1. Le mail

Le client reçoit un mail **Votre avis sur le ticket n° … : titre du ticket**, avec un bouton **Donner mon avis** :

![Le mail d'enquête](../images/mail.png)

Le lien est **personnel** et valable **30 jours** (réglable). Il ne demande ni compte ni mot de passe.

## 2. La page de l'enquête

Le lien ouvre une page aux couleurs du mail, lisible sur téléphone, avec les mêmes questions et les mêmes
conditions que la fenêtre :

![La page de l'enquête, sur téléphone](../images/page_mail.png)

Une question obligatoire laissée vide est signalée avant l'envoi :

![Question obligatoire sans réponse](../images/page_mail_obligatoire.png)

## 3. Envoyer

**Envoyer mon avis** enregistre la réponse, et la page remercie le client :

![Réponse enregistrée](../images/page_mail_merci.png)

| Le client rouvre le lien… | Il voit |
|---|---|
| après avoir répondu | *Votre réponse est déjà enregistrée. Merci pour votre retour.* (une seule réponse par lien) |
| après la date de validité | *Ce lien a expiré.* |
| modifié ou incomplet | *Ce lien n'est pas valable.* ou *Ce lien est incomplet.* |

La réponse arrive dans l'onglet **Satisfaction** du ticket, avec le canal *Mail*, et une ligne s'ajoute à
l'historique du ticket : *Satisfaction client : réponse reçue par mail de … (note … / …)*.
