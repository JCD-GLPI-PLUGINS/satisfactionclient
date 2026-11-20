<?php

include('../../../inc/includes.php');

/**
 * Onglet « Satisfaction » du ticket : corriger des réponses (droit Modifier) ou les supprimer (droit Supprimer).
 */

Session::checkLoginUser();

$ticketId = (int) ($_POST['tickets_id'] ?? 0);
$ticket = new Ticket();
if ($ticketId <= 0 || !$ticket->getFromDB($ticketId) || !$ticket->canViewItem()) {
    throw new \Glpi\Exception\Http\AccessDeniedHttpException();
}

if (isset($_POST['update'])) {
    Session::checkRight(PluginSatisfactionclientAnswer::$rightname, UPDATE);
    $values = is_array($_POST['answers'] ?? null) ? $_POST['answers'] : [];
    $changed = PluginSatisfactionclientAnswer::updateAnswers($ticketId, $values);
    Session::addMessageAfterRedirect($changed > 0 ? 'Réponses modifiées.' : 'Aucune réponse à modifier.', false, INFO);
} elseif (isset($_POST['purge'])) {
    Session::checkRight(PluginSatisfactionclientAnswer::$rightname, PURGE);
    $ids = is_array($_POST['ids'] ?? null) ? $_POST['ids'] : [];
    $removed = PluginSatisfactionclientAnswer::purgeAnswers($ticketId, $ids);
    Session::addMessageAfterRedirect($removed > 0 ? 'Réponses supprimées.' : 'Aucune réponse à supprimer.', false, INFO);
}

Html::back();
