<?php

include('../../../inc/includes.php');

/**
 * Fiche d'une enquête de satisfaction : lecture seule, avec les réponses du client.
 */

Session::checkRight(PluginSatisfactionclientRequest::$rightname, READ);

$request = new PluginSatisfactionclientRequest();
$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0 || !$request->getFromDB($id)) {
    throw new \Glpi\Exception\Http\NotFoundHttpException();
}

Html::header(PluginSatisfactionclientRequest::getTypeName(2), $_SERVER['PHP_SELF'], 'helpdesk', PluginSatisfactionclientRequest::class);
$request->display(['id' => $id]);
Html::footer();
