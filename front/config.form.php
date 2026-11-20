<?php

include '../../../inc/includes.php';

$plugin = new Plugin();
if (!$plugin->isInstalled('satisfactionclient') || !$plugin->isActivated('satisfactionclient')) {
    throw new \Glpi\Exception\Http\NotFoundHttpException();
}

Session::checkRight('config', UPDATE);

PluginSatisfactionclientQuestion::ensureDefaults();
PluginSatisfactionclientConfig::ensureDefaults();

$csrf_token = Session::getNewCSRFToken(true);
$config_url = Plugin::getWebDir('satisfactionclient') . '/front/config.form.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (
        empty($_POST['_glpi_csrf_token'])
        || !defined('GLPI_VERSION')
        || version_compare((string) GLPI_VERSION, '11.0.0', '<')
    ) {
        Session::checkCSRF($_POST, true);
    }
}

function sc_sync_question_rules(string $questionKey, array $input): void
{
    global $DB;

    if ($questionKey === '') {
        return;
    }

    $rulesTable = 'glpi_plugin_satisfactionclient_rules';
    if (!$DB->tableExists($rulesTable)) {
        return;
    }

    $DB->delete($rulesTable, [
        'target_key' => $questionKey,
        'action' => ['show', 'hide', 'require', 'email'],
    ]);

    $visibilityMode = (string) ($input['visibility_mode'] ?? 'always');
    $displayTrigger = trim((string) ($input['display_trigger_key'] ?? ''));
    $displayOperator = trim((string) ($input['display_operator'] ?? 'eq'));
    $displayValue = trim((string) ($input['display_trigger_value'] ?? ''));

    if ($visibilityMode === 'hide_by_default' && $displayTrigger !== '') {
        $DB->insert($rulesTable, [
            'trigger_key' => $displayTrigger,
            'operator' => $displayOperator,
            'trigger_value' => $displayValue,
            'target_key' => $questionKey,
            'action' => 'show',
            'is_active' => 1,
            'date_creation' => sc_current_timestamp(),
        ]);
    } elseif ($visibilityMode === 'show_by_default' && $displayTrigger !== '') {
        $DB->insert($rulesTable, [
            'trigger_key' => $displayTrigger,
            'operator' => $displayOperator,
            'trigger_value' => $displayValue,
            'target_key' => $questionKey,
            'action' => 'hide',
            'is_active' => 1,
            'date_creation' => sc_current_timestamp(),
        ]);
    }

    $requireTrigger = trim((string) ($input['require_trigger_key'] ?? ''));
    $requireOperator = trim((string) ($input['require_operator'] ?? 'eq'));
    $requireValue = trim((string) ($input['require_trigger_value'] ?? ''));
    if ($requireTrigger !== '') {
        $DB->insert($rulesTable, [
            'trigger_key' => $requireTrigger,
            'operator' => $requireOperator,
            'trigger_value' => $requireValue,
            'target_key' => $questionKey,
            'action' => 'require',
            'is_active' => 1,
            'date_creation' => sc_current_timestamp(),
        ]);
    }

    $mailTrigger = trim((string) ($input['mail_trigger_key'] ?? ''));
    $mailOperator = trim((string) ($input['mail_operator'] ?? 'eq'));
    $mailValue = trim((string) ($input['mail_trigger_value'] ?? ''));
    $mailTo = trim((string) ($input['mail_to'] ?? ''));
    if ($mailTrigger !== '' && $mailTo !== '') {
        $DB->insert($rulesTable, [
            'trigger_key' => $mailTrigger,
            'operator' => $mailOperator,
            'trigger_value' => $mailValue,
            'target_key' => $questionKey,
            'action' => 'email',
            'mail_to' => $mailTo,
            'is_active' => 1,
            'date_creation' => sc_current_timestamp(),
        ]);
    }
}

function sc_current_timestamp(): string
{
    static $current = null;

    if ($current === null) {
        $current = (string) ($_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s'));
    }

    return $current;
}

if (isset($_POST['export_config'])) {
    $export = [
        'version' => PLUGIN_SATISFACTIONCLIENT_VERSION,
        'exported_at' => sc_current_timestamp(),
        'intro_text' => PluginSatisfactionclientConfig::getIntroText(),
        'questions' => PluginSatisfactionclientQuestion::getAll(),
        'rules' => PluginSatisfactionclientRule::getAll(),
    ];

    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="satisfactionclient_config.json"');
    echo json_encode($export, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($_POST['import_config'])) {
    $file = $_FILES['config_file'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        Session::addMessageAfterRedirect('Fichier invalide.', true, ERROR);
        Html::redirect($config_url);
    }

    $content = file_get_contents($file['tmp_name']);
    $data = json_decode((string) $content, true);
    if (!is_array($data)) {
        Session::addMessageAfterRedirect('JSON invalide.', true, ERROR);
        Html::redirect($config_url);
    }

    // Tout est contrôlé avant d'écrire : un fichier refusé ne touche à rien.
    $imported = [];
    foreach (($data['questions'] ?? []) as $index => $question) {
        if (!is_array($question)) {
            continue;
        }
        $key = PluginSatisfactionclientQuestion::normalizeKey((string) ($question['question_key'] ?? ''));
        $label = trim((string) ($question['question_label'] ?? ''));
        if ($key === '' || $label === '' || isset($imported[$key])) {
            continue;
        }
        $type = PluginSatisfactionclientQuestion::normalizeType((string) ($question['question_type'] ?? 'text'));
        $imported[$key] = [
            'question_key' => $key,
            'question_label' => mb_substr($label, 0, 255),
            'question_type' => $type,
            'is_required' => $type === 'rating' || !empty($question['is_required']) ? 1 : 0,
            'is_visible' => 1,
            'visibility_mode' => PluginSatisfactionclientQuestion::normalizeVisibilityMode($question['visibility_mode'] ?? 'always'),
            'scale' => max(2, (int) ($question['scale'] ?? 5)),
            'position' => (int) ($question['position'] ?? 0) * 1000 + (int) $index,
            'is_active' => !empty($question['is_active']) ? 1 : 0,
        ];
    }
    $activeRatings = count(array_filter($imported, static fn(array $q): bool => $q['question_type'] === 'rating' && $q['is_active'] === 1));
    if ($imported === [] || $activeRatings !== 1) {
        Session::addMessageAfterRedirect('Import refusé : le fichier doit contenir exactement une question active de type note.', true, ERROR);
        Html::redirect($config_url);
    }
    uasort($imported, static fn(array $a, array $b): int => $a['position'] <=> $b['position']);
    $position = 1;
    foreach ($imported as $key => $question) {
        $imported[$key]['position'] = $position++;
    }

    $rulesIn = [];
    foreach (($data['rules'] ?? []) as $rule) {
        if (!is_array($rule)) {
            continue;
        }
        $trigger = PluginSatisfactionclientQuestion::normalizeKey((string) ($rule['trigger_key'] ?? ''));
        $target = PluginSatisfactionclientQuestion::normalizeKey((string) ($rule['target_key'] ?? ''));
        $operator = (string) ($rule['operator'] ?? 'eq');
        $action = (string) ($rule['action'] ?? 'show');
        if (!isset($imported[$trigger], $imported[$target])
            || !in_array($operator, PluginSatisfactionclientRule::VALID_OPERATORS, true)
            || !in_array($action, PluginSatisfactionclientRule::VALID_ACTIONS, true)) {
            continue;
        }
        $rulesIn[] = [
            'trigger_key' => $trigger,
            'operator' => $operator,
            'trigger_value' => in_array($operator, ['is_empty', 'not_empty'], true) ? '' : mb_substr(trim((string) ($rule['trigger_value'] ?? '')), 0, 255),
            'target_key' => $target,
            'action' => $action,
            'require_on_match' => !empty($rule['require_on_match']) ? 1 : 0,
            'mail_to' => $action === 'email' ? mb_substr(trim((string) ($rule['mail_to'] ?? '')), 0, 255) : '',
            'is_active' => !empty($rule['is_active']) ? 1 : 0,
            'date_creation' => sc_current_timestamp(),
        ];
    }

    global $DB;
    $DB->beginTransaction();
    try {
        PluginSatisfactionclientConfig::updateIntroText((string) ($data['intro_text'] ?? ''));

        $DB->delete('glpi_plugin_satisfactionclient_questions', ['id' => ['>', 0]]);
        foreach ($imported as $record) {
            $DB->insert('glpi_plugin_satisfactionclient_questions', $record);
        }
        $DB->delete('glpi_plugin_satisfactionclient_rules', ['id' => ['>', 0]]);
        foreach ($rulesIn as $record) {
            $DB->insert('glpi_plugin_satisfactionclient_rules', $record);
        }

        $DB->commit();
        Session::addMessageAfterRedirect(sprintf('Configuration importée : %d question(s), %d condition(s).', count($imported), count($rulesIn)), false, INFO);
    } catch (Throwable $e) {
        $DB->rollBack();
        Session::addMessageAfterRedirect('Erreur lors de l\'import.', true, ERROR);
    }
    Html::redirect($config_url);
}

if (isset($_POST['add_question'])) {
    $error = null;
    $ok = PluginSatisfactionclientQuestion::add($_POST, $error);
    if ($ok) {
        $questionKey = PluginSatisfactionclientQuestion::normalizeKey((string) ($_POST['question_key'] ?? ''));
        if ($questionKey === '') {
            $questionKey = PluginSatisfactionclientQuestion::normalizeKey((string) ($_POST['question_label'] ?? ''));
        }
        sc_sync_question_rules($questionKey, $_POST);
        Session::addMessageAfterRedirect('Question ajoutée.', false, INFO);
    } else {
        Session::addMessageAfterRedirect($error ?: 'Erreur lors de la création.', true, ERROR);
    }
    Html::redirect($config_url);
}

if (isset($_POST['update_question'])) {
    $error = null;
    $id = (int) ($_POST['id'] ?? 0);
    $ok = PluginSatisfactionclientQuestion::update($id, $_POST, $error);
    if ($ok) {
        $questionKey = trim((string) ($_POST['question_key'] ?? ''));
        if ($questionKey !== '') {
            sc_sync_question_rules($questionKey, $_POST);
        }
        Session::addMessageAfterRedirect('Question mise à jour.', false, INFO);
    } else {
        Session::addMessageAfterRedirect($error ?: 'Erreur lors de la mise à jour.', true, ERROR);
    }
    Html::redirect($config_url);
}

if (isset($_POST['delete_question'])) {
    $id = (int) ($_POST['delete_question'] ?? 0);
    if (PluginSatisfactionclientQuestion::delete($id)) {
        Session::addMessageAfterRedirect('Question supprimée.', false, INFO);
    } else {
        Session::addMessageAfterRedirect('Erreur lors de la suppression.', true, ERROR);
    }
    Html::redirect($config_url);
}

if (isset($_POST['update_intro'])) {
    $text = (string) ($_POST['intro_text'] ?? '');
    if (PluginSatisfactionclientConfig::updateIntroText($text)) {
        Session::addMessageAfterRedirect('Texte mis à jour.', false, INFO);
    } else {
        Session::addMessageAfterRedirect('Erreur lors de la mise à jour du texte.', true, ERROR);
    }
    Html::redirect($config_url);
}

if (isset($_POST['save_order'])) {
    $order = $_POST['order'] ?? [];
    if (!is_array($order)) {
        $order = [];
    }
    PluginSatisfactionclientQuestion::updateOrder($order);
    Session::addMessageAfterRedirect('Ordre mis à jour.', false, INFO);
    Html::redirect($config_url);
}

if (isset($_POST['save_settings'])) {
    $errors = PluginSatisfactionclientConfig::saveSettings($_POST);
    if ($errors === []) {
        Session::addMessageAfterRedirect('Réglages enregistrés.', false, INFO);
    } else {
        Session::addMessageAfterRedirect(implode('<br>', array_map('htmlescape', $errors)), true, ERROR);
    }
    Html::redirect($config_url);
}

$editId = (int) ($_GET['id'] ?? 0);
$editQuestion = $editId > 0 ? PluginSatisfactionclientQuestion::getById($editId) : null;
$questions = PluginSatisfactionclientQuestion::getAll();
$questionLabelMap = [];
foreach ($questions as $question) {
    $questionLabelMap[$question['question_key']] = $question['question_label'];
}
$introText = PluginSatisfactionclientConfig::getIntroText();
$rules = PluginSatisfactionclientRule::getAll();
$rulesByTarget = [];
foreach ($rules as $rule) {
    $target = $rule['target_key'] ?? '';
    if ($target === '') {
        continue;
    }
    $action = $rule['action'] ?? '';
    if (in_array($action, ['show', 'hide'], true)) {
        $rulesByTarget[$target]['display'] = $rule;
        $rulesByTarget[$target]['visibility_mode'] = $action === 'show'
            ? 'hide_by_default'
            : 'show_by_default';
    } elseif ($action === 'require') {
        $rulesByTarget[$target]['require'] = $rule;
    } elseif ($action === 'email') {
        $rulesByTarget[$target]['mail'] = $rule;
    }
}

Html::header('Satisfaction client', $config_url, 'plugins', 'satisfactionclient', 'config');

$hint = static fn(string $text): string => " <i class='ti ti-info-circle text-secondary' title='" . htmlescape($text) . "' aria-label='" . htmlescape($text) . "'></i>";
$checked = static fn(string $name): string => PluginSatisfactionclientConfig::getInt($name) === 1 ? ' checked' : '';
$mailOn = PluginSatisfactionclientRequest::mailOn();

echo "<form method='post' action='" . $config_url . "'>";
echo "<div class='row g-3 mb-3'>";

echo "<div class='col-lg-4'><div class='card h-100'>";
echo "<div class='card-header'><h3 class='card-title'><i class='ti ti-calendar-repeat me-2'></i>Quand demander l'avis</h3></div>";
echo "<div class='card-body'>";
echo "<label class='form-label' for='sc_frequency'>Fréquence par client" . $hint("Le premier ticket clos d'un client, puis un sur X. Vaut pour la fenêtre et pour le mail. 1 = à chaque ticket.") . "</label>";
echo "<div class='input-group mb-3'><span class='input-group-text'>1 ticket sur</span>";
echo "<input type='number' class='form-control' id='sc_frequency' name='frequency' min='1' max='100' value='" . PluginSatisfactionclientConfig::getInt('frequency') . "'></div>";
echo "<label class='form-label' for='sc_domains'>Domaines exclus" . $hint("Adresses de ces domaines : jamais d'enquête (comptes internes, techniciens demandeurs).") . "</label>";
echo "<input type='text' class='form-control' id='sc_domains' name='exclude_domains' maxlength='255' value='" . htmlescape((string) PluginSatisfactionclientConfig::get('exclude_domains')) . "' placeholder='exemple.fr, autre.fr'>";
echo "<label class='form-label mt-3'>Entités exclues" . $hint("Les tickets de ces entités, sous-entités comprises, ne déclenchent jamais d'enquête : ni fenêtre, ni mail.") . "</label>";
echo Dropdown::show(Entity::class, [
    'name'     => 'excluded_entities[]',
    'value'    => PluginSatisfactionclientConfig::excludedEntities(),
    'multiple' => true,
    'width'    => '100%',
    'display'  => false,
]);
echo "</div></div></div>";

echo "<div class='col-lg-4'><div class='card h-100'>";
echo "<div class='card-header'><h3 class='card-title'><i class='ti ti-thumb-up me-2'></i>Fenêtre à l'approbation</h3></div>";
echo "<div class='card-body'>";
echo "<p class='text-secondary small mb-2'>Le client approuve lui-même la solution, dans l'interface simplifiée.</p>";
$skip = PluginSatisfactionclientConfig::getInt('allow_skip') === 1;
echo "<label class='form-check'><input class='form-check-input' type='radio' name='allow_skip' value='0'" . ($skip ? '' : ' checked') . "><span class='form-check-label'>Réponse obligatoire pour approuver</span></label>";
echo "<label class='form-check'><input class='form-check-input' type='radio' name='allow_skip' value='1'" . ($skip ? ' checked' : '') . "><span class='form-check-label'>Le client peut passer" . $hint("Un bouton « Passer » approuve la solution sans répondre. Aucun mail ne suit.") . "</span></label>";
echo "</div></div></div>";

echo "<div class='col-lg-4'><div class='card h-100'>";
echo "<div class='card-header'><h3 class='card-title'><i class='ti ti-mail me-2'></i>Enquête par mail</h3>";
echo "<div class='card-actions'><label class='form-check form-switch m-0'><input class='form-check-input' type='checkbox' name='mail_enabled' value='1'" . $checked('mail_enabled') . "><span class='form-check-label'>Activée</span></label></div></div>";
echo "<div class='card-body'>";
echo "<div class='form-label'>Quand le ticket est clos" . $hint("Chaque demandeur reçoit un lien personnel, qui s'ouvre sans compte GLPI.") . "</div>";
foreach ([
    'mail_on_approval'  => 'approuvé par un autre que le client',
    'mail_on_autoclose' => 'clos automatiquement par GLPI',
    'mail_on_close'     => 'passé à « Clos » par un technicien',
] as $name => $label) {
    echo "<label class='form-check'><input class='form-check-input' type='checkbox' name='" . $name . "' value='1'" . $checked($name) . "><span class='form-check-label'>" . htmlescape($label) . "</span></label>";
}
echo "<div class='row g-2 mt-1'>";
echo "<div class='col-6'><label class='form-label' for='sc_delay'>Envoi après" . $hint("0 = au passage suivant de la tâche automatique.") . "</label><div class='input-group'><input type='number' class='form-control' id='sc_delay' name='send_delay' min='0' max='720' value='" . PluginSatisfactionclientConfig::getInt('send_delay') . "'><span class='input-group-text'>h</span></div></div>";
echo "<div class='col-6'><label class='form-label' for='sc_days'>Lien valable</label><div class='input-group'><input type='number' class='form-control' id='sc_days' name='link_days' min='1' max='365' value='" . PluginSatisfactionclientConfig::getInt('link_days') . "'><span class='input-group-text'>jours</span></div></div>";
echo "</div>";
echo "<label class='form-label mt-2'>Modèle de notification" . $hint("Se modifie dans Configuration › Notifications › Modèles de notifications.") . "</label>";
echo Dropdown::show(NotificationTemplate::class, [
    'name'      => 'notificationtemplates_id',
    'value'     => PluginSatisfactionclientConfig::getInt('notificationtemplates_id'),
    'condition' => ['itemtype' => 'Ticket'],
    'display'   => false,
    'width'     => '100%',
]);
echo "<div class='mt-2 small'>" . ($mailOn
    ? "<span class='badge bg-green-lt'>Notifications de GLPI actives</span>"
    : "<span class='badge bg-orange-lt' title='Configuration › Notifications'>Notifications de GLPI coupées : rien ne part</span>");
if (PluginSatisfactionclientRequest::canView()) {
    echo " <a class='ms-1' href='" . PluginSatisfactionclientRequest::getSearchURL() . "'>Enquêtes envoyées</a>";
}
echo "</div>";
echo "</div></div></div>";

echo "</div>";
echo "<div class='mb-4'>" . Html::submit('Enregistrer les réglages', ['name' => 'save_settings', 'class' => 'btn btn-primary']) . "</div>";
echo Html::closeForm(false);

echo "<div class='row g-3 mb-3'>";
echo "<div class='col-lg-6'><div class='card h-100'>";
echo "<div class='card-header'><h3 class='card-title'>Texte d'introduction" . $hint("Affiché en haut de l'enquête, dans la fenêtre comme sur la page du mail.") . "</h3></div>";
echo "<div class='card-body'>";
echo "<form method='post' action='" . $config_url . "'>";
echo "<textarea class='form-control' name='intro_text' rows='2'>" . htmlescape($introText) . "</textarea>";
echo "<div class='mt-2'>";
echo Html::submit('Enregistrer', ['name' => 'update_intro', 'class' => 'btn btn-outline-primary']);
echo "</div>";
echo Html::closeForm(false);
echo "</div></div></div>";

echo "<div class='col-lg-6'><div class='card h-100'>";
echo "<div class='card-header'><h3 class='card-title'>Import / Export" . $hint("L'import remplace toutes les questions et conditions ; les réponses déjà enregistrées ne bougent pas.") . "</h3></div>";
echo "<div class='card-body'>";
echo "<div class='row g-2 align-items-end'>";
echo "<div class='col-md-8'>";
echo "<form method='post' action='" . $config_url . "' enctype='multipart/form-data' class='d-flex gap-2'>";
echo "<input class='form-control' type='file' name='config_file' accept='application/json' required>";
echo Html::submit('Importer', ['name' => 'import_config', 'class' => 'btn btn-outline-primary']);
echo Html::closeForm(false);
echo "</div>";
echo "<div class='col-md-4 text-md-end'>";
echo "<form method='post' action='" . $config_url . "'>";
echo Html::submit('Exporter', ['name' => 'export_config', 'class' => 'btn btn-outline-secondary']);
echo Html::closeForm(false);
echo "</div>";
echo "</div>";
echo "</div></div></div>";
echo "</div>";

echo "<div class='modal fade' id='scQuestionModal' tabindex='-1' aria-hidden='true'>";
echo "<div class='modal-dialog modal-lg'>";
echo "<div class='modal-content'>";
echo "<form method='post' action='" . $config_url . "' id='sc_question_form'>";
echo Html::hidden('_glpi_csrf_token', ['value' => $csrf_token]);
echo "<input type='hidden' name='id' id='sc_question_id' value=''>";
echo "<input type='hidden' name='question_key' id='sc_question_key' value=''>";
echo "<div class='modal-header'>";
echo "<h5 class='modal-title' id='scQuestionModalTitle'>Nouvelle question</h5>";
echo "<span class='ms-2 text-muted' id='scQuestionModalName'></span>";
echo "<button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>";
echo "</div>";
echo "<div class='modal-body'>";
echo "<div class='row g-3'>";

echo "<div class='col-md-6'>";
echo "<label class='form-label mb-1'>Libellé</label>";
echo Html::input('question_label', [
    'value' => '',
    'id' => 'sc_question_label',
    'class' => 'form-control',
    'required' => true,
    'maxlength' => 255,
]);
echo "</div>";

echo "<div class='col-md-3'>";
echo "<label class='form-label mb-1'>Type</label>";
echo "<select name='question_type' id='sc_question_type' class='form-select'>";
$types = [
    'rating' => 'Note',
    'yesno' => 'Oui/Non',
    'short_text' => 'Texte court',
    'text' => 'Texte long',
    'number' => 'Nombre',
    'date' => 'Date',
    'email' => 'Email',
];
foreach ($types as $value => $label) {
    echo "<option value='" . htmlescape($value) . "'>" . htmlescape($label) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-3'>";
echo "<label class='form-label mb-1'>Échelle</label>";
echo Html::input('scale', [
    'type' => 'number',
    'min' => 2,
    'value' => 5,
    'id' => 'sc_scale',
    'class' => 'form-control',
]);
echo "</div>";

echo "<div class='col-md-6 d-flex align-items-end'>";
echo "<div class='form-check me-3'>";
echo "<input class='form-check-input' type='checkbox' name='is_required' id='sc_required' value='1'>";
echo "<label class='form-check-label' for='sc_required'>Requis</label>";
echo "</div>";
echo "<div class='form-check'>";
echo "<input class='form-check-input' type='checkbox' name='is_active' id='sc_active' value='1' checked>";
echo "<label class='form-check-label' for='sc_active'>Actif</label>";
echo "</div>";
echo "</div>";

echo "<div class='col-12'><hr></div>";
echo "<div class='col-12'>";
echo "<h6 class='mb-2'>Condition pour afficher la question</h6>";
echo "<div class='text-muted small mb-2' id='sc_display_summary'></div>";
echo "</div>";

echo "<div class='col-md-4'>";
echo "<label class='form-label mb-1'>Mode</label>";
echo "<select name='visibility_mode' id='sc_visibility_mode' class='form-select'>";
echo "<option value='always'>Toujours visible</option>";
echo "<option value='hide_by_default'>Masquée par défaut, sauf si</option>";
echo "<option value='show_by_default'>Affichée par défaut, sauf si</option>";
echo "</select>";
echo "</div>";

echo "<div class='col-md-4' id='sc_display_trigger_group'>";
echo "<label class='form-label mb-1'>Question source</label>";
echo "<select name='display_trigger_key' id='sc_display_trigger_key' class='form-select'>";
echo "<option value=''>--</option>";
foreach ($questions as $question) {
    $key = $question['question_key'];
    $typeAttr = htmlescape((string) ($question['question_type'] ?? 'text'));
    $scaleAttr = (int) ($question['scale'] ?? 0);
    echo "<option value='" . htmlescape($key) . "' data-type='" . $typeAttr . "' data-scale='" . $scaleAttr . "'>"
        . htmlescape($question['question_label']) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-2' id='sc_display_operator_group'>";
echo "<label class='form-label mb-1'>Opérateur</label>";
echo "<select name='display_operator' id='sc_display_operator' class='form-select'>";
$operators = PluginSatisfactionclientRule::getOperators();
foreach ($operators as $value => $label) {
    echo "<option value='" . htmlescape($value) . "'>" . htmlescape($label) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-2' id='sc_display_value_group'>";
echo "<label class='form-label mb-1'>Valeur</label>";
echo "<div id='sc_display_value_container'>";
echo Html::input('display_trigger_value', [
    'value' => '',
    'id' => 'sc_display_value',
    'class' => 'form-control',
    'placeholder' => 'ex: 3',
]);
echo "</div>";
echo "</div>";

echo "<div class='col-12'><hr></div>";
echo "<div class='col-12'>";
echo "<h6 class='mb-2'>Règle pour rendre obligatoire</h6>";
echo "<div class='text-muted small mb-2' id='sc_require_summary'></div>";
echo "</div>";

echo "<div class='col-md-4'>";
echo "<label class='form-label mb-1'>Question source</label>";
echo "<select name='require_trigger_key' id='sc_require_trigger_key' class='form-select'>";
echo "<option value=''>--</option>";
foreach ($questions as $question) {
    $key = $question['question_key'];
    $typeAttr = htmlescape((string) ($question['question_type'] ?? 'text'));
    $scaleAttr = (int) ($question['scale'] ?? 0);
    echo "<option value='" . htmlescape($key) . "' data-type='" . $typeAttr . "' data-scale='" . $scaleAttr . "'>"
        . htmlescape($question['question_label']) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-2'>";
echo "<label class='form-label mb-1'>Opérateur</label>";
echo "<select name='require_operator' id='sc_require_operator' class='form-select'>";
foreach ($operators as $value => $label) {
    echo "<option value='" . htmlescape($value) . "'>" . htmlescape($label) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-2'>";
echo "<label class='form-label mb-1'>Valeur</label>";
echo "<div id='sc_require_value_container'>";
echo Html::input('require_trigger_value', [
    'value' => '',
    'id' => 'sc_require_value',
    'class' => 'form-control',
    'placeholder' => 'ex: 3',
]);
echo "</div>";
echo "</div>";

echo "<div class='col-12'><hr></div>";
echo "<div class='col-12'>";
echo "<h6 class='mb-2'>Condition pour l'envoi d'un mail</h6>";
echo "<div class='text-muted small mb-2' id='sc_mail_summary'></div>";
echo "</div>";

echo "<div class='col-md-4'>";
echo "<label class='form-label mb-1'>Question source</label>";
echo "<select name='mail_trigger_key' id='sc_mail_trigger_key' class='form-select'>";
echo "<option value=''>--</option>";
foreach ($questions as $question) {
    $key = $question['question_key'];
    $typeAttr = htmlescape((string) ($question['question_type'] ?? 'text'));
    $scaleAttr = (int) ($question['scale'] ?? 0);
    echo "<option value='" . htmlescape($key) . "' data-type='" . $typeAttr . "' data-scale='" . $scaleAttr . "'>"
        . htmlescape($question['question_label']) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-2'>";
echo "<label class='form-label mb-1'>Opérateur</label>";
echo "<select name='mail_operator' id='sc_mail_operator' class='form-select'>";
foreach ($operators as $value => $label) {
    echo "<option value='" . htmlescape($value) . "'>" . htmlescape($label) . "</option>";
}
echo "</select>";
echo "</div>";

echo "<div class='col-md-2'>";
echo "<label class='form-label mb-1'>Valeur</label>";
echo "<div id='sc_mail_value_container'>";
echo Html::input('mail_trigger_value', [
    'value' => '',
    'id' => 'sc_mail_value',
    'class' => 'form-control',
    'placeholder' => 'ex: 3',
]);
echo "</div>";
echo "</div>";

echo "<div class='col-md-4'>";
echo "<label class='form-label mb-1'>Envoyer un mail à</label>";
echo Html::input('mail_to', [
    'value' => '',
    'id' => 'sc_mail_to',
    'class' => 'form-control',
    'placeholder' => 'email1@domaine.com, email2@domaine.com',
]);
echo "</div>";
echo "</div>";
echo "</div>";
echo "<div class='modal-footer'>";
echo "<button type='button' class='btn btn-secondary' data-bs-dismiss='modal'>Annuler</button>";
echo "<button type='submit' class='btn btn-primary' id='sc_question_submit' name='add_question'>Enregistrer</button>";
echo "</div>";
echo "</form>";
echo "</div>";
echo "</div>";
echo "</div>";


echo "<div class='card'>";
echo "<div class='card-header'><h3 class='card-title mb-0'>Questions</h3></div>";
echo "<div class='card-body'>";

if (empty($questions)) {
    echo "<div class='alert alert-info mb-0'>Aucune question configurée.</div>";
} else {
    echo "<div class='d-flex justify-content-between align-items-center mb-2'>";
    echo "<div class='text-muted'>Glisser-déposer les lignes pour changer l'ordre d'affichage.</div>";
    echo "<div class='d-flex gap-2'>";
    echo "<button type='button' class='btn btn-sm btn-primary' id='sc_question_add_btn'>Ajouter une question</button>";
    echo Html::submit('Enregistrer l\'ordre', ['name' => 'save_order', 'class' => 'btn btn-sm btn-outline-primary', 'form' => 'sc-order-form']);
    echo "</div>";
    echo "</div>";
    echo "<form method='post' action='" . $config_url . "' id='sc-order-form' class='mb-2'>";
    echo Html::hidden('_glpi_csrf_token', ['value' => $csrf_token]);
    echo "</form>";

    echo "<div class='table-responsive'>";
    echo "<table class='table table-hover align-middle' id='sc-questions-table'>";
    echo "<thead><tr>";
    echo "<th></th>";
    echo "<th>Ordre</th>";
    echo "<th>Clé</th>";
    echo "<th>Libellé</th>";
    echo "<th>Type</th>";
    echo "<th>Échelle</th>";
    echo "<th>Requis</th>";
    echo "<th>Actif</th>";
    echo "<th class='text-end'>Actions</th>";
    echo "</tr></thead>";
    echo "<tbody>";
    $displayIndex = 1;
    foreach ($questions as $row) {
        $rowId = (int) $row['id'];
        $typeLabel = PluginSatisfactionclientQuestion::getTypeLabel($row['question_type']);
        $scaleLabel = $row['question_type'] === 'rating' ? (int) $row['scale'] : '-';
        echo "<tr data-id='" . $rowId . "'>";
        echo "<td class='text-muted text-center'><span class='sc-drag-handle' draggable='true' title='Déplacer' style='cursor: move;'>::</span>";
        echo "<input type='hidden' name='order[]' value='" . $rowId . "' form='sc-order-form'>";
        echo "</td>";
        echo "<td class='sc-order-index'>" . $displayIndex . "</td>";
        echo "<td>" . htmlescape($row['question_key']) . "</td>";
        echo "<td>" . htmlescape($row['question_label']) . "</td>";
        echo "<td>" . htmlescape($typeLabel) . "</td>";
        echo "<td>" . $scaleLabel . "</td>";
        echo "<td>" . (!empty($row['is_required']) ? 'Oui' : 'Non') . "</td>";
        echo "<td>" . (!empty($row['is_active']) ? 'Oui' : 'Non') . "</td>";
        echo "<td class='text-end'>";
        $displayRule = $rulesByTarget[$row['question_key']]['display'] ?? null;
        $requireRule = $rulesByTarget[$row['question_key']]['require'] ?? null;
        $mailRule = $rulesByTarget[$row['question_key']]['mail'] ?? null;
        $visibilityMode = $rulesByTarget[$row['question_key']]['visibility_mode'] ?? 'always';
        $qAttrs = [
            'data-question-id' => $rowId,
            'data-question-key' => $row['question_key'] ?? '',
            'data-question-label' => $row['question_label'] ?? '',
            'data-question-type' => $row['question_type'] ?? 'text',
            'data-question-scale' => $row['scale'] ?? 5,
            'data-question-required' => !empty($row['is_required']) ? '1' : '0',
            'data-question-active' => !empty($row['is_active']) ? '1' : '0',
            'data-visibility-mode' => $visibilityMode,
            'data-display-trigger' => $displayRule['trigger_key'] ?? '',
            'data-display-operator' => $displayRule['operator'] ?? 'eq',
            'data-display-value' => $displayRule['trigger_value'] ?? '',
            'data-require-trigger' => $requireRule['trigger_key'] ?? '',
            'data-require-operator' => $requireRule['operator'] ?? 'eq',
            'data-require-value' => $requireRule['trigger_value'] ?? '',
            'data-mail-trigger' => $mailRule['trigger_key'] ?? '',
            'data-mail-operator' => $mailRule['operator'] ?? 'eq',
            'data-mail-value' => $mailRule['trigger_value'] ?? '',
            'data-mail-to' => $mailRule['mail_to'] ?? '',
        ];
        $qAttrString = '';
        foreach ($qAttrs as $attr => $value) {
            $qAttrString .= ' ' . $attr . '="' . htmlescape((string) $value) . '"';
        }
        echo "<button type='button' class='btn btn-sm btn-outline-primary me-2 sc-question-edit'{$qAttrString}>Modifier</button>";
        echo "<form method='post' action='" . $config_url . "' style='display:inline-block'>";
        echo Html::hidden('_glpi_csrf_token', ['value' => $csrf_token]);
        echo "<button class='btn btn-sm btn-outline-danger' type='submit' name='delete_question' value='" . $rowId . "' onclick=\"return confirm('Supprimer cette question ?');\">Supprimer</button>";
        echo "</form>";
        echo "</td>";
        echo "</tr>";
        $displayIndex++;
    }
    echo "</tbody>";
    echo "</table>";
    echo "</div>";
}

echo "</div>";
echo "</div>";

echo Html::scriptBlock(<<<JAVASCRIPT
(function() {
  const setupCondition = function(prefix) {
    const triggerSelect = document.getElementById(prefix + '_trigger_key');
    const operatorSelect = document.getElementById(prefix + '_operator');
    const valueContainer = document.getElementById(prefix + '_value_container');
    if (!triggerSelect || !operatorSelect || !valueContainer) {
      return null;
    }

    const createValueControl = function(type, scale, currentValue) {
      let control;
      if (type === 'yesno') {
        control = document.createElement('select');
        control.className = 'form-select';
        const emptyOption = document.createElement('option');
        emptyOption.value = '';
        emptyOption.textContent = '--';
        control.appendChild(emptyOption);
        const yesOption = document.createElement('option');
        yesOption.value = '1';
        yesOption.textContent = 'Oui';
        const noOption = document.createElement('option');
        noOption.value = '0';
        noOption.textContent = 'Non';
        control.appendChild(yesOption);
        control.appendChild(noOption);
        if (currentValue === '1' || currentValue === '0') {
          control.value = currentValue;
        }
      } else {
        control = document.createElement('input');
        control.className = 'form-control';
        if (type === 'rating') {
          control.type = 'number';
          control.min = '1';
          if (scale && Number.isFinite(scale)) {
            control.max = String(scale);
          }
          control.step = '1';
        } else if (type === 'number') {
          control.type = 'number';
          control.step = '1';
        } else if (type === 'date') {
          control.type = 'date';
        } else if (type === 'email') {
          control.type = 'email';
        } else {
          control.type = 'text';
        }
        control.value = currentValue || '';
      }
      var namePrefix = prefix === 'sc_display'
        ? 'display'
        : (prefix === 'sc_require' ? 'require' : (prefix === 'sc_mail' ? 'mail' : prefix));
      control.name = namePrefix + '_trigger_value';
      control.id = prefix + '_value';
      return control;
    };

    const updateValueControl = function() {
      const selected = triggerSelect.options[triggerSelect.selectedIndex];
      const type = selected ? (selected.dataset.type || 'text').toLowerCase() : 'text';
      const scale = selected ? parseInt(selected.dataset.scale || '0', 10) : 0;
      const namePrefix = prefix === 'sc_display'
        ? 'display'
        : (prefix === 'sc_require' ? 'require' : (prefix === 'sc_mail' ? 'mail' : prefix));
      const current = valueContainer.querySelector('[name="' + namePrefix + '_trigger_value"]');
      const currentValue = current ? current.value : '';
      const nextControl = createValueControl(type, scale, currentValue);
      valueContainer.innerHTML = '';
      valueContainer.appendChild(nextControl);
    };

    const updateOperatorOptions = function() {
      const selected = triggerSelect.options[triggerSelect.selectedIndex];
      const type = selected ? (selected.dataset.type || 'text').toLowerCase() : 'text';
      let allowed;
      if (type === 'yesno') {
        allowed = ['eq', 'neq', 'is_empty', 'not_empty'];
      } else if (type === 'rating' || type === 'number' || type === 'date') {
        allowed = ['eq', 'neq', 'lt', 'lte', 'gt', 'gte', 'is_empty', 'not_empty'];
      } else {
        allowed = ['eq', 'neq', 'is_empty', 'not_empty'];
      }
      Array.prototype.forEach.call(operatorSelect.options, function(option) {
        const isAllowed = allowed.indexOf(option.value) !== -1;
        option.disabled = !isAllowed;
        option.hidden = !isAllowed;
        if (!isAllowed && option.selected) {
          option.selected = false;
        }
      });
      if (!operatorSelect.value) {
        for (let i = 0; i < operatorSelect.options.length; i++) {
          const option = operatorSelect.options[i];
          if (!option.disabled) {
            option.selected = true;
            break;
          }
        }
      }
    };

    const toggleValue = function() {
      const namePrefix = prefix === 'sc_display'
        ? 'display'
        : (prefix === 'sc_require' ? 'require' : (prefix === 'sc_mail' ? 'mail' : prefix));
      const current = valueContainer.querySelector('[name="' + namePrefix + '_trigger_value"]');
      if (!current) {
        return;
      }
      const op = operatorSelect.value;
      const disable = op === 'is_empty' || op === 'not_empty';
      current.disabled = disable;
      if (disable) {
        current.value = '';
      }
    };

    triggerSelect.addEventListener('change', function() {
      updateOperatorOptions();
      updateValueControl();
      toggleValue();
    });
    operatorSelect.addEventListener('change', toggleValue);
    updateOperatorOptions();
    updateValueControl();
    toggleValue();

    return { triggerSelect, operatorSelect, valueContainer };
  };

  const modalEl = document.getElementById('scQuestionModal');
  if (!modalEl) {
    return;
  }
  const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
  const addBtn = document.getElementById('sc_question_add_btn');
  const form = document.getElementById('sc_question_form');
  const submitBtn = document.getElementById('sc_question_submit');
  const titleEl = document.getElementById('scQuestionModalTitle');
  const nameEl = document.getElementById('scQuestionModalName');
  const idInput = document.getElementById('sc_question_id');
  const keyInput = document.getElementById('sc_question_key');
  const labelInput = document.getElementById('sc_question_label');
  const typeSelect = document.getElementById('sc_question_type');
  const scaleInput = document.getElementById('sc_scale');
  const visibilitySelect = document.getElementById('sc_visibility_mode');
  const requiredInput = document.getElementById('sc_required');
  const activeInput = document.getElementById('sc_active');
  const displaySummary = document.getElementById('sc_display_summary');
  const requireSummary = document.getElementById('sc_require_summary');
  const mailSummary = document.getElementById('sc_mail_summary');
  const mailToInput = document.getElementById('sc_mail_to');

  const displayControls = setupCondition('sc_display');
  const requireControls = setupCondition('sc_require');
  const mailControls = setupCondition('sc_mail');
  const displayTriggerGroup = document.getElementById('sc_display_trigger_group');
  const displayOperatorGroup = document.getElementById('sc_display_operator_group');
  const displayValueGroup = document.getElementById('sc_display_value_group');

  const setSelectValue = function(select, value) {
    if (!select) return;
    Array.prototype.forEach.call(select.options, function(option) {
      option.selected = option.value === value;
    });
  };

  const buildDisplaySummary = function() {
    if (!displaySummary) {
      return;
    }
    const mode = visibilitySelect ? visibilitySelect.value : 'always';
    if (mode === 'always') {
      displaySummary.textContent = 'Toujours visible';
      return;
    }
    const triggerLabel = displayControls && displayControls.triggerSelect.selectedOptions.length
      ? displayControls.triggerSelect.selectedOptions[0].textContent.trim()
      : '...';
    const operatorLabel = displayControls && displayControls.operatorSelect.selectedOptions.length
      ? displayControls.operatorSelect.selectedOptions[0].textContent.trim()
      : '';
    const valueInput = displayControls ? displayControls.valueContainer.querySelector('[name="display_trigger_value"]') : null;
    let valueText = '';
    if (displayControls && (displayControls.operatorSelect.value === 'is_empty' || displayControls.operatorSelect.value === 'not_empty')) {
      valueText = '';
    } else if (valueInput) {
      let displayValue = valueInput.value || '';
      if (valueInput.tagName === 'SELECT' && valueInput.selectedOptions.length) {
        displayValue = valueInput.selectedOptions[0].textContent.trim();
      }
      valueText = displayValue ? ' ' + displayValue : ' ...';
    }
    const modeText = mode === 'hide_by_default' ? 'masquée' : 'affichée';
    displaySummary.textContent = 'Par défaut la question est ' + modeText
      + ', sauf si ' + triggerLabel + ' ' + operatorLabel + valueText;
  };

  const toggleDisplayCondition = function() {
    if (!visibilitySelect) {
      return;
    }
    const enabled = visibilitySelect.value !== 'always';
    [displayTriggerGroup, displayOperatorGroup, displayValueGroup].forEach(function(group) {
      if (group) {
        group.style.display = enabled ? '' : 'none';
      }
    });
    if (!enabled) {
      if (displayControls) {
        setSelectValue(displayControls.triggerSelect, '');
        setSelectValue(displayControls.operatorSelect, 'eq');
        displayControls.triggerSelect.dispatchEvent(new Event('change'));
      }
    }
  };

  const buildRequireSummary = function() {
    if (!requireSummary) {
      return;
    }
    const triggerLabel = requireControls && requireControls.triggerSelect.selectedOptions.length
      ? requireControls.triggerSelect.selectedOptions[0].textContent.trim()
      : '...';
    const operatorLabel = requireControls && requireControls.operatorSelect.selectedOptions.length
      ? requireControls.operatorSelect.selectedOptions[0].textContent.trim()
      : '';
    const valueInput = requireControls ? requireControls.valueContainer.querySelector('[name="require_trigger_value"]') : null;
    let valueText = '';
    if (requireControls && (requireControls.operatorSelect.value === 'is_empty' || requireControls.operatorSelect.value === 'not_empty')) {
      valueText = '';
    } else if (valueInput) {
      let displayValue = valueInput.value || '';
      if (valueInput.tagName === 'SELECT' && valueInput.selectedOptions.length) {
        displayValue = valueInput.selectedOptions[0].textContent.trim();
      }
      valueText = displayValue ? ' ' + displayValue : ' ...';
    }
    requireSummary.textContent = 'Obligatoire si ' + triggerLabel + ' ' + operatorLabel + valueText;
  };

  const buildMailSummary = function() {
    if (!mailSummary) {
      return;
    }
    const triggerLabel = mailControls && mailControls.triggerSelect.selectedOptions.length
      ? mailControls.triggerSelect.selectedOptions[0].textContent.trim()
      : '...';
    const operatorLabel = mailControls && mailControls.operatorSelect.selectedOptions.length
      ? mailControls.operatorSelect.selectedOptions[0].textContent.trim()
      : '';
    const valueInput = mailControls ? mailControls.valueContainer.querySelector('[name="mail_trigger_value"]') : null;
    let valueText = '';
    if (mailControls && (mailControls.operatorSelect.value === 'is_empty' || mailControls.operatorSelect.value === 'not_empty')) {
      valueText = '';
    } else if (valueInput) {
      let displayValue = valueInput.value || '';
      if (valueInput.tagName === 'SELECT' && valueInput.selectedOptions.length) {
        displayValue = valueInput.selectedOptions[0].textContent.trim();
      }
      valueText = displayValue ? ' ' + displayValue : ' ...';
    }
    const mailTo = mailToInput ? mailToInput.value.trim() : '';
    const mailLabel = mailTo !== '' ? mailTo : '...';
    mailSummary.textContent = 'Si ' + triggerLabel + ' ' + operatorLabel + valueText + ' alors envoyer un mail à ' + mailLabel;
  };

  const resetForm = function() {
    if (form) form.reset();
    if (idInput) idInput.value = '';
    if (keyInput) keyInput.value = '';
    if (labelInput) labelInput.value = '';
    if (scaleInput) scaleInput.value = 5;
    if (submitBtn) submitBtn.name = 'add_question';
    if (titleEl) titleEl.textContent = 'Nouvelle question';
    if (nameEl) nameEl.textContent = '';
    if (typeSelect) setSelectValue(typeSelect, 'rating');
    if (visibilitySelect) setSelectValue(visibilitySelect, 'always');
    if (requiredInput) requiredInput.checked = false;
    if (activeInput) activeInput.checked = true;
    if (keyInput) keyInput.readOnly = false;
    if (displayControls) {
      setSelectValue(displayControls.triggerSelect, '');
      setSelectValue(displayControls.operatorSelect, 'eq');
      displayControls.triggerSelect.dispatchEvent(new Event('change'));
    }
    if (requireControls) {
      setSelectValue(requireControls.triggerSelect, '');
      setSelectValue(requireControls.operatorSelect, 'eq');
      requireControls.triggerSelect.dispatchEvent(new Event('change'));
    }
    if (mailControls) {
      setSelectValue(mailControls.triggerSelect, '');
      setSelectValue(mailControls.operatorSelect, 'eq');
      mailControls.triggerSelect.dispatchEvent(new Event('change'));
    }
    if (mailToInput) {
      mailToInput.value = '';
    }
    buildDisplaySummary();
    buildRequireSummary();
    buildMailSummary();
    toggleDisplayCondition();
  };

  const openForEdit = function(button) {
    resetForm();
    if (idInput) idInput.value = button.getAttribute('data-question-id') || '';
    if (keyInput) {
      keyInput.value = button.getAttribute('data-question-key') || '';
      keyInput.readOnly = true;
    }
    if (labelInput) labelInput.value = button.getAttribute('data-question-label') || '';
    if (scaleInput) scaleInput.value = button.getAttribute('data-question-scale') || 5;
    if (submitBtn) submitBtn.name = 'update_question';
    if (titleEl) titleEl.textContent = 'Modifier la question';
    if (nameEl) nameEl.textContent = button.getAttribute('data-question-label') || '';
    setSelectValue(typeSelect, button.getAttribute('data-question-type') || 'text');
    setSelectValue(visibilitySelect, button.getAttribute('data-visibility-mode') || 'always');
    if (requiredInput) requiredInput.checked = button.getAttribute('data-question-required') === '1';
    if (activeInput) activeInput.checked = button.getAttribute('data-question-active') !== '0';
    if (displayControls) {
      setSelectValue(displayControls.triggerSelect, button.getAttribute('data-display-trigger') || '');
      setSelectValue(displayControls.operatorSelect, button.getAttribute('data-display-operator') || 'eq');
      displayControls.triggerSelect.dispatchEvent(new Event('change'));
      const valueInput = displayControls.valueContainer.querySelector('[name="display_trigger_value"]');
      if (valueInput) valueInput.value = button.getAttribute('data-display-value') || '';
    }
    if (requireControls) {
      setSelectValue(requireControls.triggerSelect, button.getAttribute('data-require-trigger') || '');
      setSelectValue(requireControls.operatorSelect, button.getAttribute('data-require-operator') || 'eq');
      requireControls.triggerSelect.dispatchEvent(new Event('change'));
      const valueInput = requireControls.valueContainer.querySelector('[name="require_trigger_value"]');
      if (valueInput) valueInput.value = button.getAttribute('data-require-value') || '';
    }
    if (mailControls) {
      setSelectValue(mailControls.triggerSelect, button.getAttribute('data-mail-trigger') || '');
      setSelectValue(mailControls.operatorSelect, button.getAttribute('data-mail-operator') || 'eq');
      mailControls.triggerSelect.dispatchEvent(new Event('change'));
      const valueInput = mailControls.valueContainer.querySelector('[name="mail_trigger_value"]');
      if (valueInput) valueInput.value = button.getAttribute('data-mail-value') || '';
    }
    if (mailToInput) {
      mailToInput.value = button.getAttribute('data-mail-to') || '';
    }
    buildDisplaySummary();
    buildRequireSummary();
    buildMailSummary();
    toggleDisplayCondition();
    modal.show();
  };

  if (addBtn) {
    addBtn.addEventListener('click', function() {
      resetForm();
      modal.show();
    });
  }

  document.querySelectorAll('.sc-question-edit').forEach(function(btn) {
    btn.addEventListener('click', function() {
      openForEdit(btn);
    });
  });

  if (labelInput && keyInput) {
    let manual = keyInput.value.trim() !== '';
    const slugify = function(value) {
      return value
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');
    };
    const updateAutoKey = function() {
      if (manual || keyInput.readOnly) {
        return;
      }
      keyInput.value = slugify(labelInput.value);
    };
    keyInput.addEventListener('input', function() {
      manual = keyInput.value.trim() !== '';
    });
    labelInput.addEventListener('input', updateAutoKey);
    updateAutoKey();
  }

  if (typeSelect && scaleInput) {
    const toggleScale = function() {
      const isRating = typeSelect.value === 'rating';
      scaleInput.disabled = !isRating;
      if (!isRating && scaleInput.value === '') {
        scaleInput.value = '5';
      }
    };
    typeSelect.addEventListener('change', toggleScale);
    toggleScale();
  }

  const table = document.getElementById('sc-questions-table');
  if (table) {
    const tbody = table.querySelector('tbody');
    let draggingRow = null;
    const refreshIndex = function() {
      const rows = tbody.querySelectorAll('tr[data-id]');
      rows.forEach(function(row, index) {
        const cell = row.querySelector('.sc-order-index');
        if (cell) {
          cell.textContent = String(index + 1);
        }
      });
    };
    tbody.addEventListener('dragstart', function(event) {
      const handle = event.target.closest('.sc-drag-handle');
      if (!handle) {
        return;
      }
      draggingRow = handle.closest('tr[data-id]');
      if (!draggingRow) {
        return;
      }
      event.dataTransfer.effectAllowed = 'move';
      draggingRow.classList.add('table-active');
    });
    tbody.addEventListener('dragend', function() {
      if (draggingRow) {
        draggingRow.classList.remove('table-active');
      }
      draggingRow = null;
    });
    tbody.addEventListener('dragover', function(event) {
      if (!draggingRow) {
        return;
      }
      const row = event.target.closest('tr[data-id]');
      if (!row || row === draggingRow) {
        return;
      }
      event.preventDefault();
      const rect = row.getBoundingClientRect();
      const before = event.clientY < rect.top + rect.height / 2;
      tbody.insertBefore(draggingRow, before ? row : row.nextSibling);
      refreshIndex();
    });
    tbody.addEventListener('drop', function(event) {
      if (draggingRow) {
        event.preventDefault();
      }
    });
    refreshIndex();
  }

  if (form) {
    form.addEventListener('input', function() {
      buildDisplaySummary();
      buildRequireSummary();
      buildMailSummary();
    });
    form.addEventListener('change', function() {
      buildDisplaySummary();
      buildRequireSummary();
      buildMailSummary();
    });
  }

  if (visibilitySelect) {
    visibilitySelect.addEventListener('change', function() {
      toggleDisplayCondition();
      buildDisplaySummary();
    });
  }
  toggleDisplayCondition();
})();
JAVASCRIPT
);

Html::footer();


