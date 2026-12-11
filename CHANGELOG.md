# Changelog

## 1.2.0

### Added

- Configurable number format: a prefix of any 2 letters or digits (for example `CI-001` or `AF-001`) and a
  minimum number of digits from 1 to 6. Settings page in **Setup > Plugins > Knowledge AutoNumber**,
  for users who can update GLPI's setup, with a live preview.
- Changing the format renames every existing number at once, in one transaction that also holds the
  number sequence, so articles created meanwhile get a number in the new format.
- Console command `plugins:knowledgeautonumber:set-format <prefix> [--digits=N]`.
- Translations of the new texts in all 14 languages.

### Changed

- Every version now has its own tag (`v1.1.0`, `v1.2.0`, …) and its own GitHub release with
  `knowledgeautonumber.tar.bz2` and `knowledgeautonumber.zip`. In the marketplace XML, each version
  points at its own release. The old `1.0.7` entry, which had no release, is now `1.0.19`, the version
  in the `V1` release.

### Fixed

- Two `fill-missing` jobs running at the same time (or a job running during a plugin update) no longer
  fail with a duplicate-key error: the second job now skips articles the first one has numbered.

## 1.1.0

### Added

- GLPI 11.0 support (GLPI 10.0 is still supported).
- Number shown above the article content, not only in the edit form.
- "Knowledge Item Number" search option (search engine and REST API).
- Console command `plugins:knowledgeautonumber:fill-missing` (with `--dry-run`) to number articles
  that have no number yet.
- Translations use GLPI's gettext system (`locales/xx_XX.po` / `.mo`), now with 14 languages.

### Fixed

- Displaying a form no longer renumbers every article from `KI-0001`. Existing numbers never
  change, and the sequence is never reset (#6).
- New articles get their number when they are created. The `post_item_add` hook used before is not
  a GLPI hook, so new articles only got a number from the next full renumbering (#6).
- No more `Executing direct queries is not allowed!` errors on GLPI 11: the plugin installs (#4)
  and numbers new articles (#5).
- Numbers are allocated with an atomic, transactional increment, and a unique index guarantees that
  two articles never share a number.
- Articles are no longer limited to the first 1000 when numbering existing articles.
- The plugin no longer creates a foreign key on the GLPI core table `glpi_knowbaseitems` (it is
  removed during the update). Numbers of deleted articles are removed by the `item_purge` hook.
- Errors are logged in `files/_log/knowledgeautonumber.log` instead of only PHP's `error_log`, and
  normal page views no longer write to that log.

### Removed

- Unused `knowledgeautonumber.css` stylesheet and the hard-coded translation array.
