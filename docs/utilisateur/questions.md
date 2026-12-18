---
title: Questions fréquentes
parent: Guide utilisateur
nav_order: 6
---

# Questions fréquentes

## Le client n'a pas eu la fenêtre en approuvant.

La fenêtre ne s'ouvre que dans l'**interface simplifiée**, pour un ticket **résolu** que le client peut **approuver**,
et seulement si c'est son tour (**fréquence**), si ni son entité ni son domaine ne sont **exclus**, et s'il n'a pas
déjà répondu pour cette solution, dans la fenêtre ou par le mail reçu à la solution. Sinon, **Approuver** approuve
directement.

## Le client n'a pas reçu de mail.

Vérifiez dans **Assistance → Enquêtes de satisfaction** :

- aucune ligne pour ce ticket : pas encore de solution, l'enquête par mail est désactivée, ce n'était pas son
  tour, son entité ou son domaine est exclu, ou le demandeur n'a pas d'adresse ;
- **À envoyer** : la tâche automatique ne l'a pas encore traitée (délai d'envoi, ou notifications de GLPI coupées) ;
- **Envoyée** : le mail est parti ; voir **Administration → File d'attente des notifications** ;
- **Annulée** : la solution a été refusée ou le ticket rouvert avant l'envoi, ou le client a déjà répondu dans la
  fenêtre de GLPI.

## Le client a fermé la fenêtre de l'enquête.

**Annuler** ne fait qu'annuler l'approbation : le ticket reste en attente. Le client peut cliquer de nouveau sur
**Approuver**.

## Peut-on répondre deux fois ?

Non : une seule réponse par client et par solution, et un lien reçu par mail ne sert qu'une fois.

## Le client s'est trompé de note.

Avec le droit **Mettre à jour**, corrigez la réponse dans l'onglet **Satisfaction** du ticket ; le changement s'inscrit
dans l'historique du ticket.

## Où voir les commentaires des clients ?

Dans l'onglet **Satisfaction** de chaque ticket, dans les **derniers commentaires** de l'onglet **Stats
satisfaction** du plugin Statistiques, et dans les mails des conditions si l'administrateur en a prévu.

## Le responsable n'a pas reçu le mail de la condition.

Vérifiez l'adresse dans la condition de la question (configuration du plugin), puis la file d'attente des
notifications de GLPI (**Administration → File d'attente des notifications**).

## Petit lexique

| Mot | Sens |
|---|---|
| **Demandeur** | La personne pour qui le ticket est ouvert ; c'est elle qu'on interroge. |
| **Approbation de la solution** | L'étape où le demandeur accepte (ou refuse) la solution proposée par le technicien. |
| **Interface simplifiée** | L'interface de GLPI des clients (profil de type *Self-Service*). |
| **Tâche automatique** | Action de GLPI lancée régulièrement ; ici `sendsurveys` envoie les enquêtes par mail. |
