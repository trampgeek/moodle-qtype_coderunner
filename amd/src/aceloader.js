// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Load the Ace editor once per page, and say when it is ready.
 *
 * **Why this exists.** Ace is not an AMD module and never has been: the
 * published build installs `window.ace` and brings its own module loader, and
 * `define.amd` appears nowhere in it. So it cannot be a dependency of the UI
 * plugins that need it, and until now it was requested with
 * `$PAGE->requires->js()` -- a plain script tag in the footer with no
 * completion signal -- while each UI plugin polled `window.ace` for three
 * seconds and gave up.
 *
 * Three seconds is a guess made on a developer machine, and a loaded server
 * falls outside it: on one CI row every code field on the prototype editor
 * fell back to a raw textarea at once, with Ace arriving moments later. The
 * script element knows when it has loaded, so this asks it instead.
 *
 * **The deadline here is a backstop, not the mechanism.** Arrival is detected
 * by `onload`, and failure by `onerror`; neither fires if the server accepts
 * the request and then answers nothing, which has been reported from the field
 * and is the one case a timeout is still needed for. It is therefore generous
 * -- long enough never to fire on a page that is merely slow, short enough to
 * tell the student something before they give up.
 *
 * @module     qtype_coderunner/aceloader
 * @copyright  2026 Richard Lobb, The University of Canterbury
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * How long to wait before deciding Ace is never coming. Only a hung request
 * reaches this: a load or an error resolves the promise at once.
 * @type {number}
 */
const DEADLINE_MS = 25000;

/**
 * The one load in flight or completed on this page, shared by every editor.
 * @type {Promise|null}
 */
let acePromise = null;

/**
 * The URL to load Ace from.
 *
 * **Through `lib/javascript.php` with the revision**, exactly as
 * `$PAGE->requires->js()` serves it, and not for the sake of imitation: Ace
 * works out where its own modules live from `document.currentScript.src`, so
 * this URL decides where `mode-python.js` and the rest are fetched from. Served
 * this way they carry the revision too, and an Ace upgrade invalidates them;
 * loaded from the raw directory they would be cached by a URL that never
 * changes, and a site would go on using the modes of the previous release.
 *
 * @returns {string} the URL.
 */
const aceUrl = () => {
    const cfg = window.M.cfg;
    return `${cfg.wwwroot}/lib/javascript.php/${cfg.jsrev}/question/type/coderunner/ace/ace.js`;
};

/**
 * Load Ace, or hand back the load already in progress or done.
 *
 * Resolves with `window.ace`. Rejects, with a reason, if the script cannot be
 * fetched, if it arrives but leaves no `window.ace` -- a truncated file, or a
 * proxy answering 200 with an error page, which an `onload` alone would
 * mistake for success -- or if nothing at all happens before the deadline.
 *
 * **An Ace already on the page is taken as it stands.** Older releases of
 * `filter_ace_inline` ask the question type's `load_ace()` to put one there,
 * and a page can carry both routes at once. Loading the script twice would run
 * it twice and replace `window.ace` underneath editors holding references to
 * the first copy.
 *
 * @returns {Promise} resolving to the Ace global.
 */
export const loadAce = () => {
    if (window.ace) {
        return Promise.resolve(window.ace);
    }
    if (acePromise) {
        return acePromise;
    }

    acePromise = new Promise((resolve, reject) => {
        // A script tag for Ace that somebody else has already put on the page,
        // and which has not run yet: older releases of filter_ace_inline ask
        // the question type's load_ace() for one, so a page carrying both
        // filtered content and a CodeRunner question has it before this
        // module is reached. Waiting on that tag is what keeps ace.js from
        // being executed twice, which would replace `window.ace` underneath
        // any editor already built from the first copy.
        const existing = document.querySelector(
            'script[src*="/question/type/coderunner/ace/ace.js"]'
        );
        const script = existing || document.createElement('script');
        const deadline = setTimeout(
            () => reject(new Error(`Ace did not load within ${DEADLINE_MS} ms: ${script.src}`)),
            DEADLINE_MS
        );

        script.addEventListener('load', () => {
            clearTimeout(deadline);
            if (window.ace) {
                resolve(window.ace);
            } else {
                reject(new Error(`Ace loaded but defined no editor: ${script.src}`));
            }
        });
        script.addEventListener('error', () => {
            clearTimeout(deadline);
            reject(new Error(`Ace could not be loaded: ${script.src}`));
        });

        if (!existing) {
            script.src = aceUrl();
            document.head.appendChild(script);
        }
    });

    // A failed load must not be remembered as the answer for the rest of the
    // page: a second editor asking later should get its own attempt rather
    // than the first one's rejection.
    acePromise.catch(() => {
        acePromise = null;
    });

    return acePromise;
};

/**
 * Load one of Ace's own extensions, by its Ace module name.
 *
 * `ace.config.loadModule()` fetches it from the base path Ace worked out for
 * itself, which is how modes have always been loaded. The extensions this
 * plugin uses -- `ace/ext/language_tools` and `ace/ext/modelist` -- were page
 * scripts of their own until now, which is a second race of the same kind as
 * the first and the one `filter_ace_inline` polls around.
 *
 * @param {string} name the Ace module name, e.g. 'ace/ext/modelist'.
 * @returns {Promise} resolving to the module.
 */
export const loadAceModule = (name) => {
    return loadAce().then((ace) => new Promise((resolve, reject) => {
        const loaded = ace.require(name);
        if (loaded) {
            resolve(loaded);
            return;
        }
        ace.config.loadModule(name, (module) => {
            if (module) {
                resolve(module);
            } else {
                reject(new Error(`Ace could not load its own module ${name}`));
            }
        });
    }));
};
