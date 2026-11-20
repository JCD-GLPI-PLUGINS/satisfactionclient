<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

/**
 * Conditions des questions : afficher, masquer, rendre obligatoire, envoyer un mail. Elles se règlent dans la
 * fenêtre de chaque question (page de configuration) ; cette classe les lit, les nettoie et les supprime.
 */
class PluginSatisfactionclientRule
{
    private const TABLE = 'glpi_plugin_satisfactionclient_rules';
    public const VALID_OPERATORS = ['eq', 'neq', 'lt', 'lte', 'gt', 'gte', 'is_empty', 'not_empty'];
    public const VALID_ACTIONS = ['require', 'show', 'hide', 'email'];

    /** Colonnes ajoutées par les versions 1.1.x : posées par l'installation (mise à jour d'une ancienne base). */
    public static function ensureSchema(): void
    {
        global $DB;

        if (!$DB->tableExists(self::TABLE)) {
            return;
        }

        if (!$DB->fieldExists(self::TABLE, 'action')) {
            $DB->doQuery("ALTER TABLE `" . self::TABLE . "` ADD `action` varchar(16) NOT NULL DEFAULT 'require'");
        }
        if (!$DB->fieldExists(self::TABLE, 'require_on_match')) {
            $DB->doQuery("ALTER TABLE `" . self::TABLE . "` ADD `require_on_match` tinyint(1) NOT NULL DEFAULT 0");
        }
        if (!$DB->fieldExists(self::TABLE, 'mail_to')) {
            $DB->doQuery("ALTER TABLE `" . self::TABLE . "` ADD `mail_to` varchar(255) DEFAULT NULL");
        }
    }

    public static function getAll(): array
    {
        global $DB;

        if (!$DB->tableExists(self::TABLE)) {
            return [];
        }

        $rows = [];
        foreach ($DB->request(['FROM' => self::TABLE, 'ORDER' => ['id ASC']]) as $row) {
            $rows[] = $row;
        }

        return $rows;
    }

    public static function getActiveRules(): array
    {
        global $DB;

        if (!$DB->tableExists(self::TABLE)) {
            return [];
        }

        $iterator = $DB->request([
            'FROM' => self::TABLE,
            'WHERE' => [
                'is_active' => 1,
            ],
            'ORDER' => ['id ASC'],
        ]);

        $rules = [];
        foreach ($iterator as $row) {
            $action = $row['action'] ?? 'show';
            if (!in_array($action, self::VALID_ACTIONS, true)) {
                $action = 'show';
            }
            $rules[] = [
                'trigger' => $row['trigger_key'],
                'operator' => $row['operator'],
                'value' => $row['trigger_value'],
                'target' => $row['target_key'],
                'action' => $action,
                'require_on_match' => !empty($row['require_on_match']) ? 1 : 0,
                'mail_to' => $row['mail_to'] ?? '',
            ];
        }

        return $rules;
    }

    /** Une question supprimée emporte les conditions qui la visent ou qui dépendent de sa réponse. */
    public static function deleteForQuestion(string $questionKey): void
    {
        global $DB;

        if ($questionKey === '' || !$DB->tableExists(self::TABLE)) {
            return;
        }
        $DB->delete(self::TABLE, ['target_key' => $questionKey]);
        $DB->delete(self::TABLE, ['trigger_key' => $questionKey]);
    }

    public static function getOperators(): array
    {
        return [
            'eq' => '=',
            'neq' => '!=',
            'lt' => '<',
            'lte' => '<=',
            'gt' => '>',
            'gte' => '>=',
            'is_empty' => 'est vide',
            'not_empty' => 'non vide',
        ];
    }
}
