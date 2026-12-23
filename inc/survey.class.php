<?php

/**
 * L'enquête : la fenêtre ouverte au clic sur « Approuver » (interface simplifiée), le rendu des questions commun à la
 * fenêtre et à la page reçue par mail, les conditions (affichage, obligation) et l'enregistrement des réponses.
 */
class PluginSatisfactionclientSurvey
{
    private const MODAL_ID = 'satisfactionclientModal';
    public const ANSWERS_TABLE = 'glpi_plugin_satisfactionclient_answers';

    public static function getQuestions(): array
    {
        $questions = PluginSatisfactionclientQuestion::getActiveQuestions();
        if (!empty($questions)) {
            return $questions;
        }

        if (PluginSatisfactionclientQuestion::hasAnyQuestions()) {
            return [];
        }

        return PluginSatisfactionclientQuestion::getDefaultQuestions();
    }

    /** Les questions par clé. */
    public static function getQuestionMap(): array
    {
        $map = [];
        foreach (self::getQuestions() as $question) {
            $map[$question['key']] = $question;
        }
        return $map;
    }

    // ---- La fenêtre, à l'approbation ------------------------------------------------------------------------

    public static function postShowItem(array $params): void
    {
        static $rendered = false;
        if ($rendered) {
            return;
        }

        $item = $params['item'] ?? null;
        if (!($item instanceof Ticket)) {
            return;
        }

        $userId = (int) Session::getLoginUserID();
        if ($userId <= 0) {
            return;
        }

        if (Session::getCurrentInterface() !== 'helpdesk') {
            return;
        }

        if (method_exists($item, 'isSolved') && !$item->isSolved()) {
            return;
        }

        if (method_exists($item, 'canApprove') && !$item->canApprove()) {
            return;
        }

        if (self::getQuestions() === []) {
            return;
        }

        // Fréquence, domaines exclus, solution déjà notée : pas de fenêtre, l'approbation se fait directement.
        if (!PluginSatisfactionclientRequest::windowWanted($item, $userId)) {
            return;
        }

        $rendered = true;

        echo self::renderModal();
        echo Html::scriptBlock(self::sharedScript() . self::modalScript());
    }

    /**
     * Suivi d'approbation venu de la fenêtre : réponses enregistrées (ou « Passer » noté), compteur du client remis
     * à zéro, conditions de mail évaluées. La clôture du ticket, elle, est passée juste avant par
     * PluginSatisfactionclientRequest::handleTicketUpdate(), qui laisse ce cas à cette fonction.
     */
    public static function handleFollowupAdd($item): void
    {
        if (!($item instanceof ITILFollowup)) {
            return;
        }

        if (Session::getCurrentInterface() !== 'helpdesk') {
            return;
        }

        $input = $item->input ?? [];
        if (empty($input['items_id']) || ($input['itemtype'] ?? '') !== Ticket::getType()) {
            return;
        }

        if (empty($input['_close'])) {
            return;
        }

        $submitted = $input['satisfactionclient_submit'] ?? $_POST['satisfactionclient_submit'] ?? null;
        if (empty($submitted)) {
            return;
        }

        $ticketId = (int) $input['items_id'];
        $ticket = new Ticket();
        if (!$ticket->getFromDB($ticketId)) {
            return;
        }

        $solutionId = self::getLastSolutionId($ticketId);
        $requesterId = (int) (Session::getLoginUserID() ?: 0);
        if (self::hasExistingAnswers($ticketId, $solutionId, $requesterId)) {
            return;
        }

        $skip = !empty($input['satisfactionclient_skip'] ?? $_POST['satisfactionclient_skip'] ?? null);
        if ($skip) {
            if (PluginSatisfactionclientConfig::getInt('allow_skip') === 1) {
                PluginSatisfactionclientRequest::recordWindow($ticket, $solutionId, $requesterId, 'skipped', []);
            }
            return;
        }

        $questionMap = self::getQuestionMap();
        [$answers] = self::cleanAnswers($questionMap, self::extractAnswers($input), PluginSatisfactionclientRule::getActiveRules(), false);
        if (empty($answers)) {
            return;
        }

        $requestId = PluginSatisfactionclientRequest::recordWindow($ticket, $solutionId, $requesterId, 'answered', $answers);
        $techId = self::getMainTechnicianId($ticketId);
        self::storeAnswers($ticket, $answers, $questionMap, [
            'users_id_requester'  => $requesterId,
            'users_id_technician' => $techId,
            'itilsolutions_id'    => $solutionId,
            'itilfollowups_id'    => (int) $item->getID(),
            'channel'             => 'window',
            'requests_id'         => $requestId,
        ]);

        self::notifyOnRules($ticket, $answers, $questionMap, self::getUserDisplay($requesterId), $techId, 'window');
    }

    private static function extractAnswers(array $input): array
    {
        $raw = $input['satisfactionclient'] ?? $_POST['satisfactionclient'] ?? null;
        return is_array($raw) ? $raw : [];
    }

    /**
     * Réponses nettoyées d'après le type de chaque question, et conditions d'affichage et d'obligation rejouées côté
     * serveur (une question masquée ne garde pas de réponse).
     *
     * @return array{0: array, 1: string[]} [réponses par clé, clés obligatoires restées sans réponse]
     */
    public static function cleanAnswers(array $questionMap, array $raw, array $rules, bool $checkRequired): array
    {
        $values = [];
        foreach ($questionMap as $key => $question) {
            $value = $raw[$key] ?? '';
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $values[$key] = self::cleanValue($question, (string) $value);
        }

        [$visible, $required] = self::evaluateDisplay($questionMap, $rules, $values);

        $answers = [];
        $missing = [];
        foreach ($questionMap as $key => $question) {
            if (!$visible[$key]) {
                continue;
            }
            if ($values[$key] === '') {
                if ($checkRequired && $required[$key]) {
                    $missing[] = $key;
                }
                continue;
            }
            $answers[$key] = $values[$key];
        }
        return [$answers, $missing];
    }

    /** Une réponse nettoyée d'après le type de la question ('' si elle ne convient pas). */
    public static function cleanAnswerValue(array $question, string $value): string
    {
        return self::cleanValue($question, $value);
    }

    private static function cleanValue(array $question, string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        switch ($question['type']) {
            case 'rating':
                $scale = max(2, (int) ($question['scale'] ?? 5));
                return ctype_digit($value) && (int) $value >= 1 && (int) $value <= $scale ? (string) (int) $value : '';
            case 'yesno':
                return in_array($value, ['0', '1'], true) ? $value : '';
            case 'number':
                return is_numeric($value) ? $value : '';
            case 'date':
                $date = DateTime::createFromFormat('Y-m-d', $value);
                return $date && $date->format('Y-m-d') === $value ? $value : '';
            case 'email':
                return filter_var($value, FILTER_VALIDATE_EMAIL) ? mb_substr($value, 0, 255) : '';
            case 'short_text':
                return mb_substr($value, 0, 255);
            default:
                return mb_substr($value, 0, 5000);
        }
    }

    /**
     * Les conditions, comme le script de la page les applique : visibilité de départ, puis « afficher », « masquer »
     * et « rendre obligatoire » selon les réponses.
     *
     * @return array{0: array<string,bool>, 1: array<string,bool>} [visible, obligatoire]
     */
    public static function evaluateDisplay(array $questionMap, array $rules, array $values): array
    {
        $visible = [];
        $required = [];
        foreach ($questionMap as $key => $question) {
            $visible[$key] = ($question['visibility_mode'] ?? 'always') !== 'hide_by_default';
            $required[$key] = !empty($question['required']);
        }
        foreach ($rules as $rule) {
            $target = (string) ($rule['target'] ?? '');
            if ($target === '' || !isset($visible[$target]) || !self::evaluateRule($rule, $values)) {
                continue;
            }
            $action = (string) ($rule['action'] ?? 'show');
            if ($action === 'show') {
                $visible[$target] = true;
            } elseif ($action === 'hide') {
                $visible[$target] = false;
            } elseif ($action === 'require') {
                $required[$target] = true;
            }
        }
        foreach ($required as $key => $isRequired) {
            $required[$key] = $isRequired && $visible[$key];
        }
        return [$visible, $required];
    }

    /**
     * Enregistre une réponse par question.
     *
     * @param array $context users_id_requester, users_id_technician, itilsolutions_id, itilfollowups_id, channel,
     *                       requests_id
     */
    public static function storeAnswers(Ticket $ticket, array $answers, array $questionMap, array $context): void
    {
        global $DB;

        $now = $_SESSION['glpi_currenttime'] ?? date('Y-m-d H:i:s');
        foreach ($answers as $key => $value) {
            if (!isset($questionMap[$key])) {
                continue;
            }
            $question = $questionMap[$key];
            // Comme avant : seul le texte long va dans answer_text (le plugin Statistiques lit les deux colonnes ainsi).
            $isText = $question['type'] === 'text';
            $DB->insert(self::ANSWERS_TABLE, [
                'tickets_id'          => (int) $ticket->getID(),
                'entities_id'         => (int) $ticket->fields['entities_id'],
                'users_id_requester'  => (int) ($context['users_id_requester'] ?? 0),
                'users_id_technician' => (int) ($context['users_id_technician'] ?? 0),
                'itilsolutions_id'    => (int) ($context['itilsolutions_id'] ?? 0),
                'itilfollowups_id'    => (int) ($context['itilfollowups_id'] ?? 0),
                'question_key'        => $question['key'],
                'question_label'      => $question['label'],
                'answer_value'        => $isText ? null : (string) $value,
                'answer_text'         => $isText ? (string) $value : null,
                'date_answered'       => $now,
                'channel'             => (string) ($context['channel'] ?? 'window'),
                'requests_id'         => (int) ($context['requests_id'] ?? 0),
            ]);
        }
    }

    public static function hasExistingAnswers(int $ticketId, int $solutionId, int $requesterId): bool
    {
        $criteria = [
            'tickets_id' => $ticketId,
        ];

        if ($solutionId > 0) {
            $criteria['itilsolutions_id'] = $solutionId;
        }
        if ($requesterId > 0) {
            $criteria['users_id_requester'] = $requesterId;
        }

        $dbu = new DbUtils();
        return $dbu->countElementsInTable(self::ANSWERS_TABLE, $criteria) > 0;
    }

    public static function getMainTechnicianId(int $ticketId): int
    {
        global $DB;

        $taskTable = TicketTask::getTable();
        $iterator = $DB->request([
            'SELECT' => [
                'users_id_tech',
                'SUM' => 'actiontime AS total_time',
            ],
            'FROM' => $taskTable,
            'WHERE' => [
                'tickets_id' => $ticketId,
                'actiontime' => ['>', 0],
                'users_id_tech' => ['>', 0],
            ],
            'GROUP' => 'users_id_tech',
            'ORDER' => ['total_time DESC'],
            'LIMIT' => 1,
        ]);

        foreach ($iterator as $row) {
            return (int) $row['users_id_tech'];
        }

        $iterator = $DB->request([
            'SELECT' => ['users_id'],
            'FROM' => 'glpi_tickets_users',
            'WHERE' => [
                'tickets_id' => $ticketId,
                'type' => CommonITILActor::ASSIGN,
            ],
            'ORDER' => ['id ASC'],
            'LIMIT' => 1,
        ]);

        foreach ($iterator as $row) {
            return (int) $row['users_id'];
        }

        return 0;
    }

    public static function getLastSolutionId(int $ticketId): int
    {
        global $DB;

        $table = ITILSolution::getTable();
        $iterator = $DB->request([
            'SELECT' => ['id'],
            'FROM' => $table,
            'WHERE' => [
                'itemtype' => Ticket::getType(),
                'items_id' => $ticketId,
            ],
            'ORDER' => ['date_creation DESC', 'id DESC'],
            'LIMIT' => 1,
        ]);

        foreach ($iterator as $row) {
            return (int) $row['id'];
        }

        return 0;
    }

    // ---- Rendu commun : fenêtre et page reçue par mail -------------------------------------------------------

    /** Feuille de style de l'enquête (mêmes boutons dans la fenêtre de GLPI et sur la page du mail). */
    public static function styles(): string
    {
        return <<<CSS
.sc-form{--sc-ink:var(--tblr-body-color,#1d273b);--sc-muted:var(--tblr-secondary,#5b6270);--sc-line:var(--tblr-border-color,#dadfe5);--sc-bg:var(--tblr-bg-surface,#fff);color:var(--sc-ink);font-size:15px}
.sc-form .sc-intro{color:var(--sc-muted);margin:0 0 .75rem}
.sc-form .sc-q{padding:.85rem 0;border-top:1px solid var(--sc-line)}
.sc-form .sc-q.sc-first{border-top:0;padding-top:.25rem}
.sc-form .sc-label{display:block;font-weight:600;margin:0 0 .6rem}
.sc-form .sc-star{color:#d63939;margin-left:.15rem}
.sc-form .sc-hide{position:absolute;opacity:0;width:1px;height:1px;margin:0;pointer-events:none}
.sc-form *,.sc-form *::before,.sc-form *::after{box-sizing:border-box}
.sc-form .sc-rating{display:inline-block;max-width:100%}
.sc-form .sc-scale{display:grid;grid-template-columns:repeat(var(--sc-n),minmax(0,3rem));gap:.4rem}
.sc-form .sc-rate{display:flex;align-items:center;justify-content:center;width:100%;aspect-ratio:1/1;margin:0;padding:0;border:2px solid var(--sc-c);border-radius:.65rem;color:var(--sc-c);background:var(--sc-bg);font-weight:700;font-size:clamp(.85rem,3.6vw,1.1rem);cursor:pointer;user-select:none;transition:background-color .12s,color .12s,transform .12s}
.sc-form .sc-rate:hover{background:color-mix(in srgb,var(--sc-c) 14%,var(--sc-bg))}
.sc-form .sc-hide:checked+.sc-rate{background:var(--sc-c);color:#fff;transform:scale(1.07)}
.sc-form .sc-hide:focus-visible+label{outline:3px solid #206bc4;outline-offset:2px}
.sc-form .sc-ends{display:flex;justify-content:space-between;gap:1rem;margin-top:.35rem;font-size:.8rem;color:var(--sc-muted)}
.sc-form .sc-yesno{display:flex;flex-wrap:wrap;gap:.6rem}
.sc-form .sc-choice{min-width:6.5rem;margin:0;padding:.6rem 1.2rem;border:2px solid var(--sc-line);border-radius:.65rem;background:var(--sc-bg);text-align:center;font-weight:600;cursor:pointer;user-select:none}
.sc-form .sc-choice:hover{border-color:var(--sc-muted)}
.sc-form .sc-hide:checked+.sc-yes{border-color:#2fb344;background:#2fb344;color:#fff}
.sc-form .sc-hide:checked+.sc-no{border-color:#d63939;background:#d63939;color:#fff}
.sc-form .sc-input{display:block;width:100%;box-sizing:border-box;padding:.55rem .7rem;border:1px solid var(--sc-line);border-radius:.5rem;background:var(--sc-bg);color:var(--sc-ink);font:inherit}
.sc-form textarea.sc-input{min-height:5.5rem;resize:vertical}
.sc-form .sc-err{display:none;margin-top:.4rem;color:#d63939;font-size:.85rem}
.sc-form .sc-q.sc-missing .sc-err{display:block}
.sc-form .sc-q.sc-missing{border-left:3px solid #d63939;padding-left:.6rem}
CSS;
    }

    /** Couleur d'une note, du rouge (1) au vert (maximum). */
    private static function rateColor(int $value, int $scale): string
    {
        $hue = $scale > 1 ? (int) round(120 * ($value - 1) / ($scale - 1)) : 120;
        return 'hsl(' . $hue . ' 72% 38%)';
    }

    /**
     * Les questions, prêtes à poser dans une balise <form class="sc-form">.
     *
     * @param string $prefix préfixe des identifiants HTML (deux enquêtes sur une page ne se mélangent pas)
     */
    public static function renderQuestions(array $questions, string $prefix): string
    {
        $out = '';
        $first = true;
        foreach ($questions as $question) {
            $key = (string) $question['key'];
            $keyAttr = htmlescape($key);
            $id = htmlescape($prefix . '_' . $key);
            $label = htmlescape((string) $question['label']);
            $isRequired = !empty($question['required']);
            $mode = htmlescape((string) ($question['visibility_mode'] ?? 'always'));
            $name = 'satisfactionclient[' . $keyAttr . ']';
            $stars = ($isRequired ? '<span class="sc-star" aria-hidden="true">*</span>' : '')
                . '<span class="sc-star sc-required-dynamic" style="display:none" aria-hidden="true">*</span>';

            $out .= '<div class="sc-q' . ($first ? ' sc-first' : '') . '" data-sc-question="' . $keyAttr . '" data-sc-required="'
                . ($isRequired ? '1' : '0') . '" data-sc-visibility-mode="' . $mode . '">';
            $first = false;

            if ($question['type'] === 'rating') {
                $scale = max(2, (int) ($question['scale'] ?? 5));
                $out .= '<span class="sc-label" id="' . $id . '_l">' . $label . $stars . '</span>';
                $out .= '<div class="sc-rating" style="--sc-n:' . $scale . '"><div class="sc-scale" role="radiogroup" aria-labelledby="' . $id . '_l">';
                for ($i = 1; $i <= $scale; $i++) {
                    $out .= '<input class="sc-hide" type="radio" data-sc-key="' . $keyAttr . '" name="' . $name . '" id="' . $id . '_' . $i
                        . '" value="' . $i . '">'
                        . '<label class="sc-rate" for="' . $id . '_' . $i . '" style="--sc-c:' . self::rateColor($i, $scale) . '">' . $i . '</label>';
                }
                $out .= '</div><div class="sc-ends"><span>Pas satisfait</span><span>Excellent</span></div></div>';
            } elseif ($question['type'] === 'yesno') {
                $out .= '<span class="sc-label" id="' . $id . '_l">' . $label . $stars . '</span>';
                $out .= '<div class="sc-yesno" role="radiogroup" aria-labelledby="' . $id . '_l">'
                    . '<input class="sc-hide" type="radio" data-sc-key="' . $keyAttr . '" name="' . $name . '" id="' . $id . '_yes" value="1">'
                    . '<label class="sc-choice sc-yes" for="' . $id . '_yes">Oui</label>'
                    . '<input class="sc-hide" type="radio" data-sc-key="' . $keyAttr . '" name="' . $name . '" id="' . $id . '_no" value="0">'
                    . '<label class="sc-choice sc-no" for="' . $id . '_no">Non</label>'
                    . '</div>';
            } elseif (in_array($question['type'], ['short_text', 'email', 'number', 'date'], true)) {
                $type = ['short_text' => 'text', 'email' => 'email', 'number' => 'number', 'date' => 'date'][$question['type']];
                $out .= '<label class="sc-label" for="' . $id . '">' . $label . $stars . '</label>'
                    . '<input class="sc-input" type="' . $type . '" id="' . $id . '" data-sc-key="' . $keyAttr . '" name="' . $name . '"'
                    . ($type === 'text' ? ' maxlength="255"' : '') . '>';
            } else {
                $out .= '<label class="sc-label" for="' . $id . '">' . $label . $stars . '</label>'
                    . '<textarea class="sc-input" id="' . $id . '" data-sc-key="' . $keyAttr . '" name="' . $name . '" rows="3" maxlength="5000"></textarea>';
            }

            $out .= '<div class="sc-err" role="alert">Réponse obligatoire</div></div>';
        }
        return $out;
    }

    /**
     * Script commun : conditions d'affichage et d'obligation, contrôle avant envoi. Définit
     * window.scSurveyInit(form, rules) → {apply, validate}.
     */
    public static function sharedScript(): string
    {
        return <<<'JAVASCRIPT'
window.scSurveyInit = window.scSurveyInit || function (form, rules) {
  rules = Array.isArray(rules) ? rules : [];
  const blocks = function () { return form.querySelectorAll('[data-sc-question]'); };
  const answer = function (key) {
    const inputs = form.querySelectorAll('[data-sc-key="' + key + '"]');
    if (!inputs.length) { return ''; }
    if (inputs[0].type === 'radio') {
      for (const input of inputs) { if (input.checked) { return input.value; } }
      return '';
    }
    return (inputs[0].value || '').trim();
  };
  const num = function (v) { return v !== '' && !Number.isNaN(Number(v)); };
  const test = function (r) {
    const a = answer(r.trigger), e = String(r.value === null || r.value === undefined ? '' : r.value);
    switch (r.operator) {
      case 'eq': return a === e;
      case 'neq': return a !== e;
      case 'lt': return num(a) && num(e) && Number(a) < Number(e);
      case 'lte': return num(a) && num(e) && Number(a) <= Number(e);
      case 'gt': return num(a) && num(e) && Number(a) > Number(e);
      case 'gte': return num(a) && num(e) && Number(a) >= Number(e);
      case 'is_empty': return a === '';
      case 'not_empty': return a !== '';
      default: return false;
    }
  };
  const state = {};
  const apply = function () {
    const visible = {}, required = {};
    blocks().forEach(function (w) {
      const k = w.dataset.scQuestion;
      visible[k] = (w.dataset.scVisibilityMode || 'always') !== 'hide_by_default';
      required[k] = w.dataset.scRequired === '1';
    });
    rules.forEach(function (r) {
      if (!r || !r.trigger || !r.target || !test(r)) { return; }
      const action = String(r.action || 'show');
      if (action === 'show') { visible[r.target] = true; }
      else if (action === 'hide') { visible[r.target] = false; }
      else if (action === 'require') { required[r.target] = true; }
    });
    blocks().forEach(function (w) {
      const k = w.dataset.scQuestion, v = visible[k] !== false;
      state[k] = {visible: v, required: v && !!required[k]};
      w.style.display = v ? '' : 'none';
      w.querySelectorAll('[data-sc-key]').forEach(function (input) {
        input.disabled = !v;
        if (!v) { if (input.type === 'radio') { input.checked = false; } else { input.value = ''; } }
      });
      const mark = w.querySelector('.sc-required-dynamic');
      if (mark) { mark.style.display = state[k].required && w.dataset.scRequired !== '1' ? 'inline' : 'none'; }
      if (!v) { w.classList.remove('sc-missing'); }
    });
  };
  const validate = function () {
    apply();
    let first = null;
    blocks().forEach(function (w) {
      const k = w.dataset.scQuestion, s = state[k] || {visible: false, required: false};
      const field = w.querySelector('input:not([type=radio]), textarea');
      let message = '';
      if (s.visible && s.required && answer(k) === '') { message = 'Réponse obligatoire'; }
      else if (s.visible && field && field.value !== '' && !field.checkValidity()) { message = 'Réponse à corriger'; }
      const err = w.querySelector('.sc-err');
      if (err && message) { err.textContent = message; }
      w.classList.toggle('sc-missing', message !== '');
      if (message && !first) { first = w; }
    });
    if (first) {
      first.scrollIntoView({block: 'center', behavior: 'smooth'});
      const focusable = first.querySelector('input, textarea');
      if (focusable) { focusable.focus({preventScroll: true}); }
      return false;
    }
    return true;
  };
  // Le message d'erreur part dès la première saisie : s'il partait seulement en quittant le champ (au clic sur le
  // bouton d'envoi), la page remonterait d'une ligne sous la souris et le clic tomberait à côté du bouton.
  const clear = function (e) {
    apply();
    const w = e.target.closest('[data-sc-question]');
    if (w) { w.classList.remove('sc-missing'); }
  };
  form.addEventListener('input', clear);
  form.addEventListener('change', clear);
  apply();
  return {apply: apply, validate: validate};
};
JAVASCRIPT;
    }

    private static function renderModal(): string
    {
        $modalId = self::MODAL_ID;
        $intro = htmlescape(PluginSatisfactionclientConfig::getIntroText());
        $questions = self::renderQuestions(self::getQuestions(), 'scw');
        $skip = PluginSatisfactionclientConfig::getInt('allow_skip') === 1
            ? '<button type="button" class="btn btn-ghost-secondary me-auto" data-sc-skip title="Approuver la solution sans répondre">Passer</button>'
            : '';
        $styles = self::styles();

        return <<<HTML
<style>{$styles}</style>
<div class="modal fade" id="{$modalId}" tabindex="-1" aria-hidden="true" aria-labelledby="{$modalId}Title">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="{$modalId}Title">Votre avis sur ce ticket</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
      </div>
      <div class="modal-body">
        <form class="sc-form" id="satisfactionclient-form" autocomplete="off" novalidate>
          <p class="sc-intro">{$intro}</p>
          {$questions}
        </form>
      </div>
      <div class="modal-footer">
        {$skip}
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
        <button type="button" class="btn btn-primary" data-sc-submit>Valider et approuver</button>
      </div>
    </div>
  </div>
</div>
HTML;
    }

    private static function modalScript(): string
    {
        $modalId = self::MODAL_ID;
        $rulesJson = json_encode(PluginSatisfactionclientRule::getActiveRules(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return <<<JAVASCRIPT
(function() {
  const modalEl = document.getElementById('$modalId');
  if (!modalEl) {
    return;
  }
  const approveBtn = document.querySelector('form button[name="add_close"]');
  if (!approveBtn) {
    return;
  }
  const approvalForm = approveBtn.closest('form');
  if (!approvalForm || approvalForm.dataset.scBound === '1') {
    return;
  }
  approvalForm.dataset.scBound = '1';
  if (modalEl.parentElement !== document.body) {
    document.body.appendChild(modalEl);
  }

  const modal = new bootstrap.Modal(modalEl, {backdrop: 'static', keyboard: false});
  const form = modalEl.querySelector('#satisfactionclient-form');
  const survey = window.scSurveyInit(form, $rulesJson);

  approveBtn.addEventListener('click', function(event) {
    event.preventDefault();
    modal.show();
    survey.apply();
  });

  const add = function(name, value) {
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = name;
    input.value = value;
    approvalForm.appendChild(input);
  };
  const send = function(skip) {
    if (window.tinymce) {
      try { window.tinymce.triggerSave(); } catch (e) { /* éditeur absent */ }
    }
    approvalForm.querySelectorAll('input[name^="satisfactionclient"]').forEach(function(el) { el.remove(); });
    if (!skip) {
      new FormData(form).forEach(function(value, key) { add(key, value); });
    }
    add('satisfactionclient_submit', '1');
    if (skip) {
      add('satisfactionclient_skip', '1');
    }
    if (!approvalForm.querySelector('input[name="add_close"]')) {
      add('add_close', '1');
    }
    modal.hide();
    approvalForm.submit();
  };

  modalEl.querySelector('[data-sc-submit]').addEventListener('click', function() {
    if (survey.validate()) {
      send(false);
    }
  });
  const skipBtn = modalEl.querySelector('[data-sc-skip]');
  if (skipBtn) {
    skipBtn.addEventListener('click', function() { send(true); });
  }
})();
JAVASCRIPT;
    }

    // ---- Conditions de mail (après une réponse, quel que soit le canal) -------------------------------------

    public static function notifyOnRules(
        Ticket $ticket,
        array $answers,
        array $questionMap,
        string $requesterLabel,
        int $techId,
        string $channel
    ): void {
        $rules = PluginSatisfactionclientRule::getActiveRules();
        if (empty($rules)) {
            return;
        }

        foreach ($rules as $rule) {
            if (($rule['action'] ?? '') !== 'email' || empty($rule['mail_to'])) {
                continue;
            }
            if (!self::evaluateRule($rule, $answers)) {
                continue;
            }
            self::sendRuleEmail($ticket, $rule, $answers, $questionMap, $requesterLabel, $techId, $channel);
        }
    }

    private static function evaluateRule(array $rule, array $answers): bool
    {
        $key = (string) ($rule['trigger'] ?? '');
        $operator = (string) ($rule['operator'] ?? '');
        $expected = (string) ($rule['value'] ?? '');
        $actual = self::getAnswerValue($answers, $key);

        switch ($operator) {
            case 'eq':
                return $actual === $expected;
            case 'neq':
                return $actual !== $expected;
            case 'lt':
                return self::isNumeric($actual) && self::isNumeric($expected) && (float) $actual < (float) $expected;
            case 'lte':
                return self::isNumeric($actual) && self::isNumeric($expected) && (float) $actual <= (float) $expected;
            case 'gt':
                return self::isNumeric($actual) && self::isNumeric($expected) && (float) $actual > (float) $expected;
            case 'gte':
                return self::isNumeric($actual) && self::isNumeric($expected) && (float) $actual >= (float) $expected;
            case 'is_empty':
                return $actual === '';
            case 'not_empty':
                return $actual !== '';
            default:
                return false;
        }
    }

    private static function getAnswerValue(array $answers, string $key): string
    {
        if ($key === '' || !array_key_exists($key, $answers)) {
            return '';
        }

        $value = $answers[$key];
        if (is_array($value)) {
            return trim(implode(', ', $value));
        }

        return trim((string) $value);
    }

    private static function isNumeric(string $value): bool
    {
        return $value !== '' && is_numeric($value);
    }

    private static function sendRuleEmail(
        Ticket $ticket,
        array $rule,
        array $answers,
        array $questionMap,
        string $requesterLabel,
        int $techId,
        string $channel
    ): void {
        global $CFG_GLPI;

        $recipients = self::parseRecipients((string) ($rule['mail_to'] ?? ''));
        if (empty($recipients)) {
            return;
        }

        $ticketId = (int) $ticket->getID();
        $entity = Dropdown::getDropdownName('glpi_entities', (int) ($ticket->fields['entities_id'] ?? 0));

        $display = static fn(string $key): string => self::formatAnswerValue(
            $answers[$key] ?? '',
            $questionMap[$key]['type'] ?? '',
            (int) ($questionMap[$key]['scale'] ?? 0)
        );
        $rows = [];
        $lines = [];
        foreach (array_keys($answers) as $key) {
            $label = (string) ($questionMap[$key]['label'] ?? $key);
            $value = $display((string) $key);
            $rows[] = [htmlspecialchars($label, ENT_QUOTES), nl2br(htmlspecialchars($value, ENT_QUOTES))];
            $lines[] = '- ' . $label . ' : ' . $value;
        }
        $trigger = (string) ($rule['trigger'] ?? '');

        [$subject, $html, $text] = PluginSatisfactionclientRequest::templateMail('alert', [
            'ticket.id'               => (string) $ticketId,
            'ticket.title'            => (string) ($ticket->fields['name'] ?? ''),
            'ticket.entity'           => $entity !== '' ? $entity : '-',
            'ticket.url'              => rtrim((string) ($CFG_GLPI['url_base'] ?? ''), '/') . '/front/ticket.form.php?id=' . $ticketId,
            'satisfaction.demandeur'  => $requesterLabel,
            'satisfaction.technicien' => self::getUserDisplay($techId),
            'satisfaction.canal'      => $channel === 'mail' ? 'par le lien reçu par mail' : "dans la fenêtre, à l'approbation",
            'satisfaction.question'   => (string) ($questionMap[$trigger]['label'] ?? $trigger),
            'satisfaction.reponse'    => $display($trigger),
        ], ['satisfaction.reponses' => [PluginSatisfactionclientMailtemplate::rows($rows), implode("\n", $lines)]]);

        // File d'attente des notifications de GLPI, envoi immédiat ; en cas d'échec, le mail reste en file
        // et GLPI le réessaie (tâche « queuednotification »). Une ligne par destinataire.
        PluginSatisfactionclientMailqueue::send([
            'itemtype'    => Ticket::class,
            'items_id'    => $ticketId,
            'entities_id' => (int) ($ticket->fields['entities_id'] ?? 0),
            'event'       => 'plugin_satisfactionclient_rule',
            'subject'     => $subject,
            'text'        => $text,
            'html'        => $html,
            'to'          => array_map(static fn(string $recipient): array => [$recipient, ''], $recipients),
            'from'        => !empty($CFG_GLPI['admin_email']) ? [(string) $CFG_GLPI['admin_email'], ''] : null,
        ], true);
    }

    private static function parseRecipients(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }

        $parts = preg_split('/[;,\\s]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        $emails = [];
        foreach ($parts as $part) {
            $email = trim($part);
            if ($email === '' || !GLPIMailer::validateAddress($email)) {
                continue;
            }
            $emails[] = $email;
        }

        return array_values(array_unique($emails));
    }

    public static function getUserDisplay(int $userId, string $fallbackEmail = ''): string
    {
        if ($userId <= 0) {
            return $fallbackEmail !== '' ? $fallbackEmail : 'N/A';
        }
        $user = new User();
        if (!$user->getFromDB($userId)) {
            return $fallbackEmail !== '' ? $fallbackEmail : 'N/A';
        }
        $email = $user->getDefaultEmail() ?: $fallbackEmail;
        $name = $user->getFriendlyName();
        if ($email) {
            return $name . ' <' . $email . '>';
        }
        return $name ?: 'N/A';
    }

    /** Valeur lisible : « Oui » / « Non », « 4 / 5 » pour une note. */
    public static function formatAnswerValue($value, string $type, int $scale = 0): string
    {
        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        $value = trim((string) $value);

        if ($type === 'yesno') {
            if ($value === '1') {
                return 'Oui';
            }
            if ($value === '0') {
                return 'Non';
            }
        }
        if ($type === 'rating' && $value !== '' && $scale > 0) {
            return $value . ' / ' . $scale;
        }

        return $value !== '' ? $value : '-';
    }
}
