# Satisfaction client

[![Documentation](https://img.shields.io/badge/documentation-en%20ligne-1f6feb?style=for-the-badge)](https://jcd-glpi-plugins.github.io/satisfactionclient/) ![GLPI](https://img.shields.io/badge/GLPI-11%20%7C%2012-0e8a16) ![Licence](https://img.shields.io/badge/licence-GPL%20v3%2B-6e7781)

> 📖 **Documentation complète : [lire la documentation](https://jcd-glpi-plugins.github.io/satisfactionclient/)**
>
> Guide utilisateur pas à pas, guide administrateur et documentation développeur, avec des captures.

Satisfaction client est un plugin pour GLPI qui demande son avis au client **quand son ticket est clos** : une
courte enquête (note, oui / non, commentaire) s'ouvre quand il **approuve lui-même la solution**, et, quand le ticket
est clos autrement (par un technicien, ou par GLPI après le délai de l'entité), il reçoit **un mail avec un lien qui
s'ouvre sans compte GLPI**. Les réponses sont rangées avec le ticket, et une condition peut prévenir un responsable
par mail quand une note est basse.

![L'enquête, au moment d'approuver la solution](docs/images/enquete.png)

## Ce que fait le plugin

- **Enquête à l'approbation** : dans l'interface simplifiée, au clic sur *Approuver* ; « Passer » permis ou non.
- **Enquête par mail** : à la clôture par un technicien, automatique ou directe, un lien personnel par demandeur,
  sans compte, lisible sur téléphone, une seule réponse.
- **Quand demander l'avis** : fréquence par client (le premier ticket, puis un sur X), domaines et entités exclus.
- **Questions au choix** : note, oui/non, texte court ou long, nombre, date, courriel ; ordre par glisser-déposer.
- **Conditions** : une question affichée, masquée ou rendue obligatoire selon une autre réponse ; un responsable
  prévenu par mail (note basse…).
- **Onglet Satisfaction du ticket** et **liste des enquêtes** (Assistance → Enquêtes de satisfaction), avec un droit
  de profil : lecture, correction, suppression, historisées.
- **Import et export** des questions en JSON, pour les recopier d'un GLPI à l'autre.
- **Statistiques** : notes, taux de réponse, canal et commentaires dans le plugin Statistiques.

## Versions

| GLPI | Branche | Version du plugin | Étiquette |
|---|---|---|---|
| 12.0.x | `GLPI_12` | 1.0.2 | `satisfactionclient-1.0.2_glpi12` |
| 11.0.x | `GLPI_11` | 1.0.2 | `satisfactionclient-1.0.2_glpi11` |

Prenez la version qui correspond à votre GLPI : une version prévue pour une série de GLPI ne s'installe pas sur une autre.

## Prérequis

- GLPI : la série indiquée dans le tableau des versions, avec la version de PHP qu'elle demande.
- Pour l'enquête par mail : notifications par mail de GLPI actives, actions automatiques lancées par le cron du serveur.
- Facultatif : le plugin **Statistiques** (*stats*) 1.0.8 pour lire les résultats.

## Installation

1. Téléchargez l'archive de la version qui correspond à votre GLPI (tableau ci-dessus).
2. Décompressez-la dans le dossier `plugins` de GLPI : le dossier doit s'appeler `satisfactionclient`.
3. Dans GLPI, ouvrez **Configuration > Plugins**, cliquez sur **Installer** (ou **Mettre à jour**), puis sur **Activer**.

L'enquête par mail est **coupée** après l'installation et la mise à jour : activez-la dans la configuration du plugin.
Pour les droits et les réglages, suivez le [guide administrateur](https://jcd-glpi-plugins.github.io/satisfactionclient/administrateur/).

## Documentation

- [Guide utilisateur](https://jcd-glpi-plugins.github.io/satisfactionclient/utilisateur/) : répondre dans la fenêtre ou par mail, l'onglet du ticket, suivre les enquêtes, les résultats
- [Guide administrateur](https://jcd-glpi-plugins.github.io/satisfactionclient/administrateur/) : installation, droits, questions et conditions, quand demander l'avis, dépannage
- [Documentation développeur](https://jcd-glpi-plugins.github.io/satisfactionclient/developpeur/) : architecture, parcours d'une enquête, données, tests
- [Journal des modifications](CHANGELOG.md)

## Licence

Distribué sous licence GNU GPL v3 ou ultérieure. © JCD Groupe — Joris Reinert. Le texte complet est dans le fichier [LICENSE](LICENSE).
