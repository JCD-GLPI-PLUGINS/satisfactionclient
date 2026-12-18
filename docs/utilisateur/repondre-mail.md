---
title: Répondre par mail
parent: Guide utilisateur
nav_order: 2
---

# Répondre par mail

**Qui :** chaque demandeur du ticket qui a une adresse mail, avec ou sans compte GLPI.

**Quand :** dès que le technicien ajoute la **solution** au ticket, sans attendre l'approbation ni la clôture
automatique. Le mail part après le délai réglé (*Envoi après*, en heures, compté à partir de la solution). Un ticket
passé à « Clos » sans solution peut aussi l'envoyer, si l'administrateur l'a coché.

Le client qui approuve ensuite lui-même la solution dans GLPI a aussi la fenêtre, tant qu'il n'a pas répondu au mail :
la première réponse compte. L'administrateur règle le délai d'envoi et la fréquence (voir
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
| après avoir répondu dans la fenêtre de GLPI | *Votre réponse est déjà enregistrée. Vous avez répondu dans GLPI.* |
| après le refus de la solution | *Cette enquête n'est plus disponible.* (la solution suivante amène une nouvelle enquête) |
| modifié ou incomplet | *Ce lien n'est pas valable.* ou *Ce lien est incomplet.* |

La réponse arrive dans l'onglet **Satisfaction** du ticket, avec le canal *Mail*, et une ligne s'ajoute à
l'historique du ticket : *Satisfaction client : réponse reçue par mail de … (note … / …)*.
