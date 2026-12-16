<?php

/**
 * Installation et mise à jour : le même code crée une base neuve et remet à niveau une base d'une version
 * précédente (tables et colonnes manquantes, dates en TIMESTAMP, droit, modèle de notification, tâche automatique).
 * Rien n'est supprimé : questions, conditions, réglages et réponses restent.
 */
class PluginSatisfactionclientInstall
{
    public static function install(): bool
    {
        global $DB;

        $migration = new Migration(PLUGIN_SATISFACTIONCLIENT_VERSION);

        $charset = DBConnection::getDefaultCharset();
        $collation = DBConnection::getDefaultCollation();
        $keySign = DBConnection::getDefaultPrimaryKeySignOption();

        $table = 'glpi_plugin_satisfactionclient_answers';
        if (!$DB->tableExists($table)) {
            $query = <<<SQL
CREATE TABLE `$table` (
    `id` int $keySign NOT NULL auto_increment,
    `tickets_id` int $keySign NOT NULL,
    `entities_id` int $keySign NOT NULL,
    `users_id_requester` int $keySign NOT NULL,
    `users_id_technician` int $keySign NOT NULL DEFAULT 0,
    `itilsolutions_id` int $keySign DEFAULT NULL,
    `itilfollowups_id` int $keySign DEFAULT NULL,
    `question_key` varchar(64) NOT NULL,
    `question_label` varchar(255) NOT NULL,
    `answer_value` varchar(255) DEFAULT NULL,
    `answer_text` text,
    `date_answered` timestamp NULL DEFAULT NULL,
    `channel` varchar(10) NOT NULL DEFAULT 'window',
    `requests_id` int $keySign NOT NULL DEFAULT 0,
    PRIMARY KEY (`id`),
    KEY `tickets_id` (`tickets_id`),
    KEY `entities_id` (`entities_id`),
    KEY `users_id_requester` (`users_id_requester`),
    KEY `users_id_technician` (`users_id_technician`),
    KEY `itilsolutions_id` (`itilsolutions_id`),
    KEY `requests_id` (`requests_id`),
    KEY `channel` (`channel`),
    KEY `date_answered` (`date_answered`)
) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }
        // Mise à jour d'une base d'une version d'essai (1.1.x / 1.2.x) : canal de la réponse et enquête d'origine (les réponses existantes
        // viennent toutes de la fenêtre).
        self::addColumn($table, 'channel', "varchar(10) NOT NULL DEFAULT 'window'");
        self::addColumn($table, 'requests_id', "int $keySign NOT NULL DEFAULT 0");
        self::addIndex($table, 'requests_id');
        self::addIndex($table, 'channel');
        self::addIndex($table, 'date_answered');

        $questionsTable = 'glpi_plugin_satisfactionclient_questions';
        if (!$DB->tableExists($questionsTable)) {
            $query = <<<SQL
CREATE TABLE `$questionsTable` (
    `id` int $keySign NOT NULL auto_increment,
    `question_key` varchar(64) NOT NULL,
    `question_label` varchar(255) NOT NULL,
    `question_type` varchar(20) NOT NULL,
    `is_required` tinyint(1) NOT NULL DEFAULT 0,
    `is_visible` tinyint(1) NOT NULL DEFAULT 1,
    `visibility_mode` varchar(16) NOT NULL DEFAULT 'always',
    `scale` int NOT NULL DEFAULT 5,
    `position` int NOT NULL DEFAULT 0,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    UNIQUE KEY `question_key` (`question_key`),
    KEY `is_active` (`is_active`),
    KEY `position` (`position`)
) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }
        PluginSatisfactionclientQuestion::ensureSchema();

        if ($DB->tableExists($questionsTable)) {
            $dbu = new DbUtils();
            if ($dbu->countElementsInTable($questionsTable, []) === 0) {
                $defaults = [
                    [
                        'question_key' => 'service_rating',
                        'question_label' => 'Note du service (1-5)',
                        'question_type' => 'rating',
                        'is_required' => 1,
                        'scale' => 5,
                    ],
                    [
                        'question_key' => 'resolution_ok',
                        'question_label' => 'La solution répond-elle à votre demande ?',
                        'question_type' => 'yesno',
                        'is_required' => 1,
                        'scale' => 5,
                    ],
                    [
                        'question_key' => 'comment',
                        'question_label' => 'Commentaire',
                        'question_type' => 'text',
                        'is_required' => 0,
                        'scale' => 5,
                    ],
                ];

                $position = 1;
                foreach ($defaults as $default) {
                    $default['position'] = $position;
                    $default['is_active'] = 1;
                    $position++;
                    $DB->insert($questionsTable, $default);
                }
            }
        }

        $configTable = 'glpi_plugin_satisfactionclient_configs';
        if (!$DB->tableExists($configTable)) {
            $columns = '';
            foreach (PluginSatisfactionclientConfig::COLUMNS as $name => [$type]) {
                $columns .= "    `$name` $type,\n";
            }
            $query = <<<SQL
CREATE TABLE `$configTable` (
    `id` int $keySign NOT NULL auto_increment,
    `intro_text` text,
{$columns}    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }
        self::addColumn($configTable, 'intro_text', 'text');
        foreach (PluginSatisfactionclientConfig::COLUMNS as $name => [$type]) {
            self::addColumn($configTable, $name, $type);
        }
        PluginSatisfactionclientConfig::ensureDefaults();

        $rulesTable = 'glpi_plugin_satisfactionclient_rules';
        if (!$DB->tableExists($rulesTable)) {
            $query = <<<SQL
CREATE TABLE `$rulesTable` (
    `id` int $keySign NOT NULL auto_increment,
    `trigger_key` varchar(64) NOT NULL,
    `operator` varchar(12) NOT NULL,
    `trigger_value` varchar(255) DEFAULT NULL,
    `target_key` varchar(64) NOT NULL,
    `action` varchar(16) NOT NULL DEFAULT 'always',
    `require_on_match` tinyint(1) NOT NULL DEFAULT 0,
    `mail_to` varchar(255) DEFAULT NULL,
    `is_active` tinyint(1) NOT NULL DEFAULT 1,
    `date_creation` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    KEY `trigger_key` (`trigger_key`),
    KEY `target_key` (`target_key`),
    KEY `is_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }
        PluginSatisfactionclientRule::ensureSchema();

        // Enquêtes proposées (fenêtre ou mail) : une ligne par client et par ticket clos.
        $requestsTable = 'glpi_plugin_satisfactionclient_requests';
        if (!$DB->tableExists($requestsTable)) {
            $query = <<<SQL
CREATE TABLE `$requestsTable` (
    `id` int $keySign NOT NULL auto_increment,
    `tickets_id` int $keySign NOT NULL DEFAULT 0,
    `entities_id` int $keySign NOT NULL DEFAULT 0,
    `itilsolutions_id` int $keySign NOT NULL DEFAULT 0,
    `users_id` int $keySign NOT NULL DEFAULT 0,
    `email` varchar(255) NOT NULL DEFAULT '',
    `channel` varchar(10) NOT NULL DEFAULT 'mail',
    `reason` varchar(20) NOT NULL DEFAULT '',
    `status` varchar(16) NOT NULL DEFAULT 'pending',
    `token_hash` char(64) DEFAULT NULL,
    `rating` decimal(5,2) DEFAULT NULL,
    `scale` int DEFAULT NULL,
    `comment` text,
    `date_creation` timestamp NULL DEFAULT NULL,
    `date_send` timestamp NULL DEFAULT NULL,
    `date_sent` timestamp NULL DEFAULT NULL,
    `date_answered` timestamp NULL DEFAULT NULL,
    `date_expiration` timestamp NULL DEFAULT NULL,
    `date_mod` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `token_hash` (`token_hash`),
    KEY `tickets_id` (`tickets_id`),
    KEY `entities_id` (`entities_id`),
    KEY `users_id` (`users_id`),
    KEY `email` (`email`),
    KEY `status` (`status`),
    KEY `channel` (`channel`),
    KEY `date_send` (`date_send`),
    KEY `date_creation` (`date_creation`)
) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }

        // Fréquence : nombre de tickets clos de chaque client depuis sa dernière enquête.
        $frequenciesTable = 'glpi_plugin_satisfactionclient_frequencies';
        if (!$DB->tableExists($frequenciesTable)) {
            $query = <<<SQL
CREATE TABLE `$frequenciesTable` (
    `id` int $keySign NOT NULL auto_increment,
    `users_id` int $keySign NOT NULL DEFAULT 0,
    `email` varchar(255) NOT NULL DEFAULT '',
    `nb_since` int NOT NULL DEFAULT 0,
    `date_last` timestamp NULL DEFAULT NULL,
    `date_mod` timestamp NULL DEFAULT NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `requester` (`users_id`, `email`)
) ENGINE=InnoDB DEFAULT CHARSET={$charset} COLLATE={$collation} ROW_FORMAT=DYNAMIC;
SQL;
            $DB->doQuery($query);
        }

        // Dates des anciennes versions en DATETIME (signalées par GLPI) : converties en TIMESTAMP, données gardées.
        self::toTimestamp($table, 'date_answered');
        self::toTimestamp($rulesTable, 'date_creation');
        // 1.0.2 : plusieurs questions « note » ; la note d'une enquête devient leur moyenne (4,33). Notes existantes gardées.
        self::toDecimal($requestsTable, 'rating');

        $migration->executeMigration();

        PluginSatisfactionclientProfile::install();
        PluginSatisfactionclientRequest::ensureTemplate();
        CronTask::register(PluginSatisfactionclientRequest::class, 'sendsurveys', 5 * MINUTE_TIMESTAMP, [
            'comment' => 'Satisfaction client : envoi des enquêtes par mail, expiration des liens',
            'mode'    => CronTask::MODE_EXTERNAL,
        ]);

        return true;
    }

    private static function addColumn(string $table, string $field, string $definition): void
    {
        global $DB;

        if ($DB->tableExists($table) && !$DB->fieldExists($table, $field)) {
            $DB->doQuery("ALTER TABLE `$table` ADD `$field` $definition");
        }
    }

    private static function addIndex(string $table, string $field): void
    {
        global $DB;

        if (!$DB->tableExists($table) || !$DB->fieldExists($table, $field)) {
            return;
        }
        foreach ($DB->doQuery("SHOW INDEX FROM `$table` WHERE Column_name = '" . $DB->escape($field) . "'") as $row) {
            return;
        }
        $DB->doQuery("ALTER TABLE `$table` ADD INDEX `$field` (`$field`)");
    }

    private static function toTimestamp(string $table, string $field): void
    {
        global $DB;

        if (!$DB->tableExists($table) || !$DB->fieldExists($table, $field)) {
            return;
        }
        $type = '';
        foreach ($DB->listFields($table) as $name => $info) {
            if ($name === $field) {
                $type = strtolower((string) ($info['Type'] ?? ''));
            }
        }
        if ($type === 'datetime') {
            $DB->doQuery("ALTER TABLE `$table` MODIFY `$field` timestamp NULL DEFAULT NULL");
        }
    }

    private static function toDecimal(string $table, string $field): void
    {
        global $DB;

        if (!$DB->tableExists($table) || !$DB->fieldExists($table, $field)) {
            return;
        }
        foreach ($DB->listFields($table) as $name => $info) {
            if ($name === $field && str_starts_with(strtolower((string) ($info['Type'] ?? '')), 'int')) {
                $DB->doQuery("ALTER TABLE `$table` MODIFY `$field` decimal(5,2) DEFAULT NULL");
            }
        }
    }

    public static function uninstall(): bool
    {
        global $DB;

        $migration = new Migration(PLUGIN_SATISFACTIONCLIENT_VERSION);
        foreach ([
            'glpi_plugin_satisfactionclient_frequencies',
            'glpi_plugin_satisfactionclient_requests',
            'glpi_plugin_satisfactionclient_rules',
            'glpi_plugin_satisfactionclient_configs',
            'glpi_plugin_satisfactionclient_questions',
            'glpi_plugin_satisfactionclient_answers',
        ] as $table) {
            $migration->dropTable($table);
        }
        $migration->executeMigration();

        PluginSatisfactionclientProfile::uninstall();
        PluginSatisfactionclientRequest::removeTemplate();
        PluginSatisfactionclientConfig::removeGlpiConfig();
        CronTask::unregister('satisfactionclient');
        $DB->delete('glpi_displaypreferences', ['itemtype' => PluginSatisfactionclientRequest::class]);

        return true;
    }
}
