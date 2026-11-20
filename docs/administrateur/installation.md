---
title: Installation et mise à jour
parent: Guide administrateur
nav_order: 1
---

# Installation et mise à jour

## Prérequis

| Composant | GLPI 11 (branche `GLPI_11`) | GLPI 12 (branche `GLPI_12`) |
|---|---|---|
| GLPI | 11.0.x | 12.0.x |
| Version du plugin | 1.0.0 | 1.0.0 |
| PHP | 8.2 ou plus | 8.3 ou plus |
| Enquête par mail | notifications par mail de GLPI actives, actions automatiques lancées par le cron du serveur | idem |
| Facultatif | Plugin **Statistiques** (*stats*) 1.0.0, pour lire les résultats | Statistiques 1.0.0 |

## Installer

1. Téléchargez l'archive de la version qui correspond à votre GLPI.
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `satisfactionclient`.
3. **Configuration → Plugins** : **Installer**, puis **Activer** le plugin **Satisfaction client**.

L'installation crée :

- les tables du plugin (voir [Données](../developpeur/donnees.md)) ;
- trois questions par défaut : une note de 1 à 5, *La solution répond-elle à votre demande ?*, un commentaire ;
- le texte d'introduction *Merci de noter le service.* ;
- le droit **Satisfaction client** dans chaque profil (voir [Droits](droits.md)) ;
- le modèle de notification **Satisfaction client : enquête par mail** ;
- l'action automatique **sendsurveys** (toutes les 5 minutes).

## Mettre à jour

1. **Remplacez** le dossier `plugins/satisfactionclient` par celui de la nouvelle version (ne copiez pas par-dessus :
   le fichier `sql/uninstall.php` n'existe plus).
2. **Configuration → Plugins** : **Mettre à jour**, puis **Activer**.

En ligne de commande (en tant qu'utilisateur du serveur web) : `php bin/console plugin:install satisfactionclient
--username=glpi --force`, puis `php bin/console plugin:activate satisfactionclient`.

La mise à jour depuis une version d'essai (1.1.x pour GLPI 11, 1.2.x pour GLPI 12) :

- garde les questions, les conditions, le texte d'introduction et **toutes les réponses** (comptées *Fenêtre à
  l'approbation*) ;
- ajoute les tables des enquêtes et de la fréquence, le canal des réponses et les réglages nouveaux ;
- convertit en TIMESTAMP les deux colonnes de date créées en DATETIME par les anciennes versions (l'avertissement de
  GLPI sur les colonnes DATETIME disparaît) ;
- laisse **l'enquête par mail désactivée** et **« Passer » refusé** : rien ne change pour les clients tant que vous ne
  les réglez pas.

Tant que la mise à jour n'est pas lancée, GLPI affiche le plugin *À mettre à jour* et l'enquête ne s'affiche plus.

## Avec le plugin Statistiques

Mettez à jour **Statistiques** en même temps : en 1.0.0, il lit le canal des réponses
et le taux de réponse, et signale lui-même à l'administrateur ce qu'il faut mettre à jour (Satisfaction client ne
vérifie rien chez lui). Plus ancien, il lit toujours les réponses, sans ces chiffres ni message.

## Désinstaller

**Configuration → Plugins → Désinstaller** supprime : les tables du plugin (questions, conditions, réglages,
enquêtes, fréquence **et toutes les réponses des clients**), le droit des profils, le modèle de notification, la
liste des entités exclues et l'action automatique. Exportez la configuration (voir
[Questions et conditions](configuration.md#import-et-export)) si vous comptez la réutiliser.
