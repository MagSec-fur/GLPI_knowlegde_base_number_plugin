<?php

/**
 * Knowledge AutoNumber - GLPI plugin
 *
 * @license GPLv3 https://www.gnu.org/licenses/gpl-3.0.html
 * @link    https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin
 */

namespace GlpiPlugin\Knowledgeautonumber\Console;

use Glpi\Console\AbstractCommand;
use GlpiPlugin\Knowledgeautonumber\Numbering;
use InvalidArgumentException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * php bin/console plugins:knowledgeautonumber:set-format <prefix> [--digits=N]
 *
 * Changes the number format (e.g. KI-0042 => CI-042) and renames every existing number.
 * The numeric part of a number never changes.
 */
class SetFormatCommand extends AbstractCommand
{
    protected function configure(): void
    {
        parent::configure();

        $this->setName('plugins:knowledgeautonumber:set-format');
        $this->setDescription(
            'Change the number prefix and/or minimum number of digits, and rename all existing numbers.'
        );
        $this->addArgument(
            'prefix',
            InputArgument::OPTIONAL,
            'Two letters or digits, for example KI, CI or AF (default: keep the current prefix)'
        );
        $this->addOption(
            'digits',
            'd',
            InputOption::VALUE_REQUIRED,
            sprintf(
                'Minimum number of digits, from %d to %d (default: keep the current value)',
                Numbering::MIN_DIGITS,
                Numbering::MAX_DIGITS
            )
        );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $current = Numbering::getFormat();
        $prefix  = Numbering::normalizePrefix((string) ($input->getArgument('prefix') ?? $current['prefix']));
        $digits  = $input->getOption('digits') !== null ? (int) $input->getOption('digits') : $current['digits'];

        try {
            Numbering::validateFormat($prefix, $digits);
        } catch (InvalidArgumentException $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return 1;
        }

        $from = Numbering::format(42, $current['prefix'], $current['digits']);
        $to   = Numbering::format(42, $prefix, $digits);
        if ($from === $to) {
            $output->writeln(sprintf('<info>The number format is already %s.</info>', $to));
            return 0;
        }

        $output->writeln(sprintf(
            'All %d article numbers will be renamed, for example %s => %s.',
            Numbering::countNumbers(),
            $from,
            $to
        ));
        $this->askForConfirmation(); // like GLPI commands: -n (no interaction) means "yes"

        try {
            $result = Numbering::changeFormat($prefix, $digits);
        } catch (Throwable $e) {
            Numbering::log('Changing the number format failed: ' . $e->getMessage());
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return 1;
        }

        $output->writeln(sprintf(
            '<info>Number format changed to %s. Renamed article numbers: %d.</info>',
            Numbering::format(1, $prefix, $digits),
            $result['renamed']
        ));
        if (count($result['skipped']) > 0) {
            $output->writeln(sprintf(
                '<comment>Not renamed because they do not use the plugin format: %s</comment>',
                implode(', ', $result['skipped'])
            ));
        }

        return 0;
    }
}
