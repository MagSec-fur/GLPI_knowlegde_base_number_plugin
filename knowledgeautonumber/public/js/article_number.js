/**
 * Knowledge AutoNumber - GLPI 12 display fallback.
 *
 * The rewritten knowledge base article UI (showFull / article.html.twig) has no
 * plugin template hooks. The PHP pre_show_tab hook covers the normal form page
 * and renders a badge above [data-glpi-knowbase-article]. This script covers
 * AJAX loads of /Knowbase/KnowbaseItem/{id}/Full (for example from the ITIL
 * knowledge base search), where the tab hooks do not run.
 *
 * Do not inject a second badge when pre_show_tab (or an earlier inject) already
 * showed one for the same article in the surrounding tab pane / document.
 */
(function () {
    'use strict';

    var ATTR = 'data-kb-autonumber-injected';

    function pluginRoot() {
        var scripts = document.querySelectorAll('script[src*="knowledgeautonumber"]');
        for (var i = 0; i < scripts.length; i++) {
            var src = scripts[i].getAttribute('src') || '';
            var match = src.match(/^(.*\/plugins\/knowledgeautonumber)\//);
            if (match) {
                return match[1];
            }
        }
        var base = (typeof CFG_GLPI !== 'undefined' && CFG_GLPI.root_doc) ? CFG_GLPI.root_doc : '';
        return base + '/plugins/knowledgeautonumber';
    }

    /**
     * Scope in which a server-rendered badge for this article may already exist:
     * the closest tab pane, else the document.
     */
    function badgeScope(article) {
        return (article && article.closest && article.closest('.tab-pane, [data-glpi-tab-content], .tab-content'))
            || document;
    }

    /**
     * True if a Knowledge Item Number badge is already visible for this article
     * (including the pre_show_tab output that sits outside the article element).
     *
     * @param {Element} article
     * @param {string} [kbNumber] When known (after fetch), require this value.
     */
    function hasExistingBadge(article, kbNumber) {
        var scope = badgeScope(article);
        var nodes = scope.querySelectorAll('.plugin-knowledgeautonumber [data-kb-number]');
        for (var i = 0; i < nodes.length; i++) {
            var value = (nodes[i].getAttribute('data-kb-number') || '').trim();
            // Skip empty placeholders ("Automatically generated after saving").
            if (value === '') {
                continue;
            }
            if (!kbNumber || value === kbNumber) {
                return true;
            }
        }
        return false;
    }

    function buildBadge(label, number) {
        var wrap = document.createElement('div');
        wrap.className = 'plugin-knowledgeautonumber d-flex align-items-center gap-2 mb-2';
        wrap.setAttribute(ATTR, '1');

        var labelEl = document.createElement('span');
        labelEl.className = 'text-muted';
        labelEl.textContent = label;

        var badge = document.createElement('span');
        badge.className = 'badge bg-blue text-white fs-4 user-select-all';
        badge.setAttribute('data-kb-number', number);
        badge.textContent = number;

        wrap.appendChild(labelEl);
        wrap.appendChild(badge);
        return wrap;
    }

    function inject(article) {
        if (!article) {
            return;
        }

        var id = article.getAttribute('data-glpi-kb-item-id');
        if (!id || hasExistingBadge(article)) {
            return;
        }

        fetch(pluginRoot() + '/front/number.php?id=' + encodeURIComponent(id), {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        }).then(function (response) {
            if (!response.ok) {
                return null;
            }
            return response.json();
        }).then(function (data) {
            if (!data || !data.kb_number) {
                return;
            }
            if (hasExistingBadge(article, data.kb_number)) {
                return;
            }
            var content = article.querySelector('[data-glpi-knowbase-article-content]') || article;
            var meta = content.querySelector('.text-muted.d-flex.align-items-center.gap-3');
            var badge = buildBadge(data.label || 'Knowledge Item Number', data.kb_number);
            if (meta && meta.parentNode) {
                meta.parentNode.insertBefore(badge, meta);
            } else {
                content.insertBefore(badge, content.firstChild);
            }
        }).catch(function () {
            // Display-only: ignore network errors.
        });
    }

    function scan(root) {
        (root || document).querySelectorAll('[data-glpi-knowbase-article][data-glpi-kb-item-id]').forEach(inject);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () { scan(document); });
    } else {
        scan(document);
    }

    if (typeof MutationObserver !== 'undefined') {
        var observer = new MutationObserver(function (mutations) {
            mutations.forEach(function (mutation) {
                mutation.addedNodes.forEach(function (node) {
                    if (node.nodeType !== 1) {
                        return;
                    }
                    if (node.matches && node.matches('[data-glpi-knowbase-article][data-glpi-kb-item-id]')) {
                        inject(node);
                    } else if (node.querySelectorAll) {
                        scan(node);
                    }
                });
            });
        });
        observer.observe(document.documentElement, { childList: true, subtree: true });
    }
})();
