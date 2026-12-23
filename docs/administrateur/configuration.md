---
title: Questions et conditions
parent: Guide administrateur
nav_order: 3
---

# Questions et conditions

**Où :** **Configuration → Plugins**, cliquez sur **Satisfaction client**. Il faut le droit **Configuration → Mettre
à jour**.

La page réunit, de haut en bas : les réglages de l'enquête (voir [Quand demander l'avis](reglages.md)), le texte
d'introduction, l'import / export, puis les questions.

![La page de configuration](../images/admin_config.png)

## Texte d'introduction

Le texte affiché en haut de l'enquête, au-dessus des questions, **dans la fenêtre comme sur la page du mail**. Une
phrase suffit : *Merci de noter le service.*

## Les questions

Le tableau liste les questions dans l'ordre où le client les voit. **Glissez-déposez** les lignes par la poignée
**::**, puis **Enregistrer l'ordre**. **Ajouter une question**, **Modifier** ou **Supprimer** ouvrent la fenêtre de
la question :

![La fenêtre d'une question](../images/admin_question.png)

| Champ | Effet |
|---|---|
| **Libellé** | La question, telle que le client la lit. |
| **Type** | **Note** (boutons de 1 à l'échelle, de *Pas satisfait* à *Excellent*), **Oui/Non**, **Texte court**, **Texte long**, **Nombre**, **Date**, **Email**. |
| **Échelle** | Pour une note : 5 par défaut (10 pour une note sur 10). |
| **Requis** | Le client ne peut pas valider sans répondre. |
| **Actif** | Une question inactive n'est plus posée ; ses anciennes réponses restent. |

L'enquête peut avoir **plusieurs** questions de type *Note* (par exemple *Rapidité*, *Qualité de la solution*,
*Amabilité*) ; il en faut **au moins une active**, et une note est toujours obligatoire. Chaque note a ses propres
chiffres dans les statistiques. La **note de l'enquête**, celle de la liste des enquêtes, de l'onglet du ticket et
de son historique, est la **moyenne de ses notes** : elle dit d'un coup d'œil si le client est satisfait.

Pour la moyenne, les notes sont prises telles quelles quand elles ont toutes la même échelle (par exemple toutes
sur 5). Sinon, elles sont d'abord ramenées sur la plus grande échelle : 1 reste 1 et le maximum reste le maximum
(une note de 3 / 5 compte pour 5,5 / 10).

![Plusieurs questions de type Note](../images/admin_questions_notes.png)

La clé de chaque question (`service_rating`…) est fixée à sa création ; elle sert aux conditions et aux
statistiques. Les conditions se règlent note par note : une condition peut viser n'importe laquelle des notes.

Supprimer une question supprime aussi les conditions qui la visent ou qui dépendent de sa réponse ; ses anciennes
réponses restent.

## Les conditions

Dans la fenêtre d'une question, trois conditions se règlent sur la réponse à une autre question (**Question
source**, **Opérateur**, **Valeur**). Le résumé sous chaque bloc dit, en clair, ce qui se passera.

| Bloc | Effet |
|---|---|
| **Condition pour afficher la question** | *Toujours visible* ; ou *Masquée par défaut, sauf si…* ; ou *Affichée par défaut, sauf si…*. |
| **Règle pour rendre obligatoire** | La question devient obligatoire quand la condition est remplie. |
| **Condition pour l'envoi d'un mail** | Un mail part à l'adresse indiquée quand la condition est remplie (plusieurs adresses possibles, séparées par une virgule, un point-virgule ou une espace). |

Opérateurs : `=`, `!=`, `<`, `<=`, `>`, `>=`, *est vide*, *non vide*. Les comparaisons `<`, `>`… se font sur des
nombres, pour une note par exemple.

Exemple de la capture : le **Commentaire** est masqué par défaut, apparaît et devient obligatoire quand la note est
inférieure ou égale à 2, et un mail part alors au service qualité.

Les conditions valent **dans la fenêtre comme sur la page du mail** ; sur la page du mail, elles sont aussi
vérifiées par le serveur avant d'enregistrer la réponse. Le mail d'une condition donne le ticket, son entité et son
lien, le demandeur, le technicien, le canal de la réponse et toutes les réponses ; il part par la file d'attente des
notifications de GLPI. Son texte est un [modèle](reglages.md#les-modèles-de-mails).

## Import et export

- **Exporter** télécharge la configuration au format JSON : texte d'introduction, questions et conditions. Utile pour
  la sauvegarder, ou pour la recopier d'un GLPI de test vers la production.
- **Importer** charge un fichier exporté. L'import **remplace** toutes les questions et conditions ; les réponses déjà
  enregistrées ne bougent pas. Le fichier est contrôlé avant d'écrire quoi que ce soit : clés nettoyées, types
  connus, **au moins une question de type note active**, conditions rattachées à des questions du fichier. Un
  fichier refusé ne touche à rien.

Les réglages de l'enquête (fréquence, exclusions, mail) ne font pas partie de l'export.
