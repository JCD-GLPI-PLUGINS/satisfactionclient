<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

/**
 * Enquêtes de satisfaction proposées aux clients : une ligne par client et par ticket clos, quel que soit le canal.
 *
 * - Fenêtre : le client approuve lui-même la solution dans l'interface simplifiée ; la ligne note sa réponse ou
 *   son « Passer ».
 * - Mail : quelqu'un d'autre approuve, GLPI clôt le ticket tout seul, ou un technicien le passe à « Clos » ; chaque
 *   demandeur reçoit un lien personnel qui s'ouvre sans compte GLPI (public/survey.php).
 * - Fréquence : par client, pour les deux canaux, une enquête au premier ticket puis une tous les X tickets.
 *
 * La liste « Enquêtes de satisfaction » est la liste native de GLPI sur cette table.
 */
class PluginSatisfactionclientRequest extends CommonDBTM implements \Glpi\Search\DefaultSearchRequestInterface
{
    public static string $rightname = 'plugin_satisfactionclient_answer';

    public const TPL_COMMENT = 'plugin:satisfactionclient';
    private const FREQ_TABLE = 'glpi_plugin_satisfactionclient_frequencies';
    private const TPL_NAME = 'Satisfaction client : enquête par mail';

    /** États dont la ligne se supprime de la liste (ménage) : pas de réponse rattachée. */
    public const PURGEABLE = ['skipped', 'expired', 'cancelled', 'failed', 'removed'];

    /** Lien remis à la main (GLPI qui n'envoie pas de mails) : montré une fois après l'action. */
    private static string $lastUrl = '';

    public static function getTypeName($nb = 0)
    {
        return $nb > 1 ? 'Enquêtes de satisfaction' : 'Enquête de satisfaction';
    }

    public static function getIcon()
    {
        return 'ti ti-mood-smile';
    }

    public static function canView(): bool
    {
        return Session::haveRight(self::$rightname, READ);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canUpdate(): bool
    {
        return Session::haveRight(self::$rightname, UPDATE);
    }

    public static function canDelete(): bool
    {
        return false;
    }

    public static function canPurge(): bool
    {
        return Session::haveRight(self::$rightname, PURGE);
    }

    public static function getDefaultSearchRequest(): array
    {
        return ['sort' => 9, 'order' => 'DESC'];
    }

    public static function statuses(): array
    {
        return [
            'pending'   => 'À envoyer',
            'sent'      => 'Envoyée',
            'answered'  => 'Répondue',
            'skipped'   => 'Passée',
            'expired'   => 'Expirée',
            'cancelled' => 'Annulée',
            'failed'    => 'Non envoyée',
            'removed'   => 'Réponse supprimée',
        ];
    }

    public static function channels(): array
    {
        return ['window' => "Fenêtre à l'approbation", 'mail' => 'Mail'];
    }

    public static function reasons(): array
    {
        return [
            'solved'    => 'Solution ajoutée',
            'client'    => 'Approuvé par le client',
            'approval'  => 'Approuvé par un autre',
            'autoclose' => 'Clôture automatique',
            'closed'    => 'Clôture directe',
        ];
    }

    public static function now(int $shift = 0): string
    {
        $base = !empty($_SESSION['glpi_currenttime']) ? strtotime((string) $_SESSION['glpi_currenttime']) : time();
        return date('Y-m-d H:i:s', $base + $shift);
    }

    // ---- Liste native -----------------------------------------------------------------------------------

    public function rawSearchOptions()
    {
        $t = self::getTable();
        $off = ['massiveaction' => false];
        $tab = [];
        $tab[] = ['id' => 'common', 'name' => self::getTypeName(2)];
        $tab[] = ['id' => '1', 'table' => $t, 'field' => 'id', 'name' => 'ID', 'datatype' => 'itemlink'] + $off;
        $tab[] = ['id' => '2', 'table' => 'glpi_tickets', 'field' => 'name', 'linkfield' => 'tickets_id', 'name' => 'Ticket', 'datatype' => 'itemlink'] + $off;
        $tab[] = ['id' => '3', 'table' => 'glpi_users', 'field' => 'name', 'linkfield' => 'users_id', 'name' => 'Demandeur', 'datatype' => 'dropdown'] + $off;
        $tab[] = ['id' => '4', 'table' => $t, 'field' => 'email', 'name' => 'Adresse', 'datatype' => 'string'] + $off;
        $tab[] = ['id' => '5', 'table' => $t, 'field' => 'channel', 'name' => 'Canal', 'datatype' => 'specific', 'searchtype' => ['equals', 'notequals']] + $off;
        $tab[] = ['id' => '6', 'table' => $t, 'field' => 'reason', 'name' => 'Clôture', 'datatype' => 'specific', 'searchtype' => ['equals', 'notequals']] + $off;
        $tab[] = ['id' => '7', 'table' => $t, 'field' => 'status', 'name' => 'État', 'datatype' => 'specific', 'searchtype' => ['equals', 'notequals']] + $off;
        $tab[] = ['id' => '8', 'table' => $t, 'field' => 'rating', 'name' => 'Note', 'datatype' => 'specific', 'additionalfields' => ['scale'], 'searchtype' => ['equals', 'notequals', 'lessthan', 'morethan']] + $off;
        $tab[] = ['id' => '9', 'table' => $t, 'field' => 'date_creation', 'name' => 'Proposée le', 'datatype' => 'datetime'] + $off;
        $tab[] = ['id' => '10', 'table' => $t, 'field' => 'date_sent', 'name' => 'Envoyée le', 'datatype' => 'datetime'] + $off;
        $tab[] = ['id' => '11', 'table' => $t, 'field' => 'date_answered', 'name' => 'Répondue le', 'datatype' => 'datetime'] + $off;
        $tab[] = ['id' => '12', 'table' => $t, 'field' => 'date_expiration', 'name' => "Valable jusqu'au", 'datatype' => 'datetime'] + $off;
        $tab[] = ['id' => '13', 'table' => $t, 'field' => 'comment', 'name' => 'Détail', 'datatype' => 'text'] + $off;
        $tab[] = ['id' => '80', 'table' => 'glpi_entities', 'field' => 'completename', 'name' => 'Entité', 'datatype' => 'dropdown'] + $off;
        return $tab;
    }

    public static function getSpecificValueToDisplay($field, $values, array $options = [])
    {
        if (!is_array($values)) {
            $values = [$field => $values];
        }
        $value = (string) ($values[$field] ?? $values['name'] ?? '');
        switch ($field) {
            case 'status':
                return self::statusBadge($value);
            case 'channel':
                return htmlescape(self::channels()[$value] ?? $value);
            case 'reason':
                return htmlescape(self::reasons()[$value] ?? $value);
            case 'rating':
                $scale = (int) ($values['scale'] ?? 0);
                // Sur une ligne : la colonne est étroite, « 2 / 5 » ne doit pas se couper.
                return $value === '' ? ' ' : "<span class='text-nowrap'>" . htmlescape(self::formatRating($value, $scale)) . '</span>';
        }
        return parent::getSpecificValueToDisplay($field, $values, $options);
    }

    public static function getSpecificValueToSelect($field, $name = '', $values = '', array $options = [])
    {
        if (!is_array($values)) {
            $values = [$field => $values];
        }
        $lists = ['status' => self::statuses(), 'channel' => self::channels(), 'reason' => self::reasons()];
        if (isset($lists[$field])) {
            return Dropdown::showFromArray($name, $lists[$field], ['value' => $values[$field], 'display' => false]);
        }
        if ($field === 'rating') {
            return Html::input($name, ['value' => $values[$field], 'type' => 'number', 'min' => 1, 'step' => 'any', 'class' => 'form-control']);
        }
        return parent::getSpecificValueToSelect($field, $name, $values, $options);
    }

    public static function statusBadge(string $status): string
    {
        $color = [
            'answered'  => 'green',
            'sent'      => 'blue',
            'pending'   => 'orange',
            'failed'    => 'red',
        ][$status] ?? 'secondary';
        return "<span class='badge bg-{$color}-lt'>" . htmlescape(self::statuses()[$status] ?? $status) . '</span>';
    }

    /** Colonnes de départ de la liste (pour tous) : posées une fois. */
    public static function ensureDefaultDisplay(): void
    {
        global $DB;

        try {
            $t = DisplayPreference::getTable();
            $where = ['itemtype' => self::class, 'users_id' => 0];
            if (countElementsInTable($t, $where) > 0) {
                return;
            }
            $rank = 1;
            foreach ([2, 80, 3, 4, 5, 6, 7, 8, 9, 11] as $num) {
                $DB->insert($t, $where + ['num' => $num, 'rank' => $rank++, 'interface' => 'central']);
            }
        } catch (\Throwable $e) {
            // La liste s'affiche quand même, avec les colonnes minimales de GLPI.
        }
    }

    /** Compteurs en haut de la liste : envoyées, répondues (taux), en attente. */
    public static function showCounters(): void
    {
        global $DB;

        $counts = array_fill_keys(array_keys(self::statuses()), 0);
        foreach ($DB->request(['SELECT' => ['status', 'COUNT' => 'id AS n'], 'FROM' => self::getTable(), 'WHERE' => ['channel' => 'mail'], 'GROUPBY' => 'status']) as $row) {
            $counts[(string) $row['status']] = (int) $row['n'];
        }
        $sent = $counts['sent'] + $counts['answered'] + $counts['expired'] + $counts['removed'];
        $rate = $sent > 0 ? round(100 * $counts['answered'] / $sent) . ' %' : '-';
        $window = 0;
        foreach ($DB->request(['COUNT' => 'n', 'FROM' => self::getTable(), 'WHERE' => ['channel' => 'window', 'status' => 'answered']]) as $row) {
            $window = (int) $row['n'];
        }

        $cards = [
            ['Mails envoyés', $sent, 'ti-mail-forward', ''],
            ['Réponses par mail', $counts['answered'], 'ti-mail-check', 'Taux de réponse : ' . $rate],
            ['En attente de réponse', $counts['sent'], 'ti-clock', ''],
            ["Réponses à l'approbation", $window, 'ti-thumb-up', ''],
        ];
        echo "<div class='row g-2 mb-3'>";
        foreach ($cards as [$label, $value, $icon, $hint]) {
            // h-100 : les quatre cartes ont la même hauteur, même quand l'une porte une ligne de plus (taux de réponse).
            echo "<div class='col-6 col-lg-3'><div class='card card-sm h-100'><div class='card-body d-flex align-items-center gap-3'>";
            echo "<span class='avatar bg-primary-lt'><i class='ti " . $icon . "'></i></span>";
            echo "<div><div class='fw-bold fs-3'>" . (int) $value . "</div><div class='text-secondary'>" . htmlescape($label) . '</div>';
            if ($hint !== '') {
                echo "<div class='small text-secondary'>" . htmlescape($hint) . '</div>';
            }
            echo '</div></div></div></div>';
        }
        echo '</div>';
        if (!self::mailOn()) {
            echo "<div class='alert alert-warning'>Les notifications par mail de GLPI sont coupées : aucune enquête ne part par mail.</div>";
        } elseif (PluginSatisfactionclientConfig::getInt('mail_enabled') !== 1) {
            echo "<div class='alert alert-info'>L'enquête par mail est désactivée dans la configuration du plugin.</div>";
        }
    }

    public function getForbiddenStandardMassiveAction()
    {
        return array_merge(
            parent::getForbiddenStandardMassiveAction(),
            ['update', 'delete', 'restore', 'clone', 'add_transfer_list', 'amend_comment', 'add_note']
        );
    }

    public function getSpecificMassiveActions($checkitem = null)
    {
        $actions = [];
        if (self::canUpdate()) {
            $actions[self::class . MassiveAction::CLASS_ACTION_SEPARATOR . 'sendnow'] = "<i class='ti ti-send'></i>Envoyer maintenant";
            $actions[self::class . MassiveAction::CLASS_ACTION_SEPARATOR . 'cancel'] = "<i class='ti ti-x'></i>Annuler l'envoi";
        }
        return $actions;
    }

    public static function showMassiveActionsSubForm(MassiveAction $ma)
    {
        $labels = ['sendnow' => 'Envoyer maintenant', 'cancel' => "Annuler l'envoi"];
        if (!isset($labels[$ma->getAction()])) {
            return parent::showMassiveActionsSubForm($ma);
        }
        echo Html::submit($labels[$ma->getAction()], ['name' => 'massiveaction', 'class' => 'btn btn-primary']);
        return true;
    }

    public static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids)
    {
        global $DB;

        $action = $ma->getAction();
        if (!in_array($action, ['sendnow', 'cancel'], true)) {
            parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
            return;
        }
        foreach ($ids as $id) {
            if (!self::canUpdate() || !$item->getFromDB((int) $id)) {
                $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_NORIGHT);
                continue;
            }
            $who = htmlescape((string) ($item->fields['email'] ?? ''));
            if (($item->fields['status'] ?? '') !== 'pending') {
                $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
                $ma->addMessage($who . ' : seule une enquête « À envoyer » se traite ainsi.');
                continue;
            }
            if ($action === 'cancel') {
                $DB->update(self::getTable(), ['status' => 'cancelled', 'comment' => 'Envoi annulé à la main', 'date_mod' => self::now()], ['id' => (int) $id]);
                $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
                continue;
            }
            [$ok, $message] = self::sendRequest((int) $id, true);
            if ($ok && !self::mailOn() && self::$lastUrl !== '') {
                Session::addMessageAfterRedirect(
                    $who . " : notifications coupées sur ce GLPI, transmettez vous-même ce lien.<br>"
                    . "<input type='text' readonly class='form-control mt-1' onclick='this.select()' value='" . htmlescape(self::$lastUrl) . "'>",
                    true,
                    INFO
                );
            }
            $ma->itemDone($item->getType(), $id, $ok ? MassiveAction::ACTION_OK : MassiveAction::ACTION_KO);
            if (!$ok) {
                $ma->addMessage($who . ' : ' . htmlescape($message));
            }
        }
    }

    /** Seule une enquête sans réponse se supprime ; une réponse se supprime depuis l'onglet du ticket. */
    public function pre_deleteItem()
    {
        return in_array((string) ($this->fields['status'] ?? ''), self::PURGEABLE, true);
    }

    public function post_purgeItem()
    {
        self::history(
            (int) $this->fields['tickets_id'],
            'Satisfaction client : enquête supprimée de la liste (' . ($this->fields['email'] ?: self::channels()[$this->fields['channel']] ?? '') . ', '
            . mb_strtolower(self::statuses()[$this->fields['status']] ?? (string) $this->fields['status']) . ')'
        );
    }

    public function getErrorMessage($error, $object = '')
    {
        if ($error === ERROR_ON_ACTION) {
            return htmlescape((string) ($this->fields['email'] ?? '')) . " : une enquête répondue, envoyée ou à envoyer ne se supprime pas d'ici.";
        }
        return parent::getErrorMessage($error, $object);
    }

    public function defineTabs($options = [])
    {
        $tabs = [];
        $this->addDefaultFormTab($tabs);
        return $tabs;
    }

    /** Fiche d'une enquête : lecture seule, avec les réponses. */
    public function showForm($ID, array $options = [])
    {
        global $CFG_GLPI;

        if (!$this->getFromDB((int) $ID)) {
            return false;
        }
        $f = $this->fields;
        $ticket = new Ticket();
        $ticketLink = $ticket->getFromDB((int) $f['tickets_id'])
            ? "<a href='" . Ticket::getFormURLWithID((int) $f['tickets_id']) . "'>" . htmlescape($ticket->fields['name']) . ' (' . (int) $f['tickets_id'] . ')</a>'
            : htmlescape('Ticket ' . (int) $f['tickets_id'] . ' (supprimé)');
        $rows = [
            'Ticket'           => $ticketLink,
            'Entité'           => htmlescape(Dropdown::getDropdownName('glpi_entities', (int) $f['entities_id'])),
            'Demandeur'        => htmlescape(PluginSatisfactionclientSurvey::getUserDisplay((int) $f['users_id'], (string) $f['email'])),
            'Canal'            => htmlescape(self::channels()[$f['channel']] ?? $f['channel']),
            'Clôture'          => htmlescape(self::reasons()[$f['reason']] ?? $f['reason']),
            'État'             => self::statusBadge((string) $f['status']),
            'Proposée le'      => htmlescape(Html::convDateTime($f['date_creation'])),
            'Envoi prévu le'   => $f['channel'] === 'mail' ? htmlescape(Html::convDateTime($f['date_send'])) : '',
            'Envoyée le'       => htmlescape(Html::convDateTime($f['date_sent'])),
            "Valable jusqu'au" => htmlescape(Html::convDateTime($f['date_expiration'])),
            'Répondue le'      => htmlescape(Html::convDateTime($f['date_answered'])),
            'Détail'           => nl2br(htmlescape((string) $f['comment'])),
        ];
        echo "<div class='card'><div class='card-body'><div class='row g-3'>";
        echo "<div class='col-lg-5'><table class='table table-sm mb-0'>";
        foreach ($rows as $label => $value) {
            if ($value === '' || $value === '&nbsp;') {
                continue;
            }
            echo "<tr><th class='text-secondary fw-normal' style='width:40%'>" . htmlescape($label) . '</th><td>' . $value . '</td></tr>';
        }
        echo '</table></div>';
        echo "<div class='col-lg-7'>";
        PluginSatisfactionclientAnswer::showAnswersOfRequest((int) $ID);
        echo '</div></div></div></div>';
        return true;
    }

    // ---- Fréquence : par client, pour les deux canaux --------------------------------------------------------

    private static function freqKey(int $users_id, string $email): array
    {
        return $users_id > 0 ? ['users_id' => $users_id, 'email' => ''] : ['users_id' => 0, 'email' => mb_strtolower(trim($email))];
    }

    private static function freqRow(int $users_id, string $email): ?array
    {
        global $DB;

        foreach ($DB->request(['FROM' => self::FREQ_TABLE, 'WHERE' => self::freqKey($users_id, $email), 'LIMIT' => 1]) as $row) {
            return $row;
        }
        return null;
    }

    /** Est-ce le tour de ce client ? Premier ticket : oui ; ensuite un ticket sur « fréquence ». */
    public static function isTurn(int $users_id, string $email): bool
    {
        $frequency = max(1, PluginSatisfactionclientConfig::getInt('frequency'));
        $row = self::freqRow($users_id, $email);
        if ($row === null || $frequency === 1) {
            return true;
        }
        return (int) $row['nb_since'] + 1 >= $frequency;
    }

    /** Une enquête vient d'être proposée à ce client (fenêtre ou mail) : son compteur repart de zéro. */
    public static function markProposed(int $users_id, string $email): void
    {
        global $DB;

        $row = self::freqRow($users_id, $email);
        $set = ['nb_since' => 0, 'date_last' => self::now(), 'date_mod' => self::now()];
        if ($row === null) {
            $DB->insert(self::FREQ_TABLE, self::freqKey($users_id, $email) + $set);
        } else {
            $DB->update(self::FREQ_TABLE, $set, ['id' => (int) $row['id']]);
        }
    }

    /** Un ticket clos sans enquête pour ce client (pas son tour) : il compte pour la suivante. */
    public static function countTicket(int $users_id, string $email): void
    {
        global $DB;

        $row = self::freqRow($users_id, $email);
        if ($row === null) {
            // Jamais interrogé : son premier ticket aurait dû l'être ; rien à compter.
            return;
        }
        $DB->update(self::FREQ_TABLE, ['nb_since' => (int) $row['nb_since'] + 1, 'date_mod' => self::now()], ['id' => (int) $row['id']]);
    }

    // ---- Fenêtre ----------------------------------------------------------------------------------------

    /** La fenêtre s'ouvre-t-elle pour ce client, sur ce ticket ? */
    public static function windowWanted(Ticket $ticket, int $users_id): bool
    {
        if (PluginSatisfactionclientConfig::isEntityExcluded((int) $ticket->fields['entities_id'])) {
            return false;
        }
        $user = new User();
        $email = $user->getFromDB($users_id) ? (string) $user->getDefaultEmail() : '';
        if ($email !== '' && PluginSatisfactionclientConfig::isExcluded($email)) {
            return false;
        }
        $ticketId = (int) $ticket->getID();
        $solutionId = PluginSatisfactionclientSurvey::getLastSolutionId($ticketId);
        if (PluginSatisfactionclientSurvey::hasExistingAnswers($ticketId, $solutionId, $users_id)) {
            return false;
        }
        // Mail préparé à la solution et pas encore rempli : la fenêtre est proposée aussi, la première réponse gagne.
        if (self::mailWaiting($ticketId, $solutionId, $users_id)) {
            return true;
        }
        if (self::existsFor($ticketId, $solutionId, $users_id, '')) {
            return false;
        }
        // Enquête par mail active pour ce client : son tour a été décidé à la solution (pas son tour).
        if (self::mailCovers($users_id)) {
            return false;
        }
        return self::isTurn($users_id, '');
    }

    /** Ligne d'une enquête faite dans la fenêtre (réponse ou « Passer »). */
    public static function recordWindow(Ticket $ticket, int $solutionId, int $users_id, string $status, array $answers): int
    {
        global $DB;

        $user = new User();
        $email = $user->getFromDB($users_id) ? (string) $user->getDefaultEmail() : '';
        [$rating, $scale] = self::ratingOf($answers);
        $now = self::now();
        $DB->insert(self::getTable(), [
            'tickets_id'       => (int) $ticket->getID(),
            'entities_id'      => (int) $ticket->fields['entities_id'],
            'itilsolutions_id' => $solutionId,
            'users_id'         => $users_id,
            'email'            => $email,
            'channel'          => 'window',
            'reason'           => 'client',
            'status'           => $status,
            'rating'           => $rating,
            'scale'            => $scale,
            'date_creation'    => $now,
            'date_answered'    => $status === 'answered' ? $now : null,
            'date_mod'         => $now,
        ]);
        $requestId = (int) $DB->insertId();
        // Réponse (ou « Passer ») dans la fenêtre : l'enquête par mail de la même solution n'a plus lieu d'être.
        $where = ['tickets_id' => (int) $ticket->getID(), 'users_id' => $users_id, 'channel' => 'mail', 'status' => ['pending', 'sent']];
        if ($solutionId > 0) {
            $where['itilsolutions_id'] = $solutionId;
        }
        $DB->update(
            self::getTable(),
            ['status' => 'cancelled', 'comment' => $status === 'answered' ? 'Répondu dans GLPI' : 'Passée dans GLPI', 'date_mod' => $now],
            $where
        );
        self::markProposed($users_id, '');
        return $requestId;
    }

    /** La note d'un jeu de réponses : la moyenne de ses questions « note » (voir averageRating). */
    public static function ratingOf(array $answers): array
    {
        return self::averageRating($answers, PluginSatisfactionclientSurvey::getQuestionMap());
    }

    /**
     * Moyenne des notes d'une enquête, sur l'échelle commune des questions « note » actives : la note du client, qui
     * dit d'un coup d'œil s'il est satisfait. Une seule note : c'est elle, telle quelle.
     *
     * @param array $answers     clé de question => valeur
     * @param array $questionMap clé de question => ['type' => ..., 'scale' => ...]
     * @return array{0: ?float, 1: ?int} [note, échelle]
     */
    public static function averageRating(array $answers, array $questionMap): array
    {
        $common = PluginSatisfactionclientQuestion::activeCommonScale();
        $sum = 0.0;
        $count = 0;
        foreach ($questionMap as $key => $question) {
            if (($question['type'] ?? '') !== 'rating' || !isset($answers[$key]) || (string) $answers[$key] === '') {
                continue;
            }
            $sum += PluginSatisfactionclientQuestion::toScale((float) $answers[$key], (int) ($question['scale'] ?? 5), $common);
            $count++;
        }
        return $count > 0 ? [round($sum / $count, 2), $common] : [null, null];
    }

    /** « 4 / 5 », « 4,33 / 5 » : une note, entière ou moyenne. */
    public static function formatRating($rating, $scale): string
    {
        if ($rating === null || (string) $rating === '') {
            return '';
        }
        $text = rtrim(rtrim(number_format((float) $rating, 2, ',', ''), '0'), ',');
        return $text . ((int) $scale > 0 ? ' / ' . (int) $scale : '');
    }

    private static function existsFor(int $ticketId, int $solutionId, int $users_id, string $email): bool
    {
        $where = ['tickets_id' => $ticketId, 'status' => ['pending', 'sent', 'answered', 'skipped']];
        if ($solutionId > 0) {
            $where['itilsolutions_id'] = $solutionId;
        }
        if ($users_id > 0) {
            $where['users_id'] = $users_id;
        } else {
            $where['email'] = $email;
        }
        return countElementsInTable(self::getTable(), $where) > 0;
    }

    // ---- Clôture d'un ticket : mail aux demandeurs ------------------------------------------------------

    /** Comment chaque ticket en cours de mise à jour est clos (GLPI retire « _auto_update » avant item_update). */
    private static array $closing = [];

    /** Crochet pre_item_update de Ticket : retient l'origine d'une clôture (approbation, clôture automatique). */
    public static function preTicketUpdate($item): void
    {
        if (!($item instanceof Ticket)) {
            return;
        }
        $input = (array) ($item->input ?? []);
        if (!isset($input['status']) || (int) $input['status'] !== CommonITILObject::CLOSED) {
            return;
        }
        self::$closing[(int) ($input['id'] ?? $item->getID())] = [
            'auto'     => !empty($input['_auto_update']) || ($_SESSION['glpicronuserrunning'] ?? '') === 'cron_closeticket',
            'accepted' => !empty($input['_accepted']),
        ];
    }

    /**
     * Crochet item_update de Ticket, sur un changement de statut :
     * - solution ajoutée (« Résolu », ou « Clos » d'un coup quand le délai de clôture de l'entité est à 0) : une
     *   enquête par mail est préparée pour chaque demandeur dont c'est le tour, envoyée après « Envoi après » ;
     * - solution refusée (le ticket quitte « Résolu » sans être clos) : le mail pas encore parti est annulé, le lien
     *   déjà envoyé est désactivé ; la solution suivante déclenche une nouvelle enquête ;
     * - « Clos » après « Résolu » (approbation, clôture automatique) : rien de plus, l'enquête est partie à la
     *   solution. Le client qui approuve lui-même dans l'interface simplifiée a la fenêtre (voir windowWanted) ;
     * - « Clos » directement, sans solution : mail si « Ticket clos par un technicien sans solution » est coché.
     */
    public static function handleTicketUpdate($item): void
    {
        if (!($item instanceof Ticket)) {
            return;
        }
        try {
            if (!in_array('status', (array) ($item->updates ?? []), true) || !empty($item->fields['is_deleted'])) {
                return;
            }
            $ticketId = (int) $item->getID();
            $new = (int) ($item->fields['status'] ?? 0);
            $old = (int) ($item->oldvalues['status'] ?? 0);
            $origin = self::$closing[$ticketId] ?? ['auto' => false, 'accepted' => false];
            unset(self::$closing[$ticketId]);
            $done = [CommonITILObject::SOLVED, CommonITILObject::CLOSED];

            if ($old === CommonITILObject::SOLVED && !in_array($new, $done, true)) {
                self::cancelForRefusedSolution($ticketId);
                return;
            }
            if (!in_array($new, $done, true)) {
                return;
            }
            $closingAfterSolution = $old === CommonITILObject::SOLVED && $new === CommonITILObject::CLOSED;
            if (in_array($old, $done, true) && !$closingAfterSolution) {
                return;
            }
            // Entité exclue (réglage « Entités exclues ») : ni enquête, ni compte pour la fréquence.
            if (PluginSatisfactionclientConfig::isEntityExcluded((int) ($item->fields['entities_id'] ?? 0))) {
                return;
            }
            $input = (array) ($item->input ?? []);
            $approver = (int) (Session::getLoginUserID() ?: 0);

            if ($new === CommonITILObject::CLOSED && (!empty($input['_accepted']) || $origin['accepted'])) {
                // Le client approuve lui-même : si la fenêtre ne s'est pas ouverte, le ticket compte pour sa
                // fréquence, sauf si son tour a déjà été décidé à la solution (enquête par mail).
                if ($approver > 0 && Session::getCurrentInterface() === 'helpdesk' && self::isRequester($ticketId, $approver)) {
                    if (empty($_POST['satisfactionclient_submit']) && !self::mailCovers($approver)) {
                        $user = new User();
                        $email = $user->getFromDB($approver) ? (string) $user->getDefaultEmail() : '';
                        if ($email === '' || !PluginSatisfactionclientConfig::isExcluded($email)) {
                            self::countTicket($approver, '');
                        }
                    }
                    return;
                }
            }
            if ($closingAfterSolution) {
                return;
            }

            $reason = ($new === CommonITILObject::SOLVED || self::hasLiveSolution($ticketId)) ? 'solved' : 'closed';
            if (PluginSatisfactionclientConfig::getInt('mail_enabled') !== 1) {
                return;
            }
            if ($reason === 'closed' && PluginSatisfactionclientConfig::getInt('mail_on_close') !== 1) {
                return;
            }
            if (PluginSatisfactionclientSurvey::getQuestions() === []) {
                return;
            }

            self::prepareMails($item, $reason);
        } catch (\Throwable $e) {
            // Une enquête ne doit jamais empêcher un ticket de se clore.
            Toolbox::logInFile('php-errors', 'satisfactionclient handleTicketUpdate : ' . $e->getMessage() . "\n");
        }
    }

    /** Le ticket a une solution qui n'a pas été refusée (cas d'un ticket clos d'un coup par sa solution). */
    private static function hasLiveSolution(int $ticketId): bool
    {
        $solution = new ITILSolution();
        $solutionId = PluginSatisfactionclientSurvey::getLastSolutionId($ticketId);
        return $solutionId > 0 && $solution->getFromDB($solutionId)
            && (int) ($solution->fields['status'] ?? 0) !== CommonITILValidation::REFUSED;
    }

    /**
     * Ce demandeur a reçu (ou attend) l'enquête par mail préparée à la solution : l'enquête par mail est active et
     * son adresse peut la recevoir. Son tour a alors été décidé à la solution.
     */
    private static function mailCovers(int $users_id): bool
    {
        if (PluginSatisfactionclientConfig::getInt('mail_enabled') !== 1) {
            return false;
        }
        $user = new User();
        $email = $user->getFromDB($users_id) ? (string) $user->getDefaultEmail() : '';
        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false
            && !PluginSatisfactionclientConfig::isExcluded($email);
    }

    /** Une enquête par mail attend encore la réponse de ce demandeur pour cette solution (à envoyer ou envoyée). */
    private static function mailWaiting(int $ticketId, int $solutionId, int $users_id): bool
    {
        $where = ['tickets_id' => $ticketId, 'users_id' => $users_id, 'channel' => 'mail', 'status' => ['pending', 'sent']];
        if ($solutionId > 0) {
            $where['itilsolutions_id'] = $solutionId;
        }
        return countElementsInTable(self::getTable(), $where) > 0;
    }

    /** Solution refusée : le mail pas encore parti est annulé, le lien déjà envoyé ne s'ouvre plus. */
    private static function cancelForRefusedSolution(int $ticketId): void
    {
        global $DB;

        $now = self::now();
        $DB->update(
            self::getTable(),
            ['status' => 'cancelled', 'comment' => "Solution refusée avant l'envoi", 'date_mod' => $now],
            ['tickets_id' => $ticketId, 'channel' => 'mail', 'status' => 'pending']
        );
        $DB->update(
            self::getTable(),
            ['status' => 'cancelled', 'comment' => 'Solution refusée : lien désactivé', 'date_mod' => $now],
            ['tickets_id' => $ticketId, 'channel' => 'mail', 'status' => 'sent']
        );
    }

    private static function isRequester(int $ticketId, int $users_id): bool
    {
        return countElementsInTable('glpi_tickets_users', [
            'tickets_id' => $ticketId,
            'users_id'   => $users_id,
            'type'       => CommonITILActor::REQUESTER,
        ]) > 0;
    }

    /**
     * Les demandeurs joignables d'un ticket : compte GLPI actif avec une adresse, ou adresse seule.
     *
     * @return array<int, array{users_id:int, email:string, name:string}>
     */
    public static function requesters(int $ticketId): array
    {
        global $DB;

        $out = [];
        foreach ($DB->request([
            'FROM'  => 'glpi_tickets_users',
            'WHERE' => ['tickets_id' => $ticketId, 'type' => CommonITILActor::REQUESTER],
            'ORDER' => 'id ASC',
        ]) as $row) {
            $users_id = (int) $row['users_id'];
            $email = trim((string) ($row['alternative_email'] ?? ''));
            $name = '';
            if ($users_id > 0) {
                $user = new User();
                if (!$user->getFromDB($users_id) || empty($user->fields['is_active']) || !empty($user->fields['is_deleted'])) {
                    continue;
                }
                if ($email === '') {
                    $email = (string) $user->getDefaultEmail();
                }
                $name = (string) $user->getFriendlyName();
            }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                continue;
            }
            $key = $users_id > 0 ? 'u' . $users_id : 'm' . mb_strtolower($email);
            $out[$key] = ['users_id' => $users_id, 'email' => $email, 'name' => $name];
        }
        return array_values($out);
    }

    private static function prepareMails(Ticket $ticket, string $reason): void
    {
        global $DB;

        $ticketId = (int) $ticket->getID();
        $solutionId = PluginSatisfactionclientSurvey::getLastSolutionId($ticketId);
        $delay = max(0, PluginSatisfactionclientConfig::getInt('send_delay'));
        foreach (self::requesters($ticketId) as $who) {
            if (PluginSatisfactionclientConfig::isExcluded($who['email'])) {
                continue;
            }
            if (self::existsFor($ticketId, $solutionId, $who['users_id'], $who['email'])) {
                continue;
            }
            if ($who['users_id'] > 0 && PluginSatisfactionclientSurvey::hasExistingAnswers($ticketId, $solutionId, $who['users_id'])) {
                continue;
            }
            if (!self::isTurn($who['users_id'], $who['email'])) {
                self::countTicket($who['users_id'], $who['email']);
                continue;
            }
            $now = self::now();
            $DB->insert(self::getTable(), [
                'tickets_id'       => $ticketId,
                'entities_id'      => (int) $ticket->fields['entities_id'],
                'itilsolutions_id' => $solutionId,
                'users_id'         => $who['users_id'],
                'email'            => $who['email'],
                'channel'          => 'mail',
                'reason'           => $reason,
                'status'           => 'pending',
                'date_creation'    => $now,
                'date_send'        => self::now($delay * HOUR_TIMESTAMP),
                'date_mod'         => $now,
            ]);
            self::markProposed($who['users_id'], $who['email']);
        }
    }

    // ---- Envoi : tâche automatique ----------------------------------------------------------------------

    public static function cronInfo($name)
    {
        return ['description' => 'Satisfaction client : envoi des enquêtes par mail, expiration des liens'];
    }

    public static function cronSendsurveys($task = null)
    {
        global $DB;

        $now = self::now();
        $DB->update(
            self::getTable(),
            ['status' => 'expired', 'date_mod' => $now],
            ['status' => 'sent', 'date_expiration' => ['<', $now]]
        );

        if (!self::mailOn() || PluginSatisfactionclientConfig::getInt('mail_enabled') !== 1) {
            return 0;
        }

        $done = 0;
        $failed = 0;
        foreach ($DB->request([
            'SELECT' => ['id'],
            'FROM'   => self::getTable(),
            'WHERE'  => ['status' => 'pending', 'channel' => 'mail', 'date_send' => ['<=', $now]],
            'ORDER'  => 'id ASC',
            'LIMIT'  => 50,
        ]) as $row) {
            [$ok] = self::sendRequest((int) $row['id'], false);
            $ok ? $done++ : $failed++;
        }
        if ($task instanceof CronTask) {
            $task->addVolume($done);
            if ($failed > 0) {
                $task->log($failed . ' enquête(s) non envoyée(s) : voir la colonne « Détail » de la liste');
            }
        }
        return ($done + $failed) > 0 ? 1 : 0;
    }

    /** GLPI envoie-t-il des mails ? (Configuration › Notifications.) */
    public static function mailOn(): bool
    {
        global $CFG_GLPI;
        return !empty($CFG_GLPI['use_notifications']) && !empty($CFG_GLPI['notifications_mailing']);
    }

    public static function publicUrl(string $token): string
    {
        global $CFG_GLPI;
        return rtrim((string) ($CFG_GLPI['url_base'] ?? ''), '/') . '/plugins/satisfactionclient/survey.php?t=' . $token;
    }

    /**
     * Envoie l'enquête d'une ligne « À envoyer » : lien personnel (jeton gardé haché), mail par la file des
     * notifications de GLPI. Sur un GLPI qui n'envoie pas de mails, $manual montre le lien à transmettre soi-même.
     *
     * @return array{0: bool, 1: string} [réussi, message]
     */
    public static function sendRequest(int $id, bool $manual): array
    {
        global $DB;

        self::$lastUrl = '';
        $row = $DB->request(['FROM' => self::getTable(), 'WHERE' => ['id' => $id]])->current();
        if (!$row || $row['status'] !== 'pending') {
            return [false, 'enquête déjà traitée'];
        }
        $ticket = new Ticket();
        if (!$ticket->getFromDB((int) $row['tickets_id']) || !empty($ticket->fields['is_deleted'])) {
            $DB->update(self::getTable(), ['status' => 'cancelled', 'comment' => 'Ticket supprimé avant l\'envoi', 'date_mod' => self::now()], ['id' => $id]);
            return [false, 'ticket supprimé'];
        }
        if (!in_array((int) $ticket->fields['status'], [CommonITILObject::SOLVED, CommonITILObject::CLOSED], true)) {
            $DB->update(self::getTable(), ['status' => 'cancelled', 'comment' => 'Ticket rouvert avant l\'envoi', 'date_mod' => self::now()], ['id' => $id]);
            return [false, 'ticket rouvert'];
        }

        $token = bin2hex(random_bytes(32));
        $url = self::publicUrl($token);
        $expire = self::now(max(1, PluginSatisfactionclientConfig::getInt('link_days')) * DAY_TIMESTAMP);
        $set = ['token_hash' => hash('sha256', $token), 'date_expiration' => $expire, 'date_mod' => self::now()];

        if (!self::mailOn()) {
            if (!$manual) {
                return [false, 'notifications de GLPI coupées'];
            }
            $DB->update(self::getTable(), $set + ['status' => 'sent', 'date_sent' => self::now(), 'comment' => 'Lien remis à la main (notifications de GLPI coupées)'], ['id' => $id]);
            self::$lastUrl = $url;
            return [true, $url];
        }

        $techId = PluginSatisfactionclientSurvey::getMainTechnicianId((int) $ticket->getID());
        $entity = new Entity();
        $entityName = $entity->getFromDB((int) $ticket->fields['entities_id']) ? (string) $entity->fields['name'] : '';
        $name = '';
        if ((int) $row['users_id'] > 0) {
            $user = new User();
            $name = $user->getFromDB((int) $row['users_id']) ? (string) $user->getFriendlyName() : '';
        }
        [$subject, $html, $text] = self::templateMail([
            'satisfaction.lien'         => $url,
            'satisfaction.validite'     => date('d/m/Y', strtotime($expire)),
            'satisfaction.destinataire' => $name,
            'satisfaction.technicien'   => $techId > 0 ? (string) getUserName($techId) : '',
            'ticket.id'                 => (string) $ticket->getID(),
            'ticket.title'              => (string) $ticket->fields['name'],
            'ticket.entity'             => $entityName,
        ]);
        $out = PluginSatisfactionclientMailqueue::send([
            'itemtype'    => Ticket::class,
            'items_id'    => (int) $ticket->getID(),
            'entities_id' => (int) $ticket->fields['entities_id'],
            'event'       => 'plugin_satisfactionclient_survey',
            'subject'     => $subject,
            'text'        => $text,
            'html'        => $html,
            'to'          => [[(string) $row['email'], $name]],
        ], false);

        if (($out['queued'] ?? 0) > 0 || ($out['sent'] ?? 0) > 0) {
            $DB->update(self::getTable(), $set + ['status' => 'sent', 'date_sent' => self::now(), 'comment' => null], ['id' => $id]);
            self::history((int) $ticket->getID(), 'Satisfaction client : enquête envoyée par mail à ' . $row['email']);
            return [true, ''];
        }
        $error = implode(' ; ', (array) ($out['errors'] ?? [])) ?: 'mise en file refusée';
        $DB->update(self::getTable(), ['status' => 'failed', 'comment' => mb_substr($error, 0, 1000), 'date_mod' => self::now()], ['id' => $id]);
        return [false, $error];
    }

    // ---- Modèle de notification ---------------------------------------------------------------------------

    private static function frame(string $inner, string $foot): string
    {
        return '<div style="background:#f5f7fb;padding:24px 12px;font-family:Arial,Helvetica,sans-serif;font-size:14px;line-height:1.5;color:#1d273b">'
            . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #dadfe5;border-radius:8px;overflow:hidden">'
            . '<div style="background:#2f3f64;color:#ffffff;padding:16px 24px;font-size:16px;font-weight:bold">Votre avis compte</div>'
            . '<div style="padding:24px">' . $inner . '</div>'
            . '<div style="padding:14px 24px;background:#f5f7fb;border-top:1px solid #dadfe5;color:#5b6270;font-size:12px">' . $foot . '</div>'
            . '</div></div>';
    }

    /** Le modèle tel qu'il est créé ; il se modifie ensuite dans Configuration › Notifications › Modèles de notifications. */
    public static function defaultTemplate(): array
    {
        return [
            'subject' => 'Votre avis sur le ticket n° ##ticket.id## : ##ticket.title##',
            'html'    => self::frame(
                '<p style="margin:0 0 12px">Bonjour##IFsatisfaction.destinataire## ##satisfaction.destinataire####ENDIFsatisfaction.destinataire##,</p>'
                . '<p style="margin:0 0 12px">Votre demande « <strong>##ticket.title##</strong> » (ticket n°&nbsp;##ticket.id##) est terminée.</p>'
                . '<p style="margin:0 0 22px">Pouvez-vous nous dire, en une minute, si vous êtes satisfait de notre intervention&nbsp;?</p>'
                . '<p style="margin:0 0 22px;text-align:center"><a href="##satisfaction.lien##" style="display:inline-block;padding:14px 30px;background:#fec95c;color:#1d273b;font-weight:bold;text-decoration:none;border-radius:6px">Donner mon avis</a></p>'
                . '<p style="margin:0;color:#5b6270;font-size:13px">Lien personnel, valable jusqu\'au ##satisfaction.validite##. Merci pour votre retour.</p>',
                'Ticket n°&nbsp;##ticket.id## - ##ticket.entity##. Si le bouton ne fonctionne pas, copiez ce lien dans votre navigateur&nbsp;:<br>##satisfaction.lien##'
            ),
            'text'    => "Bonjour##IFsatisfaction.destinataire## ##satisfaction.destinataire####ENDIFsatisfaction.destinataire##,\n\n"
                . "Votre demande « ##ticket.title## » (ticket n° ##ticket.id##) est terminée.\n"
                . "Pouvez-vous nous dire, en une minute, si vous êtes satisfait de notre intervention ?\n\n"
                . "##satisfaction.lien##\n\n"
                . "Lien personnel, valable jusqu'au ##satisfaction.validite##. Merci pour votre retour.\n\nTicket n° ##ticket.id## - ##ticket.entity##",
        ];
    }

    /** Crée le modèle de notification (une fois) et le retient dans les réglages s'il n'y en a pas de choisi. */
    public static function ensureTemplate(): void
    {
        $tpl = new NotificationTemplate();
        $found = $tpl->find(['name' => self::TPL_NAME, 'comment' => self::TPL_COMMENT], [], 1);
        $id = $found ? (int) array_key_first($found) : 0;
        if ($id <= 0) {
            $d = self::defaultTemplate();
            $id = (int) $tpl->add(['name' => self::TPL_NAME, 'itemtype' => 'Ticket', 'comment' => self::TPL_COMMENT]);
            if ($id > 0) {
                (new NotificationTemplateTranslation())->add([
                    'notificationtemplates_id' => $id,
                    'language'                 => '',
                    'subject'                  => $d['subject'],
                    'content_text'             => $d['text'],
                    'content_html'             => $d['html'],
                ]);
            }
        }
        if ($id > 0 && PluginSatisfactionclientConfig::getInt('notificationtemplates_id') <= 0) {
            PluginSatisfactionclientConfig::update(['notificationtemplates_id' => $id]);
        }
    }

    /** Le modèle de notification part avec le plugin. */
    public static function removeTemplate(): void
    {
        $tpl = new NotificationTemplate();
        foreach ($tpl->find(['comment' => self::TPL_COMMENT]) as $row) {
            $tpl->delete(['id' => (int) $row['id']], true);
        }
    }

    /**
     * Sujet, corps HTML et corps texte d'après le modèle choisi dans les réglages (celui d'origine sinon).
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public static function templateMail(array $tags): array
    {
        global $DB;

        $d = self::defaultTemplate();
        [$subject, $html, $text] = [$d['subject'], $d['html'], $d['text']];
        $id = PluginSatisfactionclientConfig::getInt('notificationtemplates_id');
        if ($id > 0) {
            $row = null;
            foreach ($DB->request(['FROM' => 'glpi_notificationtemplatetranslations', 'WHERE' => ['notificationtemplates_id' => $id], 'ORDER' => 'id ASC']) as $tr) {
                if ($row === null || (string) $tr['language'] === '') {
                    $row = $tr;
                }
            }
            if ($row && trim((string) $row['subject']) !== '') {
                $subject = (string) $row['subject'];
                $h = (string) $row['content_html'];
                if ($h !== '' && strpos($h, '<') === false && strpos($h, '&lt;') !== false) {
                    $h = html_entity_decode($h, ENT_QUOTES, 'UTF-8');
                }
                $text = trim((string) $row['content_text']) !== '' ? (string) $row['content_text'] : trim(strip_tags($h));
                $html = $h !== '' ? $h : nl2br(htmlescape($text));
            }
        }
        $plain = [];
        $safe = [];
        foreach ($tags as $k => $v) {
            $plain['##' . $k . '##'] = (string) $v;
            $safe['##' . $k . '##'] = htmlspecialchars((string) $v, ENT_QUOTES);
        }
        return [
            trim((string) NotificationTemplate::process($subject, $plain)),
            (string) NotificationTemplate::process($html, $safe, true),
            (string) NotificationTemplate::process($text, $plain),
        ];
    }

    // ---- Historique du ticket ---------------------------------------------------------------------------

    public static function history(int $ticketId, string $message): void
    {
        if ($ticketId <= 0) {
            return;
        }
        $clockSet = empty($_SESSION['glpi_currenttime']);
        if ($clockSet) {
            $_SESSION['glpi_currenttime'] = date('Y-m-d H:i:s');
        }
        try {
            Log::history($ticketId, 'Ticket', [0, '', mb_substr($message, 0, 250)], '', Log::HISTORY_LOG_SIMPLE_MESSAGE);
        } catch (\Throwable $e) {
            // L'historique ne doit jamais bloquer une réponse.
        } finally {
            if ($clockSet) {
                unset($_SESSION['glpi_currenttime']);
            }
        }
    }

    // ---- Page publique : l'enquête reçue par mail ---------------------------------------------------------

    public static function publicPage(): void
    {
        global $DB;

        header('Cache-Control: no-store, max-age=0');
        header('X-Robots-Tag: noindex, nofollow');
        header('Referrer-Policy: no-referrer');
        header('X-Frame-Options: DENY');

        $token = (string) ($_POST['t'] ?? $_GET['t'] ?? '');
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            self::render('Lien incomplet', self::message('Ce lien est incomplet.', "Ouvrez le lien tel qu'il figure dans le mail reçu, sans le modifier."));
            return;
        }
        $row = $DB->request(['FROM' => self::getTable(), 'WHERE' => ['token_hash' => hash('sha256', $token)], 'LIMIT' => 1])->current();
        if (!$row) {
            self::render('Lien inconnu', self::message("Ce lien n'est pas valable.", "Il a peut-être été remplacé par un plus récent."));
            return;
        }
        if (in_array($row['status'], ['answered', 'removed'], true)) {
            self::render('Merci', self::done('Votre réponse est déjà enregistrée.', 'Merci pour votre retour.'));
            return;
        }
        if ($row['status'] === 'sent' && !empty($row['date_expiration']) && $row['date_expiration'] < self::now()) {
            $DB->update(self::getTable(), ['status' => 'expired', 'date_mod' => self::now()], ['id' => (int) $row['id']]);
            $row['status'] = 'expired';
        }
        if ($row['status'] === 'expired') {
            self::render('Lien expiré', self::message('Ce lien a expiré.', 'Merci quand même de votre attention.'));
            return;
        }
        if ($row['status'] === 'cancelled' && (int) $row['users_id'] > 0
            && PluginSatisfactionclientSurvey::hasExistingAnswers((int) $row['tickets_id'], (int) $row['itilsolutions_id'], (int) $row['users_id'])) {
            self::render('Merci', self::done('Votre réponse est déjà enregistrée.', 'Vous avez répondu dans GLPI. Merci pour votre retour.'));
            return;
        }
        $ticket = new Ticket();
        if ($row['status'] !== 'sent' || !$ticket->getFromDB((int) $row['tickets_id'])) {
            self::render('Enquête indisponible', self::message("Cette enquête n'est plus disponible.", ''));
            return;
        }

        $questionMap = PluginSatisfactionclientSurvey::getQuestionMap();
        $rules = PluginSatisfactionclientRule::getActiveRules();
        $error = '';
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['satisfactionclient_answer'])) {
            $raw = is_array($_POST['satisfactionclient'] ?? null) ? $_POST['satisfactionclient'] : [];
            [$answers, $missing] = PluginSatisfactionclientSurvey::cleanAnswers($questionMap, $raw, $rules, true);
            if ($missing === [] && $answers !== []) {
                self::storePublicAnswers($row, $ticket, $answers, $questionMap);
                self::render('Merci', self::done('Merci pour votre réponse !', 'Elle a bien été enregistrée. Vous pouvez fermer cette page.'));
                return;
            }
            $error = 'Merci de répondre aux questions marquées d\'une étoile.';
        }

        self::render('Votre avis', self::surveyForm($token, $ticket, $questionMap, $rules, $error), $ticket);
    }

    private static function storePublicAnswers(array $row, Ticket $ticket, array $answers, array $questionMap): void
    {
        global $DB;

        $clockSet = empty($_SESSION['glpi_currenttime']);
        if ($clockSet) {
            $_SESSION['glpi_currenttime'] = date('Y-m-d H:i:s');
        }
        try {
            [$rating, $scale] = self::ratingOf($answers);
            $now = self::now();
            // Une seule réponse : la ligne ne passe à « Répondue » qu'une fois, même si le formulaire part deux fois.
            $DB->update(
                self::getTable(),
                ['status' => 'answered', 'date_answered' => $now, 'rating' => $rating, 'scale' => $scale, 'date_mod' => $now],
                ['id' => (int) $row['id'], 'status' => 'sent']
            );
            if ($DB->affectedRows() < 1) {
                return;
            }
            $techId = PluginSatisfactionclientSurvey::getMainTechnicianId((int) $ticket->getID());
            PluginSatisfactionclientSurvey::storeAnswers($ticket, $answers, $questionMap, [
                'users_id_requester'  => (int) $row['users_id'],
                'users_id_technician' => $techId,
                'itilsolutions_id'    => (int) $row['itilsolutions_id'],
                'itilfollowups_id'    => 0,
                'channel'             => 'mail',
                'requests_id'         => (int) $row['id'],
            ]);
            self::history(
                (int) $ticket->getID(),
                'Satisfaction client : réponse reçue par mail de ' . $row['email'] . ($rating !== null ? ' (note ' . self::formatRating($rating, $scale) . ')' : '')
            );
            PluginSatisfactionclientSurvey::notifyOnRules(
                $ticket,
                $answers,
                $questionMap,
                PluginSatisfactionclientSurvey::getUserDisplay((int) $row['users_id'], (string) $row['email']),
                $techId,
                'mail'
            );
        } finally {
            if ($clockSet) {
                unset($_SESSION['glpi_currenttime']);
            }
        }
    }

    private static function surveyForm(string $token, Ticket $ticket, array $questionMap, array $rules, string $error): string
    {
        $intro = htmlescape(PluginSatisfactionclientConfig::getIntroText());
        $questions = PluginSatisfactionclientSurvey::renderQuestions(array_values($questionMap), 'scp');
        $rulesJson = json_encode($rules, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $script = PluginSatisfactionclientSurvey::sharedScript()
            . "(function(){var f=document.getElementById('sc-public');var s=window.scSurveyInit(f," . $rulesJson . ");"
            . "f.addEventListener('submit',function(e){if(!s.validate()){e.preventDefault();return;}var b=f.querySelector('button[type=submit]');b.disabled=true;b.textContent='Envoi…';});})();";
        $alert = $error !== '' ? '<div class="sc-alert" role="alert">' . htmlescape($error) . '</div>' : '';

        return $alert
            . '<form class="sc-form" id="sc-public" method="post" action="" novalidate autocomplete="off">'
            . '<input type="hidden" name="t" value="' . htmlescape($token) . '">'
            . '<input type="hidden" name="satisfactionclient_answer" value="1">'
            . '<p class="sc-intro">' . $intro . '</p>'
            . $questions
            . '<div class="sc-actions"><button type="submit" class="sc-btn">Envoyer mon avis</button></div>'
            . '</form><script>' . $script . '</script>';
    }

    private static function message(string $title, string $text): string
    {
        return '<div class="sc-done"><p class="sc-big">' . htmlescape($title) . '</p>' . ($text !== '' ? '<p class="sc-muted">' . htmlescape($text) . '</p>' : '') . '</div>';
    }

    private static function done(string $title, string $text): string
    {
        return '<div class="sc-done"><div class="sc-check" aria-hidden="true">&#10003;</div><p class="sc-big">' . htmlescape($title)
            . '</p><p class="sc-muted">' . htmlescape($text) . '</p></div>';
    }

    private static function render(string $title, string $body, ?Ticket $ticket = null): void
    {
        $head = '<h1>Votre avis sur notre intervention</h1>';
        if ($ticket !== null) {
            $head .= '<p>Ticket n° ' . (int) $ticket->getID() . ' : ' . htmlescape((string) $ticket->fields['name']) . '</p>';
        }
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="robots" content="noindex,nofollow"><title>' . htmlescape($title) . '</title><style>'
            . 'body{margin:0;background:#f5f7fb;color:#1d273b;font:16px/1.5 system-ui,-apple-system,"Segoe UI",Roboto,Arial,sans-serif}'
            . '.sc-page{max-width:640px;margin:0 auto;padding:24px 14px 40px}'
            . '.sc-card{background:#fff;border:1px solid #dadfe5;border-radius:12px;overflow:hidden}'
            . '.sc-head{background:#2f3f64;color:#fff;padding:18px 22px}.sc-head h1{margin:0;font-size:1.2rem}.sc-head p{margin:.35rem 0 0;opacity:.85;font-size:.92rem}'
            . '.sc-body{padding:20px 22px}.sc-actions{margin-top:1.2rem}'
            . '.sc-btn{display:block;width:100%;min-height:52px;border:0;border-radius:8px;background:#fec95c;color:#1d273b;font:inherit;font-weight:700;cursor:pointer}'
            . '.sc-btn:disabled{background:#e6e9ef;color:#8a93a3;cursor:wait}'
            . '.sc-alert{background:#fdeaea;color:#a61e1e;border-radius:8px;padding:10px 12px;font-weight:600;margin-bottom:12px}'
            . '.sc-done{text-align:center;padding:26px 6px}.sc-big{font-size:1.2rem;font-weight:700;margin:0 0 6px}.sc-muted{color:#5b6270;margin:0}'
            . '.sc-check{width:64px;height:64px;margin:0 auto 14px;border-radius:50%;background:#2fb344;color:#fff;font-size:34px;line-height:64px}'
            . PluginSatisfactionclientSurvey::styles()
            . '</style></head><body><main class="sc-page"><div class="sc-card"><div class="sc-head">' . $head . '</div><div class="sc-body">'
            . $body . '</div></div></main></body></html>';
    }
}
