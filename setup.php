<?php

define('PLUGIN_SATISFACTIONCLIENT_VERSION', '1.0.1');
define('PLUGIN_SATISFACTIONCLIENT_MIN_GLPI', '11.0.0');
define('PLUGIN_SATISFACTIONCLIENT_MAX_GLPI', '11.0.99');

function plugin_init_satisfactionclient()
{
    global $PLUGIN_HOOKS;

    $PLUGIN_HOOKS['csrf_compliant']['satisfactionclient'] = true;
    $PLUGIN_HOOKS['change_profile']['satisfactionclient'] = [PluginSatisfactionclientProfile::class, 'initProfile'];

    $plugin = new Plugin();
    if ($plugin->isInstalled('satisfactionclient') && $plugin->isActivated('satisfactionclient')) {
        // Page de l'enquête reçue par mail : ouverte par le client sans compte GLPI (jeton du lien, gardé haché).
        $surveyPage = '#^/survey\.php$#';
        \Glpi\Http\Firewall::addPluginStrategyForLegacyScripts('satisfactionclient', $surveyPage, \Glpi\Http\Firewall::STRATEGY_NO_CHECK);
        \Glpi\Http\SessionManager::registerPluginStatelessPath('satisfactionclient', $surveyPage);

        $PLUGIN_HOOKS['post_show_item']['satisfactionclient'] = ['PluginSatisfactionclientSurvey', 'postShowItem'];
        $PLUGIN_HOOKS['item_add']['satisfactionclient'] = [
            'ITILFollowup' => ['PluginSatisfactionclientSurvey', 'handleFollowupAdd'],
        ];
        $PLUGIN_HOOKS['pre_item_update']['satisfactionclient'] = [
            'Ticket' => ['PluginSatisfactionclientRequest', 'preTicketUpdate'],
        ];
        $PLUGIN_HOOKS['item_update']['satisfactionclient'] = [
            'Ticket' => ['PluginSatisfactionclientRequest', 'handleTicketUpdate'],
        ];
        $PLUGIN_HOOKS['config_page']['satisfactionclient'] = 'front/config.form.php';

        if (Session::getLoginUserID()) {
            Plugin::registerClass(PluginSatisfactionclientProfile::class, ['addtabon' => Profile::class]);
            Plugin::registerClass(PluginSatisfactionclientAnswer::class, ['addtabon' => Ticket::class]);
            if (PluginSatisfactionclientRequest::canView()) {
                $PLUGIN_HOOKS['menu_toadd']['satisfactionclient'] = ['helpdesk' => PluginSatisfactionclientRequest::class];
            }
        }
    }
}

function plugin_version_satisfactionclient()
{
    return [
        'name'         => __('Satisfaction client', 'satisfactionclient'),
        'version'      => PLUGIN_SATISFACTIONCLIENT_VERSION,
        'author'       => 'REINERT Joris',
        'license'      => 'GPLv3+',
        'homepage'     => 'https://jcd-forgejo.francecentral.cloudapp.azure.com/GLPI_PLUGIN_JORIS/satisfactionclient/src/branch/GLPI_11/docs/index.md',
        'requirements' => [
            'glpi' => [
                'min' => PLUGIN_SATISFACTIONCLIENT_MIN_GLPI,
                'max' => PLUGIN_SATISFACTIONCLIENT_MAX_GLPI,
            ],
        ],
    ];
}

function plugin_satisfactionclient_check_prerequisites()
{
    if (version_compare(GLPI_VERSION, PLUGIN_SATISFACTIONCLIENT_MIN_GLPI, '<')) {
        return false;
    }
    if (version_compare(GLPI_VERSION, PLUGIN_SATISFACTIONCLIENT_MAX_GLPI, '>=')) {
        return false;
    }
    return true;
}

function plugin_satisfactionclient_check_config($verbose = false)
{
    return true;
}
