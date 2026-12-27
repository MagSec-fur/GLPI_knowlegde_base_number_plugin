<?php

/**
 * Knowledge AutoNumber - GLPI plugin
 *
 * @license GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link    https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin
 */

namespace GlpiPlugin\Knowledgeautonumber;

use CommonDBTM;
use CommonGLPI;
use KnowbaseItem;
use ReflectionProperty;

/**
 * Number of a knowledge article (table `glpi_plugin_knowledgeautonumber_numbers`).
 *
 * GLPI's search engine needs an item class for every table used by a search option
 * (required since GLPI 11). This class exists only for that.
 *
 * Numbers are written exclusively by Numbering (directly through $DB), so nobody may create,
 * change or delete them through GLPI's generic item routes, forms, massive actions or API.
 * The numbers are shown with the knowledge articles themselves (and in the knowledge base
 * search column), which apply the article visibility rules; there is no list or form of
 * numbers on their own, since GLPI's generic list would show the numbers of every article.
 *
 * `$rightname` must match the parent declaration: typed (`string`) since GLPI 12, untyped
 * on GLPI 10/11. PHP forbids mixing those, so the class is defined in a version-aware branch.
 */
trait NumberBehavior
{
    public static function getTypeName($nb = 0)
    {
        return __('Knowledge Item Number', 'knowledgeautonumber');
    }

    public static function canView(): bool
    {
        return false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canUpdate(): bool
    {
        return false;
    }

    public static function canDelete(): bool
    {
        return false;
    }

    public static function canPurge(): bool
    {
        return false;
    }

    /**
     * A number is visible to whoever can see its knowledge article.
     */
    public function canViewItem(): bool
    {
        $items_id = (int) ($this->fields['item_id'] ?? 0);
        $article  = new KnowbaseItem();

        return $items_id > 0 && $article->getFromDB($items_id) && $article->canViewItem();
    }

    public function canCreateItem(): bool
    {
        return false;
    }

    public function canUpdateItem(): bool
    {
        return false;
    }

    public function canDeleteItem(): bool
    {
        return false;
    }

    public function canPurgeItem(): bool
    {
        return false;
    }
}

if ((new ReflectionProperty(CommonGLPI::class, 'rightname'))->hasType()) {
    // GLPI >= 12.0: CommonGLPI::$rightname is `public static string`.
    class Number extends CommonDBTM
    {
        use NumberBehavior;

        public static string $rightname = 'knowbase';
    }
} else {
    // GLPI 10 / 11: CommonGLPI::$rightname is untyped; a typed child is a compile error.
    class Number extends CommonDBTM
    {
        use NumberBehavior;

        public static $rightname = 'knowbase';
    }
}
