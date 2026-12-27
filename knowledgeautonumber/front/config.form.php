<?php

/**
 * Knowledge AutoNumber - GLPI plugin
 *
 * Settings page: number format (prefix and minimum number of digits).
 *
 * @license GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link    https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin
 */

use Glpi\Application\View\TemplateRenderer;
use GlpiPlugin\Knowledgeautonumber\Numbering;

// GLPI 11+/12: the kernel is already booted when this legacy front script runs.
// GLPI 10 still needs the classic includes bootstrap when GLPI_ROOT is unset.
if (!defined('GLPI_ROOT')) {
    include dirname(__DIR__, 3) . '/inc/includes.php';
}

Session::checkRight('config', UPDATE);

if (!Plugin::isPluginActive('knowledgeautonumber')) {
    // Html::displayNotFoundError() was removed in GLPI 12.
    if (class_exists(\Glpi\Exception\Http\NotFoundHttpException::class)) {
        throw new \Glpi\Exception\Http\NotFoundHttpException();
    }
    Html::displayNotFoundError();
}

if (isset($_POST['update'])) {
    try {
        $result = Numbering::changeFormat(
            (string) ($_POST['prefix'] ?? ''),
            (int) ($_POST['digits'] ?? 0)
        );

        if ($result['unchanged']) {
            Session::addMessageAfterRedirect(
                htmlspecialchars(__('The number format is unchanged.', 'knowledgeautonumber'))
            );
        } else {
            Session::addMessageAfterRedirect(htmlspecialchars(sprintf(
                __('Number format changed to %1$s. Renamed article numbers: %2$d.', 'knowledgeautonumber'),
                Numbering::format(1),
                $result['renamed']
            )));
        }

        if (count($result['skipped']) > 0) {
            Session::addMessageAfterRedirect(
                htmlspecialchars(sprintf(
                    __('Not renamed because they do not use the plugin format: %s', 'knowledgeautonumber'),
                    implode(', ', $result['skipped'])
                )),
                false,
                WARNING
            );
        }
    } catch (InvalidArgumentException $e) {
        Session::addMessageAfterRedirect(htmlspecialchars($e->getMessage()), false, ERROR);
    } catch (Throwable $e) {
        Numbering::log('Changing the number format failed: ' . $e->getMessage());
        Session::addMessageAfterRedirect(
            htmlspecialchars(sprintf(
                __('Unable to change the number format: %s', 'knowledgeautonumber'),
                $e->getMessage()
            )),
            false,
            ERROR
        );
    }

    Html::back();
}

$format = Numbering::getFormat();
$next   = max(Numbering::getSequenceValue(), Numbering::getHighestNumber()) + 1;

Html::header('Knowledge AutoNumber', $_SERVER['PHP_SELF'], 'config', 'plugin');

TemplateRenderer::getInstance()->display('@knowledgeautonumber/config.html.twig', [
    'prefix'      => $format['prefix'],
    'digits'      => $format['digits'],
    'min_digits'  => Numbering::MIN_DIGITS,
    'max_digits'  => Numbering::MAX_DIGITS,
    'separator'   => Numbering::SEPARATOR,
    'next_value'  => $next,
    'next_number' => Numbering::format($next),
    'count'       => Numbering::countNumbers(),
    // Html::scriptBlock() adds GLPI's CSP nonce on GLPI versions that enforce a CSP.
    'preview_script' => Html::scriptBlock((string) file_get_contents(__DIR__ . '/../public/js/config.js')),
    // GLPI 12 no longer uses token-based CSRF; keep the field for GLPI 10/11.
    'with_csrf'      => version_compare(GLPI_VERSION, '12.0.0', '<'),
]);

Html::footer();
