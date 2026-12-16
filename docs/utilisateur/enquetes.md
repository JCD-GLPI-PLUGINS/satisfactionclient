---
title: Suivre les enquêtes
parent: Guide utilisateur
nav_order: 4
---

# Suivre les enquêtes

**Qui :** les profils qui ont le droit **Satisfaction client → Lecture**.

**Où :** **Assistance → Enquêtes de satisfaction**.

![La liste des enquêtes](../images/liste_enquetes.png)

## Les compteurs

| Compteur | Ce qu'il compte |
|---|---|
| **Mails envoyés** | Enquêtes parties par mail (répondues, en attente, expirées comprises). |
| **Réponses par mail** | Clients qui ont répondu au lien ; le **taux de réponse** est la part des mails envoyés. |
| **En attente de réponse** | Mails envoyés dont le lien est encore valable et sans réponse. |
| **Réponses à l'approbation** | Clients qui ont répondu dans la fenêtre. |

Un bandeau prévient quand rien ne peut partir : notifications par mail de GLPI coupées, ou enquête par mail
désactivée dans la configuration du plugin.

## La liste

C'est une liste native de GLPI : filtres, tri, colonnes au choix, recherches sauvegardées, export.

| Colonne | Contenu |
|---|---|
| **Ticket**, **Entité** | Le ticket clos et son entité. |
| **Demandeur**, **Adresse** | Le client et l'adresse qui reçoit le lien (seule l'adresse quand le demandeur n'a pas de compte). |
| **Canal** | *Fenêtre à l'approbation* ou *Mail*. |
| **Clôture** | *Approuvé par le client*, *Approuvé par un autre*, *Clôture automatique* ou *Clôture directe*. |
| **État** | Voir ci-dessous. |
| **Note** | La note donnée, sur l'échelle de la question (*2 / 5*). Quand l'enquête a plusieurs notes : leur moyenne (*3,67 / 5*), qui dit si le client est satisfait. |
| **Proposée le**, **Envoyée le**, **Répondue le**, **Valable jusqu'au** | Les dates de l'enquête. |
| **Détail** | Ce qui s'est passé quand ce n'est pas l'habituel (lien remis à la main, envoi refusé…). |

| État | Sens |
|---|---|
| **À envoyer** | Préparée à la clôture ; la tâche automatique l'enverra au prochain passage (ou après le délai réglé). |
| **Envoyée** | Le mail est parti ; le client n'a pas encore répondu. |
| **Répondue** | Le client a répondu (fenêtre ou mail). |
| **Passée** | Le client a cliqué sur **Passer** dans la fenêtre. |
| **Expirée** | Le lien a dépassé sa date de validité sans réponse. |
| **Annulée** | Envoi annulé, ou ticket rouvert avant l'envoi. |
| **Non envoyée** | L'envoi a échoué (voir **Détail**). |
| **Réponse supprimée** | Les réponses ont été supprimées depuis l'onglet du ticket. |

## La fiche d'une enquête

Un clic sur l'identifiant ouvre la fiche : toutes ses informations, et les réponses du client.

![La fiche d'une enquête](../images/fiche_enquete.png)

## Les actions

Cochez une ou plusieurs lignes, puis **Actions** :

| Action | Droit | Effet |
|---|---|---|
| **Envoyer maintenant** | Mettre à jour | Envoie tout de suite une enquête **À envoyer**, sans attendre la tâche automatique. Sur un GLPI qui n'envoie pas de mails, le lien s'affiche pour être transmis à la main. |
| **Annuler l'envoi** | Mettre à jour | Une enquête **À envoyer** ne partira pas (**Annulée**). |
| **Supprimer définitivement** | Supprimer définitivement | Fait le ménage : seules les enquêtes sans réponse (passée, expirée, annulée, non envoyée, réponse supprimée) se suppriment. Une réponse se supprime depuis l'onglet du ticket. |
