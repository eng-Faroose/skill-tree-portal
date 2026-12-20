// Owner: Mohammad Ahmed (branch: student-pages)

/*
 * skilltree.js
 * -----------------------------------------------------------------------------
 * Makes skilltree.php interactive. has 2 jobs:
 *
 *   1. DRAW ARROWS. An SVG layer is placed behind the HTML nodes. It draws
 *        - semester root  -> each course header   (down, across, down)
 *        - course header  -> its first-row skills
 *        - prerequisite   -> dependent skill      (a skill with two
 *                                                  prerequisites gets two arrows)
 *      All lines use right-angle "elbows", never diagonals.
 *
 *   2. SELECTION. Clicking a node shows that skill in the details panel,
 *      highlights its prerequisites and arrows, and remembers it in the URL
 *      (?skill=ID). Without JavaScript the nodes are plain links to lesson.php.
 *
 * It only reads the markup written by skilltree.php:
 *   #st-tree, #st-root, .st-course__head, a.st-node[data-skill-id][data-prereqs],
 *   #st-details, #st-details-empty, .st-detail[data-skill-id]
 */

(function () {
    'use strict';

    var tree = document.getElementById('st-tree');
    if (!tree) {
        return; // not on the tree page (or the semester has no courses)
    }

    var SVG_NS = 'http://www.w3.org/2000/svg';
    var root = document.getElementById('st-root');
    var detailsPanel = document.getElementById('st-details');
    var emptyMessage = document.getElementById('st-details-empty');
    var nodes = Array.prototype.slice.call(tree.querySelectorAll('.st-node'));
    var selectedId = 0;
    var svg = null;
    var drawQueued = false;

    /* ------------------------------------------------------------------ */
    /* Small helpers                                                       */
    /* ------------------------------------------------------------------ */

    /** Position of an element relative to the tree box (so SVG and HTML line up). */
    function box(el) {
        var r = el.getBoundingClientRect();
        var t = tree.getBoundingClientRect();
        return {
            l: r.left - t.left, r: r.right - t.left,
            t: r.top - t.top,   b: r.bottom - t.top,
            cx: (r.left + r.right) / 2 - t.left,
            w: r.width
        };
    }

    function nodeById(id) {
        return tree.querySelector('.st-node[data-skill-id="' + id + '"]');
    }

    /** "3,5" -> [3, 5] */
    function prereqIds(node) {
        var raw = node.getAttribute('data-prereqs') || '';
        return raw === '' ? [] : raw.split(',').map(Number);
    }

    function svgEl(name, attrs) {
        var el = document.createElementNS(SVG_NS, name);
        Object.keys(attrs || {}).forEach(function (key) { el.setAttribute(key, attrs[key]); });
        return el;
    }

    /* ------------------------------------------------------------------ */
    /* 1. Arrows                                                           */
    /* ------------------------------------------------------------------ */

    /**
     * Build the list of arrows as {from, to, kind, fromId, toId}.
     * "from" and "to" are HTML elements.
     */
    function collectEdges() {
        var edges = [];

        // Prerequisite -> dependent skill
        nodes.forEach(function (node) {
            var toId = Number(node.getAttribute('data-skill-id'));
            prereqIds(node).forEach(function (fromId) {
                var parent = nodeById(fromId);
                if (parent) {
                    edges.push({ from: parent, to: node, kind: 'skill', fromId: fromId, toId: toId });
                }
            });
        });

        // Course header -> skills with no prerequisites (the first row)
        tree.querySelectorAll('.st-course').forEach(function (course) {
            var head = course.querySelector('.st-course__head');
            course.querySelectorAll('.st-node').forEach(function (node) {
                if (prereqIds(node).length === 0) {
                    edges.push({ from: head, to: node, kind: 'head', fromId: 0, toId: Number(node.getAttribute('data-skill-id')) });
                }
            });
        });

        return edges;
    }

    /**
     * When several arrows leave (or enter) the same element, spread them along
     * its edge so they do not sit on top of each other. Ordering by the other
     * end's x-position keeps the lines from crossing needlessly.
     * Returns a Map: edge -> {x1, x2}.
     */
    function spreadPoints(edges) {
        var points = new Map();
        var outgoing = new Map();
        var incoming = new Map();

        edges.forEach(function (edge) {
            if (!outgoing.has(edge.from)) { outgoing.set(edge.from, []); }
            if (!incoming.has(edge.to)) { incoming.set(edge.to, []); }
            outgoing.get(edge.from).push(edge);
            incoming.get(edge.to).push(edge);
            points.set(edge, { x1: 0, x2: 0 });
        });

        outgoing.forEach(function (list, el) {
            var b = box(el);
            list.sort(function (a, c) { return box(a.to).cx - box(c.to).cx; });
            list.forEach(function (edge, i) { points.get(edge).x1 = b.l + b.w * (i + 1) / (list.length + 1); });
        });

        incoming.forEach(function (list, el) {
            var b = box(el);
            list.sort(function (a, c) { return box(a.from).cx - box(c.from).cx; });
            list.forEach(function (edge, i) { points.get(edge).x2 = b.l + b.w * (i + 1) / (list.length + 1); });
        });

        return points;
    }

    /** Right-angle path: down, across, down (or one straight line). */
    function elbow(x1, y1, x2, y2, midY) {
        if (Math.abs(x1 - x2) < 1) {
            return 'M' + x1 + ' ' + y1 + ' V' + y2;
        }
        return 'M' + x1 + ' ' + y1 + ' V' + midY + ' H' + x2 + ' V' + y2;
    }

    function addPath(d, className, data) {
        var path = svgEl('path', { d: d, 'class': 'st-edge ' + className, 'marker-end': 'url(#st-arrow)' });
        Object.keys(data || {}).forEach(function (key) { path.setAttribute('data-' + key, data[key]); });
        svg.appendChild(path);
    }

    /** Remove the old drawing and draw everything again from the current layout. */
    function draw() {
        drawQueued = false;

        if (svg) { svg.remove(); }
        svg = svgEl('svg', { 'class': 'st-svg', 'aria-hidden': 'true', width: tree.clientWidth, height: tree.clientHeight });

        // Arrowhead (a small filled triangle)
        var defs = svgEl('defs');
        var marker = svgEl('marker', {
            id: 'st-arrow', markerWidth: 8, markerHeight: 8, refX: 7, refY: 4,
            orient: 'auto', markerUnits: 'userSpaceOnUse'
        });
        marker.appendChild(svgEl('path', { d: 'M0 0 L8 4 L0 8 z', 'class': 'st-arrowhead' }));
        defs.appendChild(marker);
        svg.appendChild(defs);

        var edges = collectEdges();
        var points = spreadPoints(edges);

        // Skill arrows and course-header arrows
        edges.forEach(function (edge) {
            var a = box(edge.from);
            var b = box(edge.to);
            if (a.b >= b.t - 2) { return; } // not above it (should not happen), skip
            var p = points.get(edge);
            var midY = b.t - Math.min(16, (b.t - a.b) / 2);
            addPath(elbow(p.x1, a.b, p.x2, b.t, midY), 'st-edge--' + edge.kind, { from: edge.fromId, to: edge.toId });
        });

        // Semester root -> course headers (skipped on a phone: single column)
        drawRootConnectors();

        tree.insertBefore(svg, tree.firstChild);
        tree.classList.add('st-has-svg');
        applyHighlight();
    }

    function drawRootConnectors() {
        if (!root) { return; }
        var heads = Array.prototype.slice.call(tree.querySelectorAll('.st-course__head')).map(function (el) {
            return { el: el, box: box(el) };
        });
        if (heads.length === 0) { return; }

        // Only connect the first row of courses (the row nearest the root).
        var topY = Math.min.apply(null, heads.map(function (h) { return h.box.t; }));
        var firstRow = heads.filter(function (h) { return Math.abs(h.box.t - topY) < 2; });

        // One column of courses (phones): the root already sits above them, no bus needed.
        var lefts = firstRow.map(function (h) { return Math.round(h.box.l); });
        if (firstRow.length < 2 || lefts.every(function (l) { return l === lefts[0]; })) {
            return;
        }

        var rb = box(root);
        var midY = rb.b + (topY - rb.b) / 2;
        firstRow.sort(function (a, b) { return a.box.cx - b.box.cx; });

        firstRow.forEach(function (h, i) {
            var x1 = rb.l + rb.w * (i + 1) / (firstRow.length + 1);
            addPath(elbow(x1, rb.b, h.box.cx, h.box.t, midY), 'st-edge--root', {});
        });
    }

    /** Ask for ONE redraw on the next animation frame (many triggers, one draw). */
    function queueDraw() {
        if (!drawQueued) {
            drawQueued = true;
            window.requestAnimationFrame(draw);
        }
    }

    /* ------------------------------------------------------------------ */
    /* 2. Selection and the details panel                                  */
    /* ------------------------------------------------------------------ */

    /** Colour the selected node, its prerequisites and the arrows between them. */
    function applyHighlight() {
        nodes.forEach(function (node) {
            var id = Number(node.getAttribute('data-skill-id'));
            node.classList.toggle('is-selected', id === selectedId);
            if (id === selectedId) {
                node.setAttribute('aria-current', 'true');
            } else {
                node.removeAttribute('aria-current');
            }
            node.classList.remove('is-prereq');
        });

        if (selectedId) {
            var selectedNode = nodeById(selectedId);
            if (selectedNode) {
                prereqIds(selectedNode).forEach(function (id) {
                    var p = nodeById(id);
                    if (p) { p.classList.add('is-prereq'); }
                });
            }
        }

        if (svg) {
            svg.classList.toggle('has-selection', selectedId !== 0);
            svg.querySelectorAll('.st-edge--skill').forEach(function (path) {
                var related = Number(path.getAttribute('data-from')) === selectedId ||
                              Number(path.getAttribute('data-to')) === selectedId;
                path.classList.toggle('is-active', selectedId !== 0 && related);
            });
        }
    }

    /** Show one skill in the panel (id 0 = nothing selected). */
    function selectSkill(id, options) {
        options = options || {};
        selectedId = id;

        detailsPanel.querySelectorAll('.st-detail').forEach(function (article) {
            article.hidden = Number(article.getAttribute('data-skill-id')) !== id;
        });
        if (emptyMessage) { emptyMessage.hidden = id !== 0; }

        applyHighlight();
        rememberInUrl(id);

        // When the panel sits below the tree (tablet / phone), bring it into view.
        if (id !== 0 && options.scroll) {
            var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            detailsPanel.scrollIntoView({ behavior: reduce ? 'auto' : 'smooth', block: 'start' });
        }
    }

    /** Keep ?skill=ID in the address bar (no page reload, no new history entry). */
    function rememberInUrl(id) {
        if (!window.history || !window.history.replaceState) { return; }
        var url = new URL(window.location.href);
        if (id) { url.searchParams.set('skill', id); } else { url.searchParams.delete('skill'); }
        window.history.replaceState(null, '', url.toString());
    }

    nodes.forEach(function (node) {
        var id = Number(node.getAttribute('data-skill-id'));

        node.addEventListener('click', function (event) {
            // Let "open in new tab" shortcuts behave like a normal link.
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.button !== 0) { return; }
            event.preventDefault();
            selectSkill(id, { scroll: true });
        });

        // Links do not react to the space bar, so add it for keyboard users.
        node.addEventListener('keydown', function (event) {
            if (event.key === ' ') {
                event.preventDefault();
                selectSkill(id, { scroll: true });
            }
        });
    });

    // Escape clears the selection.
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && selectedId !== 0) { selectSkill(0); }
    });

    // Changing the semester in the dropdown reloads the page straight away.
    var semesterSelect = document.getElementById('semester_id');
    if (semesterSelect && semesterSelect.form) {
        semesterSelect.addEventListener('change', function () { semesterSelect.form.submit(); });
    }

    /* ------------------------------------------------------------------ */
    /* Start                                                               */
    /* ------------------------------------------------------------------ */

    // Preselect ?skill=ID (the server only passes ids that exist in this tree).
    var preselected = Number(tree.getAttribute('data-selected')) || 0;
    if (preselected) { selectSkill(preselected); }

    draw();

    // Layout changes size the nodes, so draw again whenever it may have moved.
    if ('ResizeObserver' in window) {
        new ResizeObserver(queueDraw).observe(tree);
    }
    window.addEventListener('resize', queueDraw);
    window.addEventListener('load', queueDraw);
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(queueDraw); }
})();