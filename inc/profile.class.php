<?php

if (!defined('GLPI_ROOT')) {
    die("Sorry. You can't access this file directly");
}

/**
 * Droit « Satisfaction client » des profils : Lecture (onglet du ticket, liste des enquêtes), Modifier (corriger une
 * réponse, envoyer ou annuler une enquête en attente), Supprimer (retirer des réponses, faire le ménage de la liste).
 */
class PluginSatisfactionclientProfile extends Profile
{
    public const RIGHTNAME = 'plugin_satisfactionclient_answer';

    public static function getTypeName($nb = 0)
    {
        return 'Satisfaction client';
    }

    public static function getIcon()
    {
        return 'ti ti-mood-smile';
    }

    public static function getAllRights($all = false): array
    {
        return [
            [
                'itemtype' => PluginSatisfactionclientAnswer::class,
                'label'    => 'Réponses des clients et enquêtes envoyées',
                'field'    => self::RIGHTNAME,
                'rights'   => [READ => __('Read'), UPDATE => __('Update'), PURGE => __('Delete permanently')],
            ],
        ];
    }

    /**
     * Installation et mise à jour : le droit est créé pour chaque profil qui ne l'a pas encore. À la première
     * création, les profils qui modifient la configuration de GLPI reçoivent tout (lecture, modification,
     * suppression) ; les profils de l'interface standard qui voient tous les tickets, la lecture. Ensuite, rien
     * n'est retouché : ce qui a été réglé dans les profils reste.
     */
    public static function install(): void
    {
        global $DB;

        $fresh = countElementsInTable('glpi_profilerights', ['name' => self::RIGHTNAME]) === 0;
        foreach ($DB->request(['SELECT' => ['id', 'interface'], 'FROM' => 'glpi_profiles']) as $profile) {
            $profileId = (int) $profile['id'];
            if (countElementsInTable('glpi_profilerights', ['profiles_id' => $profileId, 'name' => self::RIGHTNAME]) > 0) {
                continue;
            }
            $value = 0;
            if ($fresh) {
                $config = self::rightOf($profileId, 'config');
                $ticket = self::rightOf($profileId, 'ticket');
                if (($config & UPDATE) === UPDATE) {
                    $value = READ | UPDATE | PURGE;
                } elseif ($profile['interface'] === 'central' && ($ticket & Ticket::READALL) === Ticket::READALL) {
                    $value = READ;
                }
            }
            $DB->insert('glpi_profilerights', ['profiles_id' => $profileId, 'name' => self::RIGHTNAME, 'rights' => $value]);
        }
        self::initProfile();
    }

    private static function rightOf(int $profileId, string $name): int
    {
        global $DB;

        foreach ($DB->request(['SELECT' => ['rights'], 'FROM' => 'glpi_profilerights', 'WHERE' => ['profiles_id' => $profileId, 'name' => $name]]) as $row) {
            return (int) $row['rights'];
        }
        return 0;
    }

    public static function uninstall(): void
    {
        global $DB;

        $DB->delete('glpi_profilerights', ['name' => self::RIGHTNAME]);
        unset($_SESSION['glpiactiveprofile'][self::RIGHTNAME]);
    }

    /** Le droit du profil actif, rechargé en session (changement de profil, installation). */
    public static function initProfile(): void
    {
        $profileId = (int) ($_SESSION['glpiactiveprofile']['id'] ?? 0);
        if ($profileId <= 0) {
            return;
        }
        $_SESSION['glpiactiveprofile'][self::RIGHTNAME] = self::rightOf($profileId, self::RIGHTNAME);
    }

    public function getTabNameForItem(CommonGLPI $item, $withtemplate = 0)
    {
        if ($item instanceof Profile && Session::haveRight('profile', READ) && $item->fields['interface'] === 'central') {
            return self::createTabEntry(self::getTypeName());
        }
        return '';
    }

    public static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0)
    {
        if ($item instanceof Profile) {
            (new self())->showForm($item->getID());
        }
        return true;
    }

    public function showForm($ID, $options = [])
    {
        global $DB;

        if (countElementsInTable('glpi_profilerights', ['profiles_id' => (int) $ID, 'name' => self::RIGHTNAME]) === 0) {
            $DB->insert('glpi_profilerights', ['profiles_id' => (int) $ID, 'name' => self::RIGHTNAME, 'rights' => 0]);
        }
        $profile = new Profile();
        $profile->getFromDB((int) $ID);
        $canedit = Session::haveRight('profile', UPDATE);

        echo "<div class='spaced'>";
        echo "<form method='post' action='" . $profile->getFormURL() . "'>";
        $profile->displayRightsChoiceMatrix(self::getAllRights(), [
            'title'   => self::getTypeName(),
            'canedit' => $canedit,
        ]);
        if ($canedit) {
            echo "<div class='center'>";
            echo Html::hidden('id', ['value' => (int) $ID]);
            echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary']);
            echo '</div>';
        }
        Html::closeForm();
        echo '</div>';
        return true;
    }
}
