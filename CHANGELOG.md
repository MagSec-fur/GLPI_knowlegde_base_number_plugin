# Changelog

## 1.3.0

### Added

- GLPI 12.0 support (tested against 12.0.3). GLPI 10.0 and 11.0 remain supported.

### Fixed

- GLPI 12: type `Number::$rightname` as `string` to match `CommonGLPI` (avoids a compile
  error and HTTP 500 on the knowledge base list / search). The declaration stays untyped
  on GLPI 10/11, where the parent property is untyped.
- GLPI 12: serve JS and images from `public/` (`public/js/`, `public/pics/`), which is the
  only static tree GLPI 11/12 expose under `/plugins/knowledgeautonumber/...`.
- Avoid including obsolete `inc/includes.php` when the GLPI kernel is already booted
  (`front/config.form.php`, `front/number.php`).
- GLPI 12: do not show the knowledge item number twice on the article form page. The
  `article_number.js` fallback now skips injection when `pre_show_tab` already rendered a
  badge in the same tab pane, while still injecting on bare `/Full` loads.
- Replace the marketplace `pics/icon.png` (it was a 2000×2000 JPEG) with a real 128×128 PNG.
- On GLPI 12, the knowledge item number is shown via the `pre_show_tab` /
  `pre_show_item` hooks that still wrap the rewritten knowledge base article UI
  (`KnowbaseItem::showFull()` / `pages/tools/kb/article.html.twig`). A small
  JavaScript fallback (`js/article_number.js` + `front/number.php`) also injects
  the number when an article is loaded through `/Knowbase/.../Full` without the
  tab hooks (for example the ITIL knowledge base search). The classic
  `post_item_form` hook is kept for GLPI 10/11 only, because GLPI 12 no longer
  renders a classic KnowbaseItem form.

### Changed

- Declared GLPI compatibility is now 10.0.x through 12.0.x
  (`PLUGIN_KNOWLEDGEAUTONUMBER_MAX_GLPI_VERSION` = `12.0.99`).
- The GLPI 12 knowledge base root article (`Home`) is not numbered. Articles
  created from former knowledge base categories during a GLPI 12 upgrade are
  numbered like any other article. Existing numbers in the plugin tables are
  never changed on upgrade.
- Settings page: replace removed `Html::displayNotFoundError()` with
  `NotFoundHttpException` on GLPI 12, and omit the CSRF hidden field on GLPI 12
  (token-based CSRF was removed; GLPI 10/11 still get the field).

## 1.2.1

### Security

- Article numbers can no longer be created, changed, deleted or listed through GLPI's generic item
  routes (for example `/plugins/knowledgeautonumber/front/number.form.php` on GLPI 11), forms, massive
  actions or API. Before, any user with the knowledge base update, create or purge right could rewrite or
  delete the number of an article they cannot see, or insert rows claiming arbitrary numbers, and users
  with only the read right could list the numbers of every article. Numbers are now written only by the
  plugin itself, and a number is visible only to users who can see its article.

### Changed

- Content-Security-Policy: the settings page script now carries GLPI's CSP nonce, and the plugin declares
  itself CSP compliant (`'csp_compliant' => true`), so GLPI versions that enforce a CSP keep it enabled
  while the plugin is active.
- Install and upgrade use GLPI's Migration helpers for every change to an existing table.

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
