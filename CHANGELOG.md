# Journal des changements

## 1.0.3 — 2026-12-23

**Mails : un nouveau style, neutre et modifiable.**

- **Enquête** : présentation plus simple, sans logo ni nom de société.
- **Alerte sur une réponse** : elle a maintenant son modèle GLPI, *Satisfaction client : réponse à suivre*, et le mail est
  mis en forme. Il cite la question et la réponse qui l'ont déclenché. Réglage **Modèle de l'alerte**.
- **Logo ou texte à vous** : dans **Configuration → Notifications → Modèles de notifications**.
- **Carte « Modèles de mails »** dans la configuration : chaque modèle est *À jour* ou *Modifié, texte conservé*, avec
  un bouton pour reprendre celui du plugin.

**Mise à jour** : remplacer le dossier `plugins/satisfactionclient`, puis « Mettre à jour » et « Activer » dans
*Configuration › Plugins*. Un modèle jamais modifié reçoit le nouveau texte ; un modèle modifié est gardé. Un réglage est
ajouté dans la base (`notificationtemplates_id_alert`).

## 1.0.2 — 2026-12-18

**Plusieurs questions de type Note.** L'enquête peut maintenant poser plusieurs notes (par exemple *Rapidité*,
*Qualité de la solution*, *Amabilité*) au lieu d'une seule.

- **Questions** : la limite « une seule question de type note » est levée ; il en faut au moins une active (message
  *Il faut au moins une question de type note active.*). Une note reste toujours obligatoire. L'import d'une
  configuration accepte un fichier qui a au moins une note active.
- **Note de l'enquête** : dans la liste des enquêtes (colonne **Note**), l'onglet **Satisfaction** du ticket et
  l'historique du ticket, c'est la **moyenne des notes** de l'enquête (*3,67 / 5*). Une seule note : rien ne change.
  Les notes sont prises telles quelles si elles ont toutes la même échelle (par exemple 5) ; sinon, elles sont
  ramenées sur la plus grande échelle (1 reste 1, le maximum reste le maximum).
- **Correction d'une réponse** : la note de l'enquête est recalculée sur toutes ses notes.
- **Conditions** : inchangées, elles se règlent note par note.

**Enquête par mail à la solution.** Le mail part dès que la solution est ajoutée au ticket (après « Envoi après »,
compté à partir de la solution), et non plus à la clôture, qui peut venir plusieurs jours après.

- Le client qui approuve ensuite lui-même dans GLPI a aussi la fenêtre, tant qu'il n'a pas répondu au mail : la
  première réponse compte. Une réponse (ou « Passer ») dans la fenêtre annule le mail pas encore parti, et un lien
  déjà reçu affiche *Votre réponse est déjà enregistrée*.
- Solution refusée : le mail pas encore parti est annulé et le lien déjà envoyé ne s'ouvre plus ; la solution
  suivante amène une nouvelle enquête.
- Ticket passé à « Clos » sans solution : mail si *Aussi pour un ticket clos par un technicien sans solution* est
  coché. Les cases *approuvé par un autre* et *clos automatiquement* disparaissent de la configuration.
- Liste des enquêtes : nouvelle valeur *Solution ajoutée* dans la colonne **Clôture**.

**Mise à jour** : remplacer le dossier `plugins/satisfactionclient`, puis « Mettre à jour » et « Activer » dans
*Configuration › Plugins*. La seule modification de la base : la colonne `rating` des enquêtes passe d'un entier à
un nombre à deux décimales ; les notes déjà enregistrées restent. Mettre à jour **Statistiques** en 1.0.8 pour avoir
une note par question et la moyenne globale.

## 1.0.1 — 2026-12-10

Les réglages de l’enquête, de l’envoi par mail et du texte d’introduction adoptent les cartes et les champs natifs de GLPI.

Copier le dossier de la version prévue pour votre GLPI, puis choisir « Mettre à jour » et « Activer » dans **Configuration → Plugins**.

## 1.0.0 — 2026-11-20

Licence (20/11/2026) : GNU GPL v3 ou ultérieure, la même pour tous les plugins ; texte complet dans `LICENSE`.

**Première version officielle de Satisfaction client**, la même pour GLPI 11 et GLPI 12 (étiquettes
`satisfactionclient-1.0.0_glpi11` et `satisfactionclient-1.0.0_glpi12`). Les versions d'essai qui l'ont précédée
(1.1.x pour GLPI 11, 1.2.x pour GLPI 12) ne sont plus publiées.

**Installation neuve** : tout est créé d'un coup. **Depuis une version d'essai** : remplacer le dossier
`plugins/satisfactionclient`, puis « Mettre à jour » et « Activer » dans Configuration → Plugins (GLPI le propose, le
numéro étant différent). Rien ne change pour les clients tant que l'enquête par mail n'est pas activée : elle est
coupée au départ, et « Passer » est refusé.

### Ce que fait cette version

- **Fenêtre à l'approbation** : quand le demandeur approuve lui-même la solution (interface simplifiée), une fenêtre
  lui pose les questions avant l'approbation : notes en gros boutons du rouge au vert, Oui / Non, commentaire ;
  questions obligatoires et conditions d'affichage (par exemple un commentaire demandé après une note basse).
- **Enquête par mail.** Quand un ticket est clos sans que le client approuve lui-même la solution (approuvé par un
  autre, clos automatiquement par GLPI, passé à « Clos » par un technicien), chaque demandeur qui a une adresse reçoit
  un lien personnel qui s'ouvre **sans compte GLPI** : mêmes questions et mêmes conditions que la fenêtre, page
  lisible sur téléphone, une seule réponse, lien valable 30 jours (réglable). Mail par un modèle de notification de
  GLPI (*Satisfaction client : enquête par mail*), envoyé par l'action automatique `sendsurveys` ; cas de clôture et
  délai d'envoi réglables. Conditions et questions obligatoires vérifiées aussi par le serveur.
- **Mail au responsable** quand une réponse remplit une condition (par exemple une note basse), avec le canal de la
  réponse.
- **Fréquence par client**, pour la fenêtre et pour le mail : une enquête au premier ticket d'un client, puis un
  ticket sur X.
- **Domaines exclus** (au départ `jcd-groupe.fr, pclease.fr`) et **entités exclues** (sélection multiple,
  sous-entités comprises) : jamais d'enquête.
- **« Passer »** réglable dans la fenêtre : réponse obligatoire pour approuver, ou le client peut approuver sans
  répondre.
- **Onglet « Satisfaction » du ticket** : note, réponses, date, canal et technicien de chaque client ; corriger
  (droit *Mettre à jour*) ou supprimer (droit *Supprimer définitivement*) les réponses, chaque changement inscrit dans
  l'historique du ticket. Droit de profil **Satisfaction client** (Lecture, Mettre à jour, Supprimer définitivement).
- **Assistance → Enquêtes de satisfaction** : liste native de GLPI de toutes les enquêtes proposées (état, canal,
  clôture, note, dates), compteurs et taux de réponse, actions *Envoyer maintenant*, *Annuler l'envoi*, *Supprimer
  définitivement* ; fiche de chaque enquête avec ses réponses.
- **Configuration** en cartes côte à côte, explications dans des bulles ; questions et conditions ; **import /
  export** contrôlé avant toute écriture (clés nettoyées, types connus, exactement une question de type note active,
  conditions rattachées à des questions du fichier ; un fichier refusé ne touche à rien).

### Ce que fait la mise à jour depuis une version d'essai

- garde les questions, les conditions, le texte d'introduction et **toutes les réponses** (comptées *Fenêtre à
  l'approbation*) ;
- ajoute les tables des enquêtes et de la fréquence, le canal des réponses et les réglages nouveaux ;
- convertit en TIMESTAMP les deux colonnes de date créées en DATETIME (`answers.date_answered`,
  `rules.date_creation`), données gardées ;
- laisse l'enquête par mail désactivée et « Passer » refusé.

Corrigé par rapport aux versions d'essai : textes sans accents (« mis a jour », « creation », « Deplacer ») ; code
mort retiré (ancienne fenêtre de règle) ; une question supprimée emporte ses conditions ; plus d'ajout de colonne
pendant la lecture des questions et des conditions ; le message « Réponse obligatoire » disparaît dès la saisie.

### Base de données

- Tables `glpi_plugin_satisfactionclient_answers`, `…_questions`, `…_rules`, `…_configs`, `…_requests` (enquêtes
  proposées) et `…_frequencies` (fréquence) ; entités exclues dans la configuration de GLPI (contexte
  `plugin:satisfactionclient`).
- Créés par l'installation : droit `plugin_satisfactionclient_answer`, modèle de notification, action automatique
  `sendsurveys` (5 minutes).
- La désinstallation retire tout (tables, droit, modèle, réglages, action automatique, préférences d'affichage).

### Avec le plugin Statistiques

Statistiques 1.0.0 lit le canal des réponses et le taux de réponse aux enquêtes, et signale lui-même à
l'administrateur ce qu'il faut mettre à jour. Plus ancien, il lit toujours les réponses, sans ces chiffres ni
message : mettez-le à jour en même temps.
