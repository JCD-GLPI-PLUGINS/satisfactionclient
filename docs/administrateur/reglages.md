---
title: Quand demander l'avis
parent: Guide administrateur
nav_order: 4
---

# Quand demander l'avis

**Où :** **Configuration → Plugins → Satisfaction client**, les trois cartes du haut, puis **Sauvegarder**.
Les explications de chaque champ sont dans les bulles **?**.

![Les réglages de l'enquête](../images/admin_reglages.png)

## Qui reçoit une enquête

```mermaid
flowchart TD
    A["Solution ajoutée au ticket"] --> B{"Entité exclue ?"}
    B -->|oui| Z["Pas d'enquête"]
    B -->|non| F{"Enquête par mail activée ?"}
    F -->|oui| G["Chaque demandeur<br/>avec une adresse"]
    G --> H{"Domaine exclu ?<br/>Déjà répondu ?"}
    H -->|oui| Z
    H -->|non| I{"Son tour ?<br/>(fréquence)"}
    I -->|non| Y2["Pas de mail<br/>le ticket compte pour la suite"]
    I -->|oui| J["Mail préparé<br/>envoyé après « Envoi après »"]
    F -->|non| C{"Le client approuve lui-même<br/>(interface simplifiée) ?"}
    C -->|oui| D{"Son tour ?"}
    D -->|oui| E["Fenêtre"]
    D -->|non| Y["Approbation directe<br/>le ticket compte pour la suite"]
    C -->|non| Z
```

L'enquête se décide **à la solution** : le client n'attend pas l'approbation ni la clôture automatique, qui peut
venir plusieurs jours après. L'approbation et la clôture qui suivent n'envoient rien de plus.

- **Le client approuve lui-même dans l'interface simplifiée** alors qu'il a reçu (ou va recevoir) le mail : la
  fenêtre s'ouvre quand même, tant qu'il n'a pas répondu au mail. **La première réponse compte** : une réponse dans
  la fenêtre (ou **Passer**) annule le mail pas encore parti, et un lien déjà reçu affiche *Votre réponse est déjà
  enregistrée* ; une réponse par mail ferme la fenêtre pour cette solution.
- **Demandeur sans adresse, ou enquête par mail coupée** : la fenêtre seule, à l'approbation, selon la fréquence.
- **Solution refusée** (le ticket repart en cours) : le mail pas encore parti est annulé et le lien déjà envoyé ne
  s'ouvre plus. La solution suivante déclenche une nouvelle enquête.
- **Ticket passé à « Clos » sans solution** : mail seulement si *Aussi pour un ticket clos par un technicien sans
  solution* est coché.

## Carte « Quand demander l'avis »

| Réglage | Effet |
|---|---|
| **Fréquence par client** | Le premier ticket résolu d'un client reçoit une enquête, puis un ticket sur X. **Vaut pour la fenêtre et pour le mail** : un même client n'est pas sollicité à chaque ticket. 1 = à chaque ticket. Le compteur est tenu par client (compte GLPI, ou adresse pour un demandeur sans compte). |
| **Domaines exclus** | Les adresses de ces domaines (et de leurs sous-domaines) ne reçoivent jamais d'enquête : comptes internes, techniciens demandeurs de leurs propres tickets. Par défaut : `jcd-groupe.fr, pclease.fr`. |
| **Entités exclues** | Sélection de plusieurs entités : leurs tickets, **sous-entités comprises**, ne déclenchent jamais d'enquête, ni fenêtre ni mail, et ne comptent pas pour la fréquence. |

## Carte « Fenêtre à l'approbation »

| Réglage | Effet |
|---|---|
| **Autoriser le client à passer la question** | Cochée : un bouton **Passer** approuve la solution sans répondre ; l'enquête est notée **Passée** et le mail de la même solution est annulé. Décochée (par défaut) : le client répond pour approuver, **Annuler** n'approuve pas. |

## Carte « Enquête par mail »

La case **Activer l'enquête par mail** permet l'envoi. Elle est **décochée après l'installation**.

| Réglage | Effet |
|---|---|
| **Quand part le mail** | À la **solution** du ticket : statut *Résolu*, ou *Clos* d'un coup quand le délai de clôture de l'entité est à 0. Dans la liste des enquêtes, la colonne **Clôture** indique *Solution ajoutée*. |
| **Aussi pour un ticket clos par un technicien sans solution** | Un ticket passé à « Clos » sans solution reçoit aussi le mail (*Clôture directe*). |
| **Envoi après** | Délai entre la solution et l'envoi, en heures. 0 = au passage suivant de la tâche automatique (toutes les 5 minutes). Si la solution est refusée ou le ticket rouvert entre-temps, l'envoi est annulé. |
| **Lien valable** | Durée de validité du lien, en jours (30 par défaut). Ensuite l'enquête passe **Expirée**. |
| **Modèle de notification** | Le modèle de GLPI utilisé pour l'enquête (voir ci-dessous). |
| **Modèle de l'alerte** | Le modèle du mail envoyé quand une réponse remplit une [condition](configuration.md#les-conditions). |

Sous la carte, une pastille dit si **les notifications de GLPI** sont actives ; coupées, rien ne part (les enquêtes
restent **À envoyer**). Le lien **Enquêtes envoyées** ouvre la liste.

Chaque demandeur du ticket qui a une adresse reçoit son propre lien : un compte GLPI (son adresse, ou l'adresse
saisie pour lui sur le ticket), ou une adresse seule (ticket créé depuis un mail).

## Les modèles de mails

L'installation crée deux modèles, sans logo ni nom de société : **Satisfaction client : enquête par mail** (au client)
et **Satisfaction client : réponse à suivre** (l'alerte, en interne). Ils se modifient dans **Configuration →
Notifications → Modèles de notifications**.

L'éditeur est celui de GLPI. Pour **ajouter un logo** : ouvrez le modèle, puis sa traduction, cliquez dans la case vide à
gauche du titre, insérez l'image et réglez sa taille. Le mail l'emporte avec lui : rien à publier sur le web.

La carte **Modèles de mails** de la configuration du plugin dit où en est chaque modèle :

- **À jour** : c'est le texte du plugin ; une mise à jour du plugin le remplacera si ce texte change ;
- **Modifié, texte conservé** : vous l'avez changé, aucune mise à jour n'y touche. **Reprendre le nouveau modèle**
  remplace votre texte par celui du plugin (logo compris), après confirmation.

Balises de l'enquête :

| Balise | Contenu |
|---|---|
| `##satisfaction.lien##` | Le lien personnel de l'enquête (obligatoire dans le mail). |
| `##satisfaction.validite##` | La date de fin de validité du lien. |
| `##satisfaction.destinataire##` | Le nom du demandeur (vide pour une adresse sans compte). |
| `##satisfaction.technicien##` | Le technicien principal du ticket. |
| `##ticket.id##`, `##ticket.title##`, `##ticket.entity##` | Le numéro, le titre et l'entité du ticket. |

`##IFsatisfaction.destinataire##…##ENDIFsatisfaction.destinataire##` n'affiche son contenu que si le nom est
connu. Le mail part de l'adresse d'envoi de GLPI pour l'entité du ticket, par la file d'attente des notifications :
un envoi en échec est réessayé par GLPI.

![Le mail reçu par le client](../images/mail.png)

Balises de l'alerte :

| Balise | Contenu |
|---|---|
| `##satisfaction.question##`, `##satisfaction.reponse##` | La question de la condition, et la réponse du client. |
| `##satisfaction.reponses##` | Toutes les réponses de l'enquête. |
| `##satisfaction.demandeur##`, `##satisfaction.technicien##` | Le client et le technicien principal, avec leur adresse. |
| `##satisfaction.canal##` | *Par le lien reçu par mail* ou *dans la fenêtre, à l'approbation*. |
| `##ticket.id##`, `##ticket.title##`, `##ticket.entity##`, `##ticket.url##` | Le numéro, le titre, l'entité et l'adresse du ticket. |

Sans modèle choisi, ou si le modèle est supprimé ou vide, le mail part avec le texte du plugin.

## La tâche automatique

**Configuration → Actions automatiques → sendsurveys** (*Satisfaction client : envoi des enquêtes par mail,
expiration des liens*), toutes les 5 minutes, en mode **CLI** (lancée par le cron du serveur, comme les autres
tâches). À chaque passage : les liens arrivés à échéance passent **Expirés**, puis les enquêtes **À envoyer** dont le
délai est passé partent (50 au plus par passage).
