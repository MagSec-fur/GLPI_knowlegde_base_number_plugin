# Knowledge AutoNumber

This GLPI plugin gives every knowledge base article a unique, permanent number in the format
`KI-0001`, `KI-0002`, … The prefix and the number of digits can be changed, for example to
`CI-001` or `AF-001`.

Made by Destiny_fur from MagSec.

## Features

- An article gets its number when it is created (web interface, REST API, imports, …).
- Numbers never change. Viewing or editing an article never renumbers anything.
- Numbers are unique, even when several articles are created at the same time.
- The number of a deleted article is not reused.
- The number is shown above the article content and in the article edit form.
- "Knowledge Item Number" is available as a search criterion and column in GLPI's search engine
  and in the REST API search.
- The prefix (any 2 letters or digits) and the minimum number of digits can be changed at any time.
  All existing numbers are renamed at once.
- Console commands number articles that do not have a number yet and change the number format.
- Translated into 14 languages.

## Requirements

| Plugin | GLPI                        | PHP                                              |
|--------|-----------------------------|--------------------------------------------------|
| 1.3.0  | 10.0.x, 11.0.x and 12.0.x   | the version required by your GLPI (7.4+ / 8.2+)  |
| 1.2.1  | 10.0.x and 11.0.x           | the version required by your GLPI (7.4+ / 8.2+)  |

## Installation

The plugin directory must be named `knowledgeautonumber`.

### From a release archive

1. On the [releases page](https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin/releases), open the release of
   the version you want (for example `v1.2.0`) and download `knowledgeautonumber.tar.bz2` or
   `knowledgeautonumber.zip`. Do not use GitHub's "Source code" archives: GLPI cannot install them.
2. Extract it into the `plugins` directory of your GLPI installation, so that you get
   `plugins/knowledgeautonumber/setup.php`.
3. In GLPI, go to **Setup > Plugins**, install the plugin, then enable it.

### With git

```bash
cd /path/to/glpi/plugins
git clone https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin.git
mv GLPI_knowlegde_base_number_plugin/knowledgeautonumber .
rm -rf GLPI_knowlegde_base_number_plugin
```

Then install and enable the plugin in **Setup > Plugins**, or from the GLPI directory:

```bash
php bin/console plugin:install knowledgeautonumber -u <admin login>
php bin/console plugin:activate knowledgeautonumber
```

During installation, existing articles get a number, oldest article first.

## Upgrading

1. Replace the `knowledgeautonumber` directory with the new version.
2. In **Setup > Plugins**, click **Update** (or run
   `php bin/console plugin:install knowledgeautonumber -u <admin login>`), then enable the plugin again.

Updating from 1.1.x keeps every number as it is and adds the number format setting (`KI`, 4 digits by
default).

Updating from 1.0.x:

- keeps every existing number exactly as it is;
- numbers the articles that have no number, continuing after the highest existing number;
- removes the foreign key that versions up to 1.0.19 created on the GLPI table `glpi_knowbaseitems`,
  and adds a unique index on the numbers.

Versions up to 1.0.19 renumbered every article from `KI-0001` each time a form was displayed
(issue [#6](https://github.com/MagSec-fur/GLPI_knowlegde_base_number_plugin/issues/6)). The numbers
in place when you update are the ones that are kept from then on. Those versions could also fill
`files/_log/knowledgeautonumber.log` with tens of megabytes of renumbering messages; that file
can be deleted after the update.

## Usage

- Create a knowledge base article: it gets the next number when it is saved.
- The number is shown above the article content. On GLPI 10/11 it is also shown in the
  **Edit** tab as a read-only "Knowledge Item Number" field. On GLPI 12 the knowledge
  base UI is a single view/edit screen, and the number appears above that article.
- Search for an article by number with the "Knowledge Item Number" search criterion.
- On GLPI 12, the knowledge base root article (`Home`) is not numbered.

## Changing the number format

Go to **Setup > Plugins** and click **Knowledge AutoNumber** (or its wrench icon). You need the right to
update GLPI's setup.

- **Prefix**: any 2 letters or digits, for example `KI`, `CI` or `AF`. It is stored in upper case.
- **Minimum number of digits**: from 1 to 6. Shorter numbers are padded with zeros; longer numbers keep
  all their digits (with 3 digits: `CI-007`, `CI-042`, `CI-1230`).

The page shows a preview, for example `KI-0042` → `CI-042`. When you save, **every existing number is
renamed at once**: only the prefix and the leading zeros change, the number itself stays the same, and
new articles continue the sequence. Articles created while the format is being changed wait a moment
and then get a number in the new format.

Text that mentions the old numbers (`KI-0042`) elsewhere, such as article content, tickets, links or
documents, is not updated. You can switch
back to the previous format at any time.

From the command line:

```bash
# Prefix CI, at least 3 digits (-n skips the confirmation)
php bin/console plugins:knowledgeautonumber:set-format CI --digits=3

# Change only the number of digits
php bin/console plugins:knowledgeautonumber:set-format --digits=4
```

## Numbering articles that have no number

Articles created while the plugin was disabled have no number. Number them with:

```bash
# Only report how many articles have no number
php bin/console plugins:knowledgeautonumber:fill-missing --dry-run

# Number them (add -v to list each article)
php bin/console plugins:knowledgeautonumber:fill-missing
```

This command never changes existing numbers and never restarts the sequence.

## How numbering works

- `glpi_plugin_knowledgeautonumber_sequence` holds the last number used. When an article is created,
  it is incremented atomically inside a database transaction, so two articles can never get the
  same number.
- `glpi_plugin_knowledgeautonumber_numbers` links each article to its number. Both the article and
  the number are unique.
- When an article is deleted permanently, its number is removed and is not reused.
- The prefix and the minimum number of digits are stored with the sequence. Numbers longer than the
  minimum keep all their digits: `KI-9999` is followed by `KI-10000`.
- Errors are written to `files/_log/knowledgeautonumber.log`.

## Uninstalling

Uninstalling the plugin deletes all numbers and the number format. If you install it again, articles
are numbered again from `KI-0001`. To keep the numbers, disable the plugin instead of uninstalling it.

## Translations

Translations are gettext files in `knowledgeautonumber/locales/`. To add a language, copy
`knowledgeautonumber.pot` to `xx_XX.po`, translate it, and compile it with
`msgfmt xx_XX.po -o xx_XX.mo`.

## Contributing

* Open a ticket for each bug/feature so it can be discussed
* Follow [development guidelines](http://glpi-developer-documentation.readthedocs.io/en/latest/plugins/index.html)
* Refer to [GitFlow](http://git-flow.readthedocs.io/) process for branching
* Work on a new branch on your own fork
* Open a PR that will be reviewed by a developer
