---
title: Données
parent: Documentation développeur
nav_order: 2
---

# Données

## Tables

| Table | Contenu |
|---|---|
| `glpi_plugin_satisfactionclient_questions` | Les questions : `question_key` (unique), `question_label`, `question_type` (`rating`, `yesno`, `short_text`, `text`, `number`, `date`, `email`), `is_required`, `is_visible`, `visibility_mode` (`always`, `hide_by_default`, `show_by_default`), `scale`, `position`, `is_active`. |
| `glpi_plugin_satisfactionclient_rules` | Les conditions : `trigger_key`, `operator` (`eq`, `neq`, `lt`, `lte`, `gt`, `gte`, `is_empty`, `not_empty`), `trigger_value`, `target_key`, `action` (`show`, `hide`, `require`, `email`), `mail_to`, `is_active`, `date_creation`. |
| `glpi_plugin_satisfactionclient_answers` | Une ligne par réponse à une question : `tickets_id`, `entities_id`, `users_id_requester` (0 pour un demandeur sans compte), `users_id_technician`, `itilsolutions_id`, `itilfollowups_id` (suivi d'approbation, 0 par mail), `question_key`, `question_label` (recopié au moment de la réponse), `answer_value` (ou `answer_text` pour un texte long), `date_answered`, `channel` (`window`, `mail`), `requests_id`. |
| `glpi_plugin_satisfactionclient_requests` | Une ligne par enquête proposée : `tickets_id`, `entities_id`, `itilsolutions_id`, `users_id`, `email`, `channel`, `reason` (`client`, `approval`, `autoclose`, `closed`), `status`, `token_hash` (SHA-256 du jeton, unique), `rating` (decimal(5,2) : moyenne des notes de l'enquête, sur l'échelle commune — `PluginSatisfactionclientRequest::averageRating`), `scale` (cette échelle), `comment`, dates `date_creation`, `date_send` (envoi prévu), `date_sent`, `date_answered`, `date_expiration`, `date_mod`. |
| `glpi_plugin_satisfactionclient_frequencies` | Compteur de la fréquence : `users_id` ou `email` (unique ensemble), `nb_since`, `date_last`, `date_mod`. |
| `glpi_plugin_satisfactionclient_configs` | Une ligne : `intro_text`, et les réglages de `PluginSatisfactionclientConfig::COLUMNS` (`mail_enabled`, `mail_on_approval`, `mail_on_autoclose`, `mail_on_close`, `frequency`, `send_delay` en heures, `link_days`, `notificationtemplates_id`, `notificationtemplates_id_alert`, `exclude_domains`, `allow_skip`). |

Toutes les dates sont des TIMESTAMP ; la mise à jour convertit les deux colonnes DATETIME des anciennes versions
(`answers.date_answered`, `rules.date_creation`).

Les **entités exclues** sont dans la configuration de GLPI (`glpi_configs`, contexte `plugin:satisfactionclient`, nom
`excluded_entities`, liste JSON d'identifiants) ; leurs sous-entités sont exclues aussi.

## États d'une enquête

| `status` | Sens |
|---|---|
| `pending` | Mail préparé, pas encore envoyé (`date_send` dans le futur, ou notifications coupées). |
| `sent` | Mail envoyé, lien valable jusqu'à `date_expiration`. |
| `answered` | Réponse enregistrée (fenêtre ou mail). |
| `skipped` | « Passer » dans la fenêtre. |
| `expired` | Lien arrivé à échéance sans réponse. |
| `cancelled` | Envoi annulé, ticket rouvert ou supprimé avant l'envoi. |
| `failed` | Mise en file refusée (`comment` dit pourquoi). |
| `removed` | Réponses supprimées depuis l'onglet du ticket. |

## Autres éléments créés

| Élément | Où |
|---|---|
| Droit `plugin_satisfactionclient_answer` (READ, UPDATE, PURGE) | `glpi_profilerights` |
| Modèles de notification *Satisfaction client : enquête par mail* et *Satisfaction client : réponse à suivre* (`comment` = `plugin:satisfactionclient`) | `glpi_notificationtemplates`, `glpi_notificationtemplatetranslations` |
| Action automatique `sendsurveys` (300 s, mode CLI) | `glpi_crontasks` |
| Colonnes de départ de la liste des enquêtes | `glpi_displaypreferences` |

**Mise à jour des modèles** (`ensureTemplates()`) : un modèle est reconnu par son commentaire et son nom, ou parce qu'il est
choisi dans les réglages. S'il est encore dans un texte livré avant (empreintes `previous` de `defaultTemplate()`), il
reçoit le texte actuel, sur place ; sinon il est gardé. Quand un texte change, ajoutez l'empreinte de l'ancien à
`previous` (`PluginSatisfactionclientMailtemplate::fingerprint()`).

Le libellé de la question est recopié dans chaque réponse : renommer une question ne change pas les réponses passées.

## Format d'export

```json
{
  "version": "1.0.0",
  "exported_at": "2026-11-19 21:30:00",
  "intro_text": "Merci de noter le service.",
  "questions": [ { "question_key": "service_rating", "question_label": "Note du service (1-5)", "question_type": "rating", "...": "..." } ],
  "rules": [ { "trigger_key": "service_rating", "operator": "lte", "trigger_value": "2", "target_key": "comment", "action": "show", "...": "..." } ]
}
```

## Ce que lisent les autres plugins

Le plugin **Statistiques** (*stats*) lit, sans rien y écrire, `glpi_plugin_satisfactionclient_answers`,
`…_questions` et, à partir de cette version, `…_requests` et la colonne `answers.channel` (taux de réponse, canal).
