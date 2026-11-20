<?php

/**
 * Enquête de satisfaction reçue par mail : ouverte par le client sans compte GLPI.
 *
 * Aucun droit GLPI n'est donné ici. Tout le contrôle est dans PluginSatisfactionclientRequest::publicPage() : jeton
 * du lien (256 bits, gardé haché), état de l'enquête, date de validité, une seule réponse.
 */

define('NOLOGIN', 1);
define('NOHEADER', 1);
define('NOTOKENRENEWAL', 1);

PluginSatisfactionclientRequest::publicPage();
