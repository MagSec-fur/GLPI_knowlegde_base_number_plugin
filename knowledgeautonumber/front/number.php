<?php

/**
 * Knowledge AutoNumber - GLPI plugin
 *
 * JSON endpoint: return the knowledge item number for an article the current
 * user can see. Used by the GLPI 12 display script when the article HTML is
 * loaded without going through the tab hooks (for example /Knowbase/.../Full).
 *
 * @license GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link    https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin
 */

use GlpiPlugin\Knowledgeautonumber\Numbering;

// GLPI 11+/12: the kernel is already booted when this legacy front script runs.
// GLPI 10 still needs the classic includes bootstrap when GLPI_ROOT is unset.
if (!defined('GLPI_ROOT')) {
    include dirname(__DIR__, 3) . '/inc/includes.php';
}

header('Content-Type: application/json; charset=UTF-8');

if (!Session::getLoginUserID() || !KnowbaseItem::canView()) {
    http_response_code(403);
    echo json_encode(['error' => 'forbidden']);
    exit;
}

$items_id = (int) ($_GET['id'] ?? 0);
$article  = new KnowbaseItem();

if ($items_id <= 0 || !$article->getFromDB($items_id) || !$article->canViewItem()) {
    http_response_code(404);
    echo json_encode(['error' => 'not_found']);
    exit;
}

echo json_encode([
    'id'        => $items_id,
    'kb_number' => Numbering::getNumber($items_id),
    'label'     => __('Knowledge Item Number', 'knowledgeautonumber'),
]);
