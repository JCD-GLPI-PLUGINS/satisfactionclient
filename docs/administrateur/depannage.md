---
title: Dépannage
parent: Guide administrateur
nav_order: 5
---

# Dépannage

## Par où commencer

1. **Assistance → Enquêtes de satisfaction** : l'enquête existe-t-elle, et dans quel état (colonne **Détail**) ?
2. **Configuration → Plugins** : le plugin est-il **activé** (pas *À mettre à jour*) ?
3. Les journaux de GLPI : `files/_log/php-errors.log`, `mail.log`, `mail-error.log`.

## La fenêtre ne s'affiche pas chez le client

Elle ne s'affiche que si **toutes** ces conditions sont remplies :

1. le plugin est **activé** ;
2. le client est dans l'**interface simplifiée** (profil de type *Self-Service*) ;
3. le ticket est **résolu** et le client peut **approuver** la solution (il est demandeur, et son profil l'autorise
   à approuver) ;
4. au moins une question est **active** ;
5. c'est **son tour** (fréquence), son entité n'est pas **exclue**, l'adresse de son compte n'est pas d'un **domaine
   exclu**, et il n'a pas déjà répondu ou passé pour cette solution (fenêtre ou mail). Avec l'enquête par mail
   active, son tour se décide à la solution : la fenêtre s'ouvre s'il a un mail d'enquête **À envoyer** ou
   **Envoyée** pour cette solution.

Un technicien qui approuve depuis l'interface standard ne voit pas la fenêtre : le client a reçu le mail à la
solution, si l'enquête par mail est activée.

## Aucun mail ne part

| Ce que montre la liste | Cause | Que faire |
|---|---|---|
| Aucune ligne pour le ticket | Pas encore de solution, enquête par mail désactivée, pas le tour du client, entité ou domaine exclu, demandeur sans adresse ; ticket clos sans solution et case *Aussi pour un ticket clos par un technicien sans solution* non cochée | Vérifier les [réglages](reglages.md) |
| **À envoyer** depuis longtemps | Notifications de GLPI coupées, ou tâche **sendsurveys** arrêtée | **Configuration → Notifications** ; **Configuration → Actions automatiques** |
| **Envoyée** | Le mail est parti dans la file de GLPI | **Administration → File d'attente des notifications**, `mail-error.log` |
| **Non envoyée** | La file de GLPI a refusé le mail (adresse d'envoi manquante…) | Lire **Détail** |
| **Annulée** | Solution refusée, ticket rouvert (ou supprimé) avant l'envoi, client qui a répondu dans la fenêtre de GLPI, ou envoi annulé à la main | Rien : c'est voulu |

Sur un GLPI d'essai sans mails, **Actions → Envoyer maintenant** affiche le lien, à transmettre à la main.

## Le lien du mail ne marche pas

| Message de la page | Cause |
|---|---|
| *Ce lien est incomplet.* | Le lien a été coupé ou modifié en route (copie partielle). |
| *Ce lien n'est pas valable.* | Lien inconnu : remplacé, ou enquête supprimée. |
| *Ce lien a expiré.* | Date de validité dépassée (réglage **Lien valable**). |
| *Votre réponse est déjà enregistrée.* | Le client a déjà répondu : une seule réponse par lien. |
| *Cette enquête n'est plus disponible.* | Enquête annulée, ou ticket supprimé. |

La page est publique et ne donne accès à rien d'autre que l'enquête : le lien porte un jeton aléatoire de 256 bits,
gardé haché dans la base.

## « Il faut au moins une question de type note active »

L'enquête garde toujours au moins une question *Note* active : la dernière ne peut être ni supprimée, ni désactivée,
ni changée de type. Ajoutez d'abord une autre note si vous voulez remplacer celle-ci. Il peut y avoir autant de
notes que vous voulez.

## Le mail d'une condition ne part pas

Vérifiez l'adresse de la condition de mail, puis **Administration → File d'attente des notifications** : un envoi en
échec y reste et GLPI le renvoie. Le mail part seulement quand la condition est remplie **au moment où le client
valide** (fenêtre ou page du mail).

## Les réponses n'apparaissent pas dans les statistiques

Le plugin **Statistiques** doit être installé et activé ; il lit les réponses de Satisfaction client. Il signale
lui-même, en haut de sa page et sur l'accueil de GLPI pour l'administrateur, un plugin qu'il ne sait plus lire et ce
qu'il faut mettre à jour. Supprimer une question ne supprime pas ses anciennes réponses.
