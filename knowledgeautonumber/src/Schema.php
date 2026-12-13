<?php

/**
 * Knowledge AutoNumber - GLPI plugin
 *
 * @license GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link    https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin
 */

namespace GlpiPlugin\Knowledgeautonumber;

use DBConnection;
use Migration;
use RuntimeException;

/**
 * Database schema install / upgrade / uninstall.
 *
 * Changes to existing tables go through GLPI's Migration helpers (addField, addKey,
 * dropForeignKeyContraint, dropTable), which keep the schema consistent across GLPI
 * versions. GLPI has no helper to create a table, so the two CREATE TABLE statements are
 * run with DBmysql::doQuery(), as GLPI documents for plugins; they use GLPI's default
 * charset, collation and key sign. The plugin never alters GLPI core tables.
 */
final class Schema
{
    /**
     * Create the plugin tables, or upgrade them from a previous version.
     *
     * Safe to run several times (GLPI runs it again on every plugin update).
     */
    public static function install(): void
    {
        global $DB;

        $migration = new Migration(PLUGIN_KNOWLEDGEAUTONUMBER_VERSION);
        $sign      = DBConnection::getDefaultPrimaryKeySignOption();
        $options   = sprintf(
            'ENGINE=InnoDB DEFAULT CHARSET=%s COLLATE=%s ROW_FORMAT=DYNAMIC',
            DBConnection::getDefaultCharset(),
            DBConnection::getDefaultCollation()
        );

        $prefix_column = sprintf("varchar(2) NOT NULL DEFAULT '%s'", Numbering::DEFAULT_PREFIX);
        $digits_column = sprintf('tinyint unsigned NOT NULL DEFAULT %d', Numbering::DEFAULT_DIGITS);

        if (!$DB->tableExists(Numbering::SEQUENCE_TABLE)) {
            self::createTable(sprintf(
                'CREATE TABLE `%s` (
                    `id` int %s NOT NULL,
                    `last_number` int unsigned NOT NULL DEFAULT 0,
                    `prefix` %s,
                    `digits` %s,
                    PRIMARY KEY (`id`)
                ) %s',
                Numbering::SEQUENCE_TABLE,
                $sign,
                $prefix_column,
                $digits_column,
                $options
            ));
        } else {
            // 1.2.0: configurable number format. Existing numbers use the defaults (KI, 4 digits).
            // addField() does nothing when the column already exists.
            $migration->addField(Numbering::SEQUENCE_TABLE, 'prefix', $prefix_column, ['after' => 'last_number']);
            $migration->addField(Numbering::SEQUENCE_TABLE, 'digits', $digits_column, ['after' => 'prefix']);
        }

        if (!$DB->tableExists(Numbering::NUMBERS_TABLE)) {
            self::createTable(sprintf(
                'CREATE TABLE `%s` (
                    `id` int %s NOT NULL AUTO_INCREMENT,
                    `item_id` int %s NOT NULL,
                    `kb_number` varchar(10) NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `item_id` (`item_id`),
                    UNIQUE KEY `kb_number` (`kb_number`)
                ) %s',
                Numbering::NUMBERS_TABLE,
                $sign,
                $sign,
                $options
            ));
        } else {
            self::upgradeNumbersTable($migration);
        }

        $migration->executeMigration();

        Numbering::syncSequence();
    }

    /**
     * Drop the plugin tables and display preferences.
     */
    public static function uninstall(): void
    {
        global $DB;

        $migration = new Migration(PLUGIN_KNOWLEDGEAUTONUMBER_VERSION);
        $migration->dropTable(Numbering::NUMBERS_TABLE);
        $migration->dropTable(Numbering::SEQUENCE_TABLE); // dropTable() runs immediately

        $DB->delete('glpi_displaypreferences', [
            'itemtype' => 'KnowbaseItem',
            'num'      => PLUGIN_KNOWLEDGEAUTONUMBER_SEARCH_OPTION_ID,
        ]);
    }

    /**
     * Upgrade a numbers table created by plugin versions <= 1.0.19.
     */
    private static function upgradeNumbersTable(Migration $migration): void
    {
        global $DB;

        // Versions <= 1.0.19 created a foreign key on the GLPI core table `glpi_knowbaseitems`.
        // Plugins must not constrain core tables (it can break GLPI upgrades, and fails on
        // databases still using signed keys); purged articles are now cleaned up by the
        // `item_purge` hook and by Numbering::removeOrphans() instead.
        $constraints = $DB->request([
            'SELECT' => ['CONSTRAINT_NAME'],
            'FROM'   => 'information_schema.REFERENTIAL_CONSTRAINTS',
            'WHERE'  => [
                'CONSTRAINT_SCHEMA' => $DB->dbdefault,
                'TABLE_NAME'        => Numbering::NUMBERS_TABLE,
            ],
        ]);
        foreach ($constraints as $constraint) {
            $migration->dropForeignKeyContraint(Numbering::NUMBERS_TABLE, $constraint['CONSTRAINT_NAME']);
        }

        // Let the database guarantee that a number is never used twice.
        if (!self::indexExists(Numbering::NUMBERS_TABLE, 'kb_number')) {
            $duplicates = self::findDuplicateNumbers();
            if (count($duplicates) === 0) {
                $migration->addKey(Numbering::NUMBERS_TABLE, 'kb_number', 'kb_number', 'UNIQUE');
            } else {
                Numbering::log(sprintf(
                    'Unique index on numbers not created: these numbers are used by several articles: %s',
                    implode(', ', $duplicates)
                ));
            }
        }
    }

    private static function indexExists(string $table, string $index): bool
    {
        global $DB;

        return count($DB->request([
            'SELECT' => ['INDEX_NAME'],
            'FROM'   => 'information_schema.STATISTICS',
            'WHERE'  => [
                'TABLE_SCHEMA' => $DB->dbdefault,
                'TABLE_NAME'   => $table,
                'INDEX_NAME'   => $index,
            ],
            'LIMIT'  => 1,
        ])) > 0;
    }

    /**
     * @return string[]
     */
    private static function findDuplicateNumbers(): array
    {
        global $DB;

        $seen       = [];
        $duplicates = [];
        foreach ($DB->request(['SELECT' => ['kb_number'], 'FROM' => Numbering::NUMBERS_TABLE]) as $row) {
            $kb_number = (string) $row['kb_number'];
            if (isset($seen[$kb_number])) {
                $duplicates[$kb_number] = $kb_number;
            }
            $seen[$kb_number] = true;
        }

        return array_values($duplicates);
    }

    /**
     * Run a CREATE TABLE statement. GLPI 11 refuses DBmysql::query(); doQuery() exists since GLPI 10.0.
     */
    private static function createTable(string $sql): void
    {
        global $DB;

        $result = method_exists($DB, 'doQuery') ? $DB->doQuery($sql) : $DB->query($sql);
        if ($result === false) {
            throw new RuntimeException(sprintf('Unable to create a table: %s', $DB->error()));
        }
    }
}
