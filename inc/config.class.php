<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

/**
 * Réglages du plugin : une seule ligne dans glpi_plugin_satisfactionclient_configs.
 *
 * COLUMNS est la source unique des réglages : l'installation crée les colonnes d'après elle, la page de
 * configuration et les lectures prennent leurs valeurs par défaut ici.
 */
class PluginSatisfactionclientConfig
{
    private const TABLE = 'glpi_plugin_satisfactionclient_configs';
    private const DEFAULT_INTRO_TEXT = 'Merci de noter le service.';

    /** Réglage => [type SQL, valeur par défaut]. */
    public const COLUMNS = [
        // Enquête par mail : coupée tant que l'administrateur ne l'a pas activée (aucun mail ne part après la mise à jour).
        'mail_enabled'             => ['tinyint NOT NULL DEFAULT 0', 0],
        // mail_on_approval et mail_on_autoclose ne servent plus depuis 1.0.2 (le mail part à la solution) ; gardés tels quels.
        'mail_on_approval'         => ['tinyint NOT NULL DEFAULT 1', 1],
        'mail_on_autoclose'        => ['tinyint NOT NULL DEFAULT 1', 1],
        'mail_on_close'            => ['tinyint NOT NULL DEFAULT 1', 1],
        // Une enquête au premier ticket d'un client, puis une tous les « frequency » tickets (1 = à chaque ticket).
        'frequency'                => ['int NOT NULL DEFAULT 1', 1],
        // Délai entre la clôture et l'envoi du mail, en heures.
        'send_delay'               => ['int NOT NULL DEFAULT 0', 0],
        // Validité du lien reçu par mail, en jours.
        'link_days'                => ['int NOT NULL DEFAULT 30', 30],
        'notificationtemplates_id' => ['int unsigned NOT NULL DEFAULT 0', 0],
        // Modèle du mail envoyé quand une réponse remplit une condition (depuis 1.0.3).
        'notificationtemplates_id_alert' => ['int unsigned NOT NULL DEFAULT 0', 0],
        'exclude_domains'          => ["varchar(255) NOT NULL DEFAULT 'jcd-groupe.fr, pclease.fr'", 'jcd-groupe.fr, pclease.fr'],
        // Fenêtre à l'approbation : 0 = réponse obligatoire pour approuver, 1 = le client peut passer.
        'allow_skip'               => ['tinyint NOT NULL DEFAULT 0', 0],
    ];

    private static ?array $row = null;
    private static ?array $excludedScope = null;

    /** Contexte de la configuration de GLPI où sont rangées les entités exclues. */
    private const GLPI_CONTEXT = 'plugin:satisfactionclient';

    public static function ensureDefaults(): void
    {
        global $DB;

        if (!$DB->tableExists(self::TABLE)) {
            return;
        }

        $dbu = new DbUtils();
        if ($dbu->countElementsInTable(self::TABLE, []) > 0) {
            return;
        }

        $DB->insert(self::TABLE, [
            'intro_text' => self::DEFAULT_INTRO_TEXT,
        ]);
        self::$row = null;
    }

    private static function row(): array
    {
        global $DB;

        if (self::$row !== null) {
            return self::$row;
        }
        self::$row = [];
        if (!$DB->tableExists(self::TABLE)) {
            return self::$row;
        }
        foreach ($DB->request(['FROM' => self::TABLE, 'ORDER' => 'id ASC', 'LIMIT' => 1]) as $row) {
            self::$row = $row;
        }
        return self::$row;
    }

    /** Valeur d'un réglage (valeur par défaut si la colonne n'existe pas encore). */
    public static function get(string $name)
    {
        $row = self::row();
        if (array_key_exists($name, $row) && $row[$name] !== null) {
            return $row[$name];
        }
        return self::COLUMNS[$name][1] ?? null;
    }

    public static function getInt(string $name): int
    {
        return (int) self::get($name);
    }

    public static function getIntroText(): string
    {
        $text = trim((string) (self::row()['intro_text'] ?? ''));
        return $text !== '' ? $text : self::DEFAULT_INTRO_TEXT;
    }

    public static function updateIntroText(string $text): bool
    {
        $text = trim($text);
        return self::update(['intro_text' => $text !== '' ? $text : self::DEFAULT_INTRO_TEXT]);
    }

    /** Enregistre des réglages ; seules les colonnes connues sont écrites. */
    public static function update(array $values): bool
    {
        global $DB;

        if (!$DB->tableExists(self::TABLE)) {
            return false;
        }
        self::ensureDefaults();

        $known = array_merge(['intro_text'], array_keys(self::COLUMNS));
        $set = [];
        foreach ($values as $name => $value) {
            if (in_array($name, $known, true) && $DB->fieldExists(self::TABLE, $name)) {
                $set[$name] = $value;
            }
        }
        if ($set === []) {
            return true;
        }

        $id = (int) (self::row()['id'] ?? 0);
        self::$row = null;
        if ($id > 0) {
            return (bool) $DB->update(self::TABLE, $set, ['id' => $id]);
        }
        return (bool) $DB->insert(self::TABLE, $set);
    }

    /**
     * Réglages de l'enquête, lus dans le formulaire de la page de configuration.
     *
     * @return string[] erreurs de saisie (rien n'est enregistré s'il y en a)
     */
    public static function saveSettings(array $post): array
    {
        $errors = [];
        $frequency = (int) ($post['frequency'] ?? 1);
        if ($frequency < 1 || $frequency > 100) {
            $errors[] = 'Fréquence : un nombre de 1 à 100.';
        }
        $delay = (int) ($post['send_delay'] ?? 0);
        if ($delay < 0 || $delay > 720) {
            $errors[] = "Délai d'envoi : de 0 à 720 heures.";
        }
        $days = (int) ($post['link_days'] ?? 30);
        if ($days < 1 || $days > 365) {
            $errors[] = 'Validité du lien : de 1 à 365 jours.';
        }
        $domains = self::normalizeDomains((string) ($post['exclude_domains'] ?? ''));
        $entities = is_array($post['excluded_entities'] ?? null) ? $post['excluded_entities'] : [];
        if (mb_strlen($domains) > 255) {
            $errors[] = 'Domaines exclus : 255 caractères au plus.';
        }
        if ($errors !== []) {
            return $errors;
        }

        self::update([
            'mail_enabled'             => !empty($post['mail_enabled']) ? 1 : 0,
            'mail_on_close'            => !empty($post['mail_on_close']) ? 1 : 0,
            'frequency'                => $frequency,
            'send_delay'               => $delay,
            'link_days'                => $days,
            'notificationtemplates_id' => max(0, (int) ($post['notificationtemplates_id'] ?? 0)),
            'notificationtemplates_id_alert' => max(0, (int) ($post['notificationtemplates_id_alert'] ?? 0)),
            'exclude_domains'          => $domains,
            'allow_skip'               => !empty($post['allow_skip']) ? 1 : 0,
        ]);
        self::saveExcludedEntities($entities);
        return [];
    }

    /** « jcd-groupe.fr; @pclease.fr  » → « jcd-groupe.fr, pclease.fr ». */
    public static function normalizeDomains(string $raw): string
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', mb_strtolower($raw), -1, PREG_SPLIT_NO_EMPTY) as $domain) {
            $domain = ltrim(trim($domain), '@');
            if ($domain !== '' && preg_match('/^[a-z0-9.-]+$/', $domain)) {
                $out[$domain] = $domain;
            }
        }
        return implode(', ', $out);
    }

    /** @return string[] domaines exclus, en minuscules */
    public static function excludedDomains(): array
    {
        $list = self::normalizeDomains((string) self::get('exclude_domains'));
        return $list === '' ? [] : explode(', ', $list);
    }

    /** @return int[] entités exclues, telles que choisies (sans leurs sous-entités) */
    public static function excludedEntities(): array
    {
        $values = Config::getConfigurationValues(self::GLPI_CONTEXT, ['excluded_entities']);
        $list = json_decode((string) ($values['excluded_entities'] ?? '[]'), true);
        return is_array($list) ? array_values(array_unique(array_filter(array_map('intval', $list), static fn(int $id): bool => $id >= 0))) : [];
    }

    public static function saveExcludedEntities(array $ids): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn(int $id): bool => $id >= 0)));
        Config::setConfigurationValues(self::GLPI_CONTEXT, ['excluded_entities' => json_encode($ids)]);
        self::$excludedScope = null;
    }

    /** Le ticket d'une entité exclue (ou d'une de ses sous-entités) ne déclenche jamais d'enquête. */
    public static function isEntityExcluded(int $entities_id): bool
    {
        if (self::$excludedScope === null) {
            self::$excludedScope = [];
            foreach (self::excludedEntities() as $id) {
                foreach ((array) getSonsOf('glpi_entities', $id) as $son) {
                    self::$excludedScope[(int) $son] = true;
                }
                self::$excludedScope[$id] = true;
            }
        }
        return isset(self::$excludedScope[$entities_id]);
    }

    /** Désinstallation : la liste des entités exclues part avec le plugin. */
    public static function removeGlpiConfig(): void
    {
        Config::deleteConfigurationValues(self::GLPI_CONTEXT, ['excluded_entities']);
    }

    /** Une adresse d'un domaine exclu (ou d'un sous-domaine) ne reçoit jamais d'enquête. */
    public static function isExcluded(string $email): bool
    {
        $email = mb_strtolower(trim($email));
        $at = strrpos($email, '@');
        if ($at === false) {
            return false;
        }
        $domain = substr($email, $at + 1);
        foreach (self::excludedDomains() as $excluded) {
            if ($domain === $excluded || str_ends_with($domain, '.' . $excluded)) {
                return true;
            }
        }
        return false;
    }
}
