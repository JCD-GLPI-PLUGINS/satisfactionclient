---
title: Quand demander l'avis
parent: Guide administrateur
nav_order: 4
---

# Quand demander l'avis

**Où :** **Configuration → Plugins → Satisfaction client**, les trois cartes du haut, puis **Enregistrer les
réglages**. Les explications de chaque champ sont dans les bulles **(i)**.

![Les réglages de l'enquête](../images/admin_reglages.png)

## Qui reçoit une enquête

```mermaid
flowchart TD
    A["Ticket clos"] --> B{"Entité exclue ?"}
    B -->|oui| Z["Pas d'enquête"]
    B -->|non| C{"Le client approuve lui-même<br/>(interface simplifiée) ?"}
    C -->|oui| D{"Son tour ?<br/>(fréquence)"}
    D -->|oui| E["Fenêtre"]
    D -->|non| Y["Approbation directe<br/>le ticket compte pour la suite"]
    C -->|non| F{"Enquête par mail activée<br/>et ce cas coché ?"}
    F -->|non| Z
    F -->|oui| G["Chaque demandeur<br/>avec une adresse"]
    G --> H{"Domaine exclu ?<br/>Déjà répondu ?"}
    H -->|oui| Z
    H -->|non| I{"Son tour ?"}
    I -->|non| Y2["Pas de mail<br/>le ticket compte pour la suite"]
    I -->|oui| J["Mail préparé<br/>envoyé par la tâche automatique"]
```

## Carte « Quand demander l'avis »

| Réglage | Effet |
|---|---|
| **Fréquence par client** : *1 ticket sur X* | Le premier ticket clos d'un client reçoit une enquête, puis un ticket sur X. **Vaut pour la fenêtre et pour le mail** : un même client n'est pas sollicité à chaque ticket. 1 = à chaque ticket. Le compteur est tenu par client (compte GLPI, ou adresse pour un demandeur sans compte). |
| **Domaines exclus** | Les adresses de ces domaines (et de leurs sous-domaines) ne reçoivent jamais d'enquête : comptes internes, techniciens demandeurs de leurs propres tickets. Par défaut : `jcd-groupe.fr, pclease.fr`. |
| **Entités exclues** | Sélection de plusieurs entités : leurs tickets, **sous-entités comprises**, ne déclenchent jamais d'enquête, ni fenêtre ni mail, et ne comptent pas pour la fréquence. |

## Carte « Fenêtre à l'approbation »

| Réglage | Effet |
|---|---|
| **Réponse obligatoire pour approuver** | (par défaut) Le client répond pour approuver ; **Annuler** n'approuve pas. |
| **Le client peut passer** | Un bouton **Passer** approuve la solution sans répondre. L'enquête est notée **Passée** ; aucun mail ne suit. |

## Carte « Enquête par mail »

L'interrupteur **Activée** ouvre l'envoi. Il est **coupé après l'installation et la mise à jour**.

| Réglage | Effet |
|---|---|
| **Quand le ticket est clos** | Les cas qui envoient le mail : *approuvé par un autre que le client*, *clos automatiquement par GLPI* (délai de clôture de l'entité), *passé à « Clos » par un technicien*. |
| **Envoi après** | Délai entre la clôture et l'envoi, en heures. 0 = au passage suivant de la tâche automatique. Si le ticket est rouvert entre-temps, l'envoi est annulé. |
| **Lien valable** | Durée de validité du lien, en jours (30 par défaut). Ensuite l'enquête passe **Expirée**. |
| **Modèle de notification** | Le modèle de GLPI utilisé pour le mail (voir ci-dessous). |

Sous la carte, une pastille dit si **les notifications de GLPI** sont actives ; coupées, rien ne part (les enquêtes
restent **À envoyer**). Le lien **Enquêtes envoyées** ouvre la liste.

Chaque demandeur du ticket qui a une adresse reçoit son propre lien : un compte GLPI (son adresse, ou l'adresse
saisie pour lui sur le ticket), ou une adresse seule (ticket créé depuis un mail).

## Le modèle de mail

L'installation crée le modèle **Satisfaction client : enquête par mail** ; il se modifie dans **Configuration →
Notifications → Modèles de notifications**, comme les modèles de GLPI. Balises disponibles :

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

## La tâche automatique

**Configuration → Actions automatiques → sendsurveys** (*Satisfaction client : envoi des enquêtes par mail,
expiration des liens*), toutes les 5 minutes, en mode **CLI** (lancée par le cron du serveur, comme les autres
tâches). À chaque passage : les liens arrivés à échéance passent **Expirés**, puis les enquêtes **À envoyer** dont le
délai est passé partent (50 au plus par passage).
