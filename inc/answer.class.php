<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

/**
 * Réponses des clients : onglet « Satisfaction » du ticket (interface standard), et tableau des réponses d'une
 * enquête. Droit « Satisfaction client » du profil : Lecture (voir), Modifier (corriger une réponse), Supprimer
 * (retirer les réponses d'une enquête). Chaque modification et chaque suppression s'inscrit dans l'historique du
 * ticket.
 */
class PluginSatisfactionclientAnswer extends CommonDBTM
{
    public static string $rightname = 'plugin_satisfactionclient_answer';

    public static function getTypeName($nb = 0)
    {
        return 'Satisfaction';
    }

    public static function getIcon()
    {
        return 'ti ti-mood-smile';
    }

    public static function canView(): bool
    {
        return Session::haveRight(self::$rightname, READ);
    }

    public static function canUpdate(): bool
    {
        return Session::haveRight(self::$rightname, UPDATE);
    }

    public static function canPurge(): bool
    {
        return Session::haveRight(self::$rightname, PURGE);
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if (!($item instanceof Ticket) || Session::getCurrentInterface() !== 'central' || !self::canView()) {
            return '';
        }
        $count = count(self::groupsOfTicket((int) $item->getID()));
        return self::createTabEntry('Satisfaction', !empty($_SESSION['glpishow_count_on_tabs']) ? $count : 0);
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if ($item instanceof Ticket) {
            self::showForTicket($item);
        }
        return true;
    }

    /**
     * Les réponses d'un ticket, regroupées par enquête (une enquête = un client, une solution).
     *
     * @return array<string, array{key:string, requests_id:int, rows:array, date:string, channel:string, users_id:int, users_id_technician:int}>
     */
    public static function groupsOfTicket(int $ticketId): array
    {
        global $DB;

        $groups = [];
        foreach ($DB->request([
            'FROM'  => self::getTable(),
            'WHERE' => ['tickets_id' => $ticketId],
            'ORDER' => ['date_answered ASC', 'id ASC'],
        ]) as $row) {
            $key = (int) ($row['requests_id'] ?? 0) > 0
                ? 'r' . (int) $row['requests_id']
                : 'f' . (int) $row['itilfollowups_id'] . '-' . (int) $row['users_id_requester'];
            if (!isset($groups[$key])) {
                $groups[$key] = [
                    'key'                 => $key,
                    'requests_id'         => (int) ($row['requests_id'] ?? 0),
                    'rows'                => [],
                    'date'                => (string) $row['date_answered'],
                    'channel'             => (string) ($row['channel'] ?? 'window'),
                    'users_id'            => (int) $row['users_id_requester'],
                    'users_id_technician' => (int) $row['users_id_technician'],
                ];
            }
            $groups[$key]['rows'][] = $row;
        }
        return $groups;
    }

    public static function showForTicket(Ticket $ticket): void
    {
        global $CFG_GLPI, $DB;

        $ticketId = (int) $ticket->getID();
        $groups = self::groupsOfTicket($ticketId);
        $questionMap = self::allQuestions();
        $formUrl = $CFG_GLPI['root_doc'] . '/plugins/satisfactionclient/front/answer.form.php';

        // Enquêtes sans réponse (envoyée, passée, expirée…) : une ligne chacune, sous les réponses.
        $pending = [];
        foreach ($DB->request([
            'FROM'  => PluginSatisfactionclientRequest::getTable(),
            'WHERE' => ['tickets_id' => $ticketId, 'NOT' => ['status' => 'answered']],
            'ORDER' => 'id ASC',
        ]) as $row) {
            $pending[] = $row;
        }

        echo "<div class='p-2'>";
        if ($groups === [] && $pending === []) {
            echo "<div class='text-secondary p-3'>Aucune réponse du client pour ce ticket.</div></div>";
            return;
        }

        foreach ($groups as $group) {
            self::showGroup($group, $questionMap, $ticketId, $formUrl, true);
        }

        if ($pending !== []) {
            echo "<div class='card'><div class='card-header'><h4 class='card-title'>Enquêtes sans réponse</h4></div><div class='list-group list-group-flush'>";
            foreach ($pending as $row) {
                $when = $row['date_sent'] ?: $row['date_creation'];
                $link = PluginSatisfactionclientRequest::canView()
                    ? "<a href='" . PluginSatisfactionclientRequest::getFormURLWithID((int) $row['id']) . "'>" . htmlescape($row['email'] ?: '-') . '</a>'
                    : htmlescape((string) $row['email']);
                echo "<div class='list-group-item d-flex flex-wrap align-items-center gap-2'>";
                echo PluginSatisfactionclientRequest::statusBadge((string) $row['status']);
                echo '<span>' . htmlescape(PluginSatisfactionclientRequest::channels()[$row['channel']] ?? $row['channel']) . '</span>';
                echo "<span class='text-secondary'>" . $link . ' · ' . htmlescape(Html::convDateTime($when)) . '</span>';
                echo '</div>';
            }
            echo '</div></div>';
        }
        echo '</div>';
    }

    /** Toutes les questions, même inactives (une réponse ancienne garde son type). */
    private static function allQuestions(): array
    {
        $map = [];
        foreach (PluginSatisfactionclientQuestion::getAll() as $row) {
            $map[$row['question_key']] = [
                'key'   => $row['question_key'],
                'label' => $row['question_label'],
                'type'  => $row['question_type'],
                'scale' => (int) $row['scale'],
            ];
        }
        return $map;
    }

    /** Tableau des réponses d'une enquête (fiche de l'enquête). */
    public static function showAnswersOfRequest(int $requestId): void
    {
        global $DB;

        $request = $DB->request(['FROM' => PluginSatisfactionclientRequest::getTable(), 'WHERE' => ['id' => $requestId]])->current();
        if (!$request) {
            return;
        }
        $groups = self::groupsOfTicket((int) $request['tickets_id']);
        $group = $groups['r' . $requestId] ?? null;
        if ($group === null) {
            echo "<div class='text-secondary'>Pas de réponse enregistrée.</div>";
            return;
        }
        self::showGroup($group, self::allQuestions(), (int) $request['tickets_id'], '', false);
    }

    private static function showGroup(array $group, array $questionMap, int $ticketId, string $formUrl, bool $withActions): void
    {
        // Badge : la note, ou la moyenne des notes quand l'enquête en a plusieurs.
        $values = [];
        $ratingCount = 0;
        foreach ($group['rows'] as $row) {
            $values[$row['question_key']] = (string) $row['answer_value'];
            $question = $questionMap[$row['question_key']] ?? null;
            if ($question && $question['type'] === 'rating' && (string) $row['answer_value'] !== '') {
                $ratingCount++;
            }
        }
        [$average, $averageScale] = PluginSatisfactionclientRequest::averageRating($values, $questionMap);
        $rating = $average !== null ? self::ratingPill($average, (int) $averageScale, $ratingCount > 1 ? 'Moyenne' : 'Note') : '';
        $canEdit = $withActions && self::canUpdate();
        $canPurge = $withActions && self::canPurge();
        $domId = 'sc-edit-' . htmlescape($group['key']);

        echo "<div class='card mb-3'><div class='card-header d-flex flex-wrap align-items-center gap-2'>";
        echo $rating;
        echo "<span class='fw-bold'>" . htmlescape(PluginSatisfactionclientSurvey::getUserDisplay($group['users_id'], self::requestEmail($group['requests_id']))) . '</span>';
        echo "<span class='text-secondary'>" . htmlescape(Html::convDateTime($group['date'])) . ' · '
            . htmlescape(PluginSatisfactionclientRequest::channels()[$group['channel']] ?? $group['channel']) . '</span>';
        if ($group['users_id_technician'] > 0) {
            echo "<span class='text-secondary'>· technicien : " . htmlescape(getUserName($group['users_id_technician'])) . '</span>';
        }
        if ($canEdit || $canPurge) {
            echo "<div class='ms-auto d-flex gap-2'>";
            if ($canEdit) {
                echo "<button type='button' class='btn btn-sm btn-outline-secondary' data-bs-toggle='collapse' data-bs-target='#" . $domId . "'>"
                    . "<i class='ti ti-pencil'></i><span class='ms-1'>Modifier</span></button>";
            }
            if ($canPurge) {
                echo "<form method='post' action='" . $formUrl . "' class='d-inline' onsubmit=\"return confirm('Supprimer les réponses de ce client pour ce ticket ?');\">";
                echo Html::hidden('tickets_id', ['value' => $ticketId]);
                foreach ($group['rows'] as $row) {
                    echo Html::hidden('ids[]', ['value' => (int) $row['id']]);
                }
                echo "<button type='submit' name='purge' value='1' class='btn btn-sm btn-ghost-danger'><i class='ti ti-trash'></i><span class='ms-1'>Supprimer</span></button>";
                echo Html::closeForm(false);
            }
            echo '</div>';
        }
        echo '</div>';

        echo "<table class='table table-sm card-table mb-0'><tbody>";
        foreach ($group['rows'] as $row) {
            $question = $questionMap[$row['question_key']] ?? ['type' => $row['answer_text'] !== null ? 'text' : 'short_text', 'scale' => 0];
            $value = $row['answer_text'] !== null ? (string) $row['answer_text'] : (string) $row['answer_value'];
            echo "<tr><th class='fw-normal text-secondary' style='width:40%'>" . htmlescape((string) $row['question_label']) . '</th><td>'
                . nl2br(htmlescape(PluginSatisfactionclientSurvey::formatAnswerValue($value, (string) $question['type'], (int) ($question['scale'] ?? 0)))) . '</td></tr>';
        }
        echo '</tbody></table>';

        if ($canEdit) {
            echo "<div class='collapse' id='" . $domId . "'><div class='card-body border-top'>";
            echo "<form method='post' action='" . $formUrl . "'>";
            echo Html::hidden('tickets_id', ['value' => $ticketId]);
            foreach ($group['rows'] as $row) {
                $question = $questionMap[$row['question_key']] ?? ['type' => $row['answer_text'] !== null ? 'text' : 'short_text', 'scale' => 0];
                $value = $row['answer_text'] !== null ? (string) $row['answer_text'] : (string) $row['answer_value'];
                $name = 'answers[' . (int) $row['id'] . ']';
                echo "<div class='mb-2'><label class='form-label'>" . htmlescape((string) $row['question_label']) . '</label>';
                if ($question['type'] === 'rating') {
                    $choices = [];
                    for ($i = 1; $i <= max(2, (int) $question['scale']); $i++) {
                        $choices[$i] = $i . ' / ' . (int) $question['scale'];
                    }
                    echo Dropdown::showFromArray($name, $choices, ['value' => $value, 'display' => false]);
                } elseif ($question['type'] === 'yesno') {
                    echo Dropdown::showFromArray($name, ['1' => 'Oui', '0' => 'Non'], ['value' => $value, 'display' => false]);
                } elseif ($question['type'] === 'text') {
                    echo "<textarea class='form-control' rows='3' name='" . $name . "'>" . htmlescape($value) . '</textarea>';
                } else {
                    $type = ['number' => 'number', 'date' => 'date', 'email' => 'email'][$question['type']] ?? 'text';
                    echo Html::input($name, ['value' => $value, 'type' => $type, 'class' => 'form-control']);
                }
                echo '</div>';
            }
            echo Html::submit('Enregistrer', ['name' => 'update', 'class' => 'btn btn-primary']);
            echo Html::closeForm(false);
            echo '</div></div>';
        }
        echo '</div>';
    }

    private static function requestEmail(int $requestId): string
    {
        global $DB;

        if ($requestId <= 0) {
            return '';
        }
        $row = $DB->request(['SELECT' => ['email'], 'FROM' => PluginSatisfactionclientRequest::getTable(), 'WHERE' => ['id' => $requestId]])->current();
        return $row ? (string) $row['email'] : '';
    }

    public static function ratingPill(float $value, int $scale, string $prefix = 'Note'): string
    {
        $scale = max(2, $scale);
        $hue = (int) round(120 * max(0, min(1, ($value - 1) / ($scale - 1))));
        return "<span class='badge' style='background:hsl(" . $hue . " 72% 38%);color:#fff;font-size:.9rem'>"
            . htmlescape($prefix . ' ' . PluginSatisfactionclientRequest::formatRating($value, $scale)) . '</span>';
    }

    /** Corrige des réponses d'un ticket (droit Modifier) ; chaque changement va dans l'historique du ticket. */
    public static function updateAnswers(int $ticketId, array $values): int
    {
        global $DB;

        $questionMap = self::allQuestions();
        $changed = 0;
        $touched = [];
        foreach ($values as $id => $raw) {
            $row = $DB->request(['FROM' => self::getTable(), 'WHERE' => ['id' => (int) $id, 'tickets_id' => $ticketId]])->current();
            if (!$row) {
                continue;
            }
            $question = $questionMap[$row['question_key']] ?? ['key' => $row['question_key'], 'type' => $row['answer_text'] !== null ? 'text' : 'short_text', 'scale' => 0];
            $new = PluginSatisfactionclientSurvey::cleanAnswerValue($question, is_array($raw) ? '' : (string) $raw);
            if ($new === '') {
                continue;
            }
            $isText = $row['answer_text'] !== null;
            $old = $isText ? (string) $row['answer_text'] : (string) $row['answer_value'];
            if ($new === $old) {
                continue;
            }
            $DB->update(self::getTable(), $isText ? ['answer_text' => $new] : ['answer_value' => $new], ['id' => (int) $row['id']]);
            $changed++;
            $type = (string) $question['type'];
            $scale = (int) ($question['scale'] ?? 0);
            PluginSatisfactionclientRequest::history($ticketId, sprintf(
                'Satisfaction client : réponse « %s » modifiée (%s → %s)',
                mb_substr((string) $row['question_label'], 0, 60),
                mb_substr(PluginSatisfactionclientSurvey::formatAnswerValue($old, $type, $scale), 0, 60),
                mb_substr(PluginSatisfactionclientSurvey::formatAnswerValue($new, $type, $scale), 0, 60)
            ));
            if ($type === 'rating' && (int) $row['requests_id'] > 0) {
                $touched[(int) $row['requests_id']] = true;
            }
        }
        // Note de l'enquête recalculée : la moyenne de toutes ses notes, pas seulement celle corrigée.
        foreach (array_keys($touched) as $requestId) {
            $values = [];
            foreach ($DB->request(['SELECT' => ['question_key', 'answer_value'], 'FROM' => self::getTable(), 'WHERE' => ['requests_id' => $requestId]]) as $answer) {
                $values[$answer['question_key']] = (string) $answer['answer_value'];
            }
            [$rating, $scale] = PluginSatisfactionclientRequest::averageRating($values, $questionMap);
            $DB->update(
                PluginSatisfactionclientRequest::getTable(),
                ['rating' => $rating, 'scale' => $scale, 'date_mod' => PluginSatisfactionclientRequest::now()],
                ['id' => $requestId]
            );
        }
        return $changed;
    }

    /** Supprime des réponses d'un ticket (droit Supprimer) ; l'enquête reste dans la liste, « Réponse supprimée ». */
    public static function purgeAnswers(int $ticketId, array $ids): int
    {
        global $DB;

        $rows = [];
        foreach ($DB->request(['FROM' => self::getTable(), 'WHERE' => ['tickets_id' => $ticketId, 'id' => array_map('intval', $ids ?: [0])]]) as $row) {
            $rows[] = $row;
        }
        if ($rows === []) {
            return 0;
        }
        $DB->delete(self::getTable(), ['tickets_id' => $ticketId, 'id' => array_column($rows, 'id')]);
        $requests = array_unique(array_filter(array_map(static fn($r) => (int) $r['requests_id'], $rows)));
        foreach ($requests as $requestId) {
            $DB->update(
                PluginSatisfactionclientRequest::getTable(),
                ['status' => 'removed', 'rating' => null, 'date_mod' => PluginSatisfactionclientRequest::now()],
                ['id' => $requestId]
            );
        }
        $who = PluginSatisfactionclientSurvey::getUserDisplay((int) $rows[0]['users_id_requester'], self::requestEmail((int) $rows[0]['requests_id']));
        PluginSatisfactionclientRequest::history($ticketId, 'Satisfaction client : réponses de ' . $who . ' supprimées (' . count($rows) . ')');
        return count($rows);
    }
}
