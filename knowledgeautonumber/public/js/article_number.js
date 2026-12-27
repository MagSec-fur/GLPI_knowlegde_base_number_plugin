/**
 * Knowledge AutoNumber - GLPI 12 display fallback.
 *
 * The rewritten knowledge base article UI (showFull / article.html.twig) has no
 * plugin template hooks. The PHP pre_show_tab hook covers the normal form page.
 * This script covers AJAX loads of /Knowbase/KnowbaseItem/{id}/Full (for example
 * from the ITIL knowledge base search), where the tab hooks do not run.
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
        if (!article || article.querySelector('[' + ATTR + ']') || article.querySelector('.plugin-knowledgeautonumber')) {
            return;
        }

        var id = article.getAttribute('data-glpi-kb-item-id');
        if (!id) {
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
            if (article.querySelector('[' + ATTR + ']') || article.querySelector('.plugin-knowledgeautonumber')) {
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
