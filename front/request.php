<?php

include('../../../inc/includes.php');

/**
 * Enquêtes de satisfaction (Assistance › Enquêtes de satisfaction) : compteurs, puis liste native de GLPI.
 */

Session::checkRight(PluginSatisfactionclientRequest::$rightname, READ);

PluginSatisfactionclientRequest::ensureDefaultDisplay();

Html::header(PluginSatisfactionclientRequest::getTypeName(2), $_SERVER['PHP_SELF'], 'helpdesk', PluginSatisfactionclientRequest::class);
PluginSatisfactionclientRequest::showCounters();
Search::show(PluginSatisfactionclientRequest::class);
Html::footer();
