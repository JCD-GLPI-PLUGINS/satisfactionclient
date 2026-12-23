<?php
/**
 * Règles du plugin Satisfaction client vérifiées sur un vrai GLPI (base jetable de la CI, plugin installé et activé).
 *
 *  - installation : plus de colonne DATETIME (dépréciée par GLPI) ; sur une installation neuve, les dates sont des
 *    TIMESTAMP ; tables, colonnes, réglages, droit, tâche et modèles de mails (neutres, mise à jour prudente) ;
 *  - lecture sans effet (aucune colonne ajoutée en lisant) ; page publique de l'enquête ;
 *  - lien du plugin : la documentation, plus « example.invalid » ;
 *  - question par défaut et textes de l'interface accentués.
 *
 * Usage : php test_regles.php <dossier GLPI>
 */

$glpi = rtrim($argv[1], '/');
chdir($glpi);
require "$glpi/vendor/autoload.php";
$kernel = new \Glpi\Kernel\Kernel();
$kernel->boot();

/** @var DBmysql $DB */
global $DB;

$failures = 0;
$check = static function (string $label, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'OK   ' : 'FAIL ') . $label . ($ok || $detail === '' ? '' : " — $detail") . "\n";
    if (!$ok) {
        $failures++;
    }
};
$plugin = "$glpi/plugins/satisfactionclient";

// --- Installation -----------------------------------------------------------------------------------------------
$install = (string) file_get_contents("$plugin/sql/install.php");
$check('installation : aucune colonne DATETIME', !preg_match('/`\w+`\s+datetime\b/i', $install));
$check('installation : dates en TIMESTAMP', substr_count($install, 'timestamp NULL DEFAULT NULL') >= 2);
// Base de la CI : sur une installation neuve, les colonnes sont des TIMESTAMP. Une base mise à jour depuis une
// ancienne version garde ses DATETIME jusqu'à « php bin/console migration:timestamps » : on le signale sans échouer.
foreach (['glpi_plugin_satisfactionclient_answers' => 'date_answered', 'glpi_plugin_satisfactionclient_rules' => 'date_creation'] as $table => $col) {
    $type = $DB->request([
        'SELECT' => 'DATA_TYPE',
        'FROM'   => 'information_schema.COLUMNS',
        'WHERE'  => ['TABLE_SCHEMA' => $DB->dbdefault, 'TABLE_NAME' => $table, 'COLUMN_NAME' => $col],
    ])->current()['DATA_TYPE'] ?? '?';
    echo ($type === 'timestamp' ? 'OK   ' : 'INFO ') . "base : $table.$col en $type"
        . ($type === 'timestamp' ? '' : ' (base mise à jour : migration:timestamps la convertit)') . "\n";
}

// --- Enquête par mail : schéma, droit, tâche, modèle -------------------------------------------------------------
foreach (['glpi_plugin_satisfactionclient_requests', 'glpi_plugin_satisfactionclient_frequencies'] as $table) {
    $check("installation : table $table", $DB->tableExists($table));
}
foreach (['channel', 'requests_id'] as $col) {
    $check("installation : colonne answers.$col", $DB->fieldExists('glpi_plugin_satisfactionclient_answers', $col));
}
foreach (array_keys(PluginSatisfactionclientConfig::COLUMNS) as $col) {
    $check("installation : réglage $col", $DB->fieldExists('glpi_plugin_satisfactionclient_configs', $col));
}
$check('installation : action automatique sendsurveys', countElementsInTable('glpi_crontasks', [
    'itemtype' => 'PluginSatisfactionclientRequest', 'name' => 'sendsurveys',
]) === 1);
$check('installation : droit du plugin dans les profils', countElementsInTable('glpi_profilerights', [
    'name' => 'plugin_satisfactionclient_answer',
]) > 0);
$check('installation : modèles de notification', countElementsInTable('glpi_notificationtemplates', [
    'comment' => 'plugin:satisfactionclient',
]) === 2);
$check('installation : enquête par mail coupée au départ', PluginSatisfactionclientConfig::getInt('mail_enabled') === 0);

// --- Modèles de mails --------------------------------------------------------------------------------------------
$tags = [
    'survey' => ['satisfaction.lien', 'satisfaction.validite', 'ticket.id', 'ticket.title', 'ticket.entity'],
    'alert'  => ['ticket.id', 'ticket.title', 'ticket.entity', 'ticket.url', 'satisfaction.demandeur', 'satisfaction.technicien',
        'satisfaction.canal', 'satisfaction.question', 'satisfaction.reponse', 'satisfaction.reponses'],
];
foreach (PluginSatisfactionclientRequest::mailDefs() as $key => $def) {
    $check("mails : modèle « $key » à jour (neuf, ou ancien texte d'origine remplacé)", PluginSatisfactionclientMailtemplate::state($def) === 'current');
    $check("mails : modèle « $key » neutre", !preg_match('/<img|https?:/i', $def['subject'] . $def['html'] . $def['text']));
    foreach ($tags[$key] ?? [] as $tag) {
        $check("mails : modèle « $key », balise $tag", str_contains($def['html'], "##$tag##") && str_contains($def['text'], "##$tag##"));
    }
    // Un texte livré avant est remplacé sur place, un texte modifié est gardé ; le modèle est ensuite remis en état.
    $old = ['subject' => 'Ancien objet', 'html' => '<p>Ancien texte</p>', 'text' => 'Ancien texte'] + $def;
    PluginSatisfactionclientMailtemplate::write($old);
    PluginSatisfactionclientMailtemplate::upgrade([$def]);
    $check("mails : modèle « $key » modifié, gardé", PluginSatisfactionclientMailtemplate::state($def) === 'custom');
    PluginSatisfactionclientMailtemplate::upgrade([['previous' => [PluginSatisfactionclientMailtemplate::fingerprint($old['subject'], $old['html'])]] + $def]);
    $check("mails : modèle « $key » d'origine, remplacé", PluginSatisfactionclientMailtemplate::state($def) === 'current');
}

// Lecture sans effet : seule l'installation ajoute des colonnes (le plugin Statistiques lit ces tables).
$questionCode = (string) file_get_contents("$plugin/inc/question.class.php");
$ruleCode = (string) file_get_contents("$plugin/inc/rule.class.php");
$check('lecture : plus d\'ajout de colonne pendant la lecture des questions', !str_contains($questionCode, 'ensureSchemaCached'));
$check('lecture : plus d\'ajout de colonne pendant la lecture des conditions', substr_count($ruleCode, 'self::ensureSchema()') === 0);

$public = (string) @file_get_contents("$plugin/public/survey.php");
$check('page publique : public/survey.php', str_contains($public, 'PluginSatisfactionclientRequest::publicPage()'));

// --- Lien du plugin et textes ----------------------------------------------------------------------------------
$setup = (string) file_get_contents("$plugin/setup.php");
$check('setup : lien vers la documentation', str_contains($setup, 'https://jcd-glpi-plugins.github.io/satisfactionclient/')
    && !str_contains($setup, 'example.invalid'));
$question = (string) file_get_contents("$plugin/inc/question.class.php");
$check('question par défaut accentuée', str_contains($question, "La solution répond-elle à votre demande ?")
    && !str_contains($question . $install, 'Solution repond a votre demande'));
$texts = (string) file_get_contents("$plugin/front/config.form.php") . $question
    . (string) file_get_contents("$plugin/inc/survey.class.php")
    . (string) file_get_contents("$plugin/inc/request.class.php")
    . (string) file_get_contents("$plugin/inc/answer.class.php");
foreach (['Regle ajoutee', '>Libelle<', '>Echelle<', '>Operateur<', 'par defaut', 'configuree', 'deposer',
          'condition declenchee', "'Reponses :'", "'Entite : '", 'mail a ', 'cle existe deja', "l'envoie d'un mail"] as $typo) {
    $check("textes : plus de « $typo »", !str_contains($texts, $typo));
}

echo $failures === 0 ? "\nToutes les règles sont respectées.\n" : "\n$failures règle(s) en échec.\n";
exit($failures === 0 ? 0 : 1);
