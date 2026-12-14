# Replacing the Ace bootstrap

Richard Lobb and Claude · 15 December 2026 · **built the same day; see *What was built* at the end**

A design note for whoever implements this. It records why the present Ace loading is replaced
rather than patched, what the replacement is, what it must not disturb, and how to get back if it
goes wrong.

## The two faults

**1. Nothing tells us when Ace has arrived, so we guess for three seconds.**
`qtype_coderunner_util::load_ace()` adds four plain `<script>` tags through
`$PAGE->requires->js()` — `ace.js`, `ext-language_tools`, `ext-modelist`, `ext-static_highlight` —
which land in the footer with no completion signal of any kind. `ui_ace.js`'s `ready()` then polls
`window.ace` every 50 ms and **rejects after 3000 ms**, whereupon the wrapper hides the editor,
reveals the raw textarea and adds `uiloadfailed`.

That budget is a guess made on a developer machine, and CI falls outside it. In run `49189267482`
of 14 December the MOODLE_503_STABLE row failed three scenarios across three different features,
all at `I set the ace field "template"`. The faildump shows the cause: on that page load **all
seven Ace fields** — `template`, `resultcolumns`, `templateparams`, `uiparameters`,
`sandboxparams`, `globalextra`, `prototypeextra` — carried `uiloadfailed` and the message *"Ace
editor not ready. Perhaps reload page? Falling back to raw text area."* The page had fallen back to
textareas before Behat looked at it. The same three scenarios failed the same way two days earlier,
so it is reproducible, not flaky, and it is specific to the row whose core JS queue is already
known to misbehave (see the `PHP_CLI_SERVER_WORKERS` comment in `ci.yml`).

The Behat step reports *"No Ace editor appeared for the field 'x'"*, which named Ace and cost two
runs' worth of suspicion of the built-in-split scenarios before the faildump was read.

**2. Ace sometimes builds the editor and renders no text, and `filter_ace_inline` works around
it.** Rare, never reproducible on demand, not tied to browser or CPU; the one student laptop that
failed consistently started working the moment developer tools were opened. It has the flavour of a
race inside Ace. The filter therefore refuses to hide the `<pre>` until it can see real rendered
lines: `waitForAceRender()` counts `div.ace_line` elements, is satisfied by three of them, re-pokes
`editor.resize(true)` on each 50 ms poll in case font metrics were still pending, and gives up
after 2 s — leaving the plain `<pre>` visible rather than an empty editor.

**That fallback is not negotiable and is not what this plan changes.** It guards a different
failure — Ace loaded and running, but not painting — from the one below, which is Ace not being
there at all. Any new bootstrap must leave it in place and working, and the implementer should
assume it will be needed again.

## What Ace is actually like now

- We vendor **1.4.13**, last updated **18 January 2022**. Upstream `ace-builds` is at **1.45.2**.
- The distribution shape has not changed in those five years: the published entry point is still
  `src-noconflict/ace.js`, a plain script that installs `window.ace` and brings its own module
  loader. `define.amd` appears nowhere in it, and the package advertises no ESM entry. **So
  "make Ace an AMD module" is still not available**, and the original judgement that led to
  polling has not expired.
- **Its own loader is already doing the work, though.** Ace finds its own directory from
  `document.currentScript` and lazy-loads from there: that is how `session.setMode('ace/mode/python')`
  works today, with 252 files shipped and four preloaded. `config.set('basePath')`,
  `config.loadModule()` and `ace.require()` all exist in the build we already ship.
- **`ext-static_highlight` is referenced by nothing** outside `load_ace()` itself — a dead download
  on every page carrying a code field.

So the problem was never Ace's module system. It is that we load the script and then guess.

## The plan

**Replace, don't run side by side** (the author's decision of 15 December, revising an earlier
preference for a parallel `ui_acenew` to trial for some months). Two Ace builds cannot share a
page: both own `window.ace`, and a quiz page can easily carry one question on each UI. A parallel
trial would therefore have had to share a single build, which is most of the risk anyway.

**Upgrade the vendored Ace to 1.45.2 in the same change.** Five years of fixes are more likely to
help a loading race than to introduce one, and CodeRunner 6 is still months from general release,
which is the right moment to take it.

### The bootstrap

1. The UI plugin injects `ace.js` itself and resolves on the script element's `onload`, rejecting
   on `onerror`, with **one module-level promise shared by every editor on the page**. No polling,
   no timeout, and a failure carries a cause instead of a guess.
2. `ext-language_tools` and `ext-modelist` stop being page scripts: after Ace is up,
   `ace.config.loadModule()` fetches them from the base path Ace already knows, exactly as it
   fetches modes. That also removes the second race — the one `filter_ace_inline` polls around in
   `getKnownLanguages()`, having inherited this problem by calling our `load_ace()`.
3. `ext-static_highlight` is dropped — from the **new** path only; see below.

**The new loader must find Ace already there and say so.** While `load_ace()` goes on injecting
`ace.js` for old filters, a page can carry both routes at once: a CodeRunner question using the new
plugin and inline code served by an old filter. Loading `ace.js` twice would execute it twice and
replace `window.ace` under editors already holding references to the first copy. So the shared
promise resolves immediately when `window.ace` is already present, and the script is injected only
when it is not — which is the natural implementation in any case, and is what makes the two routes
safe on one page.

### When Ace never arrives

**The existing fallback is not in `ui_ace` and so survives by construction.** It lives in the
wrapper's `.catch` (`userinterfacewrapper.js:618`): whatever rejects `ready()`, the wrapper hides
itself, reveals the textarea, adds `uiloadfailed` and inserts the plugin's own message. Two further
properties, both verified rather than assumed, make an event-driven loader safe where a reader
might fear otherwise:

- The textarea is hidden **only after `ready()` resolves** (`userinterfacewrapper.js:574`), so
  during any wait, however long, the student has a working plain textarea in front of them.
- `ui_ace` reads `textarea.value` **inside `ready()`** (`ui_ace.js:124`), not at construction, so an
  editor that arrives late is seeded with whatever has been typed meanwhile. Nothing is lost.

So three of the four failures get better, and one needs care:

| Failure | Today | New design |
| --- | --- | --- |
| Slow to arrive | False failure at 3 s, though Ace was coming | Resolves when it arrives |
| Never delivered (404, 500, reset) | 3 s, then fallback | `onerror`: immediate fallback, with the cause |
| Delivered but broken (truncated, proxy error page) | 3 s, then fallback | `onload` with no `window.ace`: immediate fallback |
| **Request hangs, no response** | 3 s, then fallback | **Neither event fires** |

**Hence the loader keeps a deadline, but its job changes.** Today's three seconds is both the
detector and the give-up point, which is why it is too short to be safe. Events take the detecting
away, leaving a pure backstop for the hang — the under-configured server that accepts the
connection and answers nothing, which has been reported from the field. It should be generous: long
enough never to fire on a merely slow page, short enough to explain itself before a student gives
up. **20 to 30 seconds**, against today's 3, and exceeding it is then a real fault rather than a
routine event.

The loader must therefore treat all three of these as failure: `onerror`, a deadline passing, and
`onload` that leaves `window.ace` undefined. The third is easy to miss and is what a naive
event-driven rewrite gets wrong, resolving happily and then throwing inside `ace.edit()`.

### What it touches

| Consumer | Why it is affected |
| --- | --- |
| `ui_ace.js` | The plugin being rewritten |
| `ui_ace_gapfiller.js` | Uses `window.ace` directly |
| `ui_scratchpad.js` | Nests `newUiWrapper('ace', …)`, so it inherits whatever `ui_ace` does |
| `ui_html.js` | Can embed a CodeRunner UI, including Ace |
| `filter_ace_inline` | Calls `qtype_coderunner_util::load_ace()` and then polls for `ext-modelist` |
| `renderer.php`, `settings_form::require_ace()`, `util::load_uiplugin_js()` | The PHP entry points |

**`load_ace()` is left exactly as it is, and `filter_ace_inline` is the only reason.** That plugin
calls `qtype_coderunner_util::load_ace()` directly (`text_filter.php:67`), is released separately,
and is installed on sites that upgrade the two plugins independently. Those installed copies depend
on what the method *does* — including the `ext-modelist` load that the filter's
`getKnownLanguages()` polls for — so it cannot become a no-op, and nothing short of loading the
scripts as it does today would support them.

**That is why the preload trimming happens in the new path only.** `load_ace()` keeps all four
scripts, `ext-static_highlight` included: its job from now on is backwards compatibility, and an
older filter release than the one in this tree may use what the current one does not. Nothing is
risked by leaving it alone, and the saving was never on pages it still serves.

The manager is **not** a constraint here, contrary to a first reading of decision 22. It calls
`settings_form::require_ace()` (`edit.php:477`), which is a class of the *question type*, and that
method calls `load_ace()` behind it. Both live in this repository and ship together, so a rename
would be made in the same commit. `settings_form_test::test_requiring_ace_registers_the_question_types_wrapper()`
asserts the method exists, but a test is a tripwire recording an undeclarable coupling, not an
obstacle: it would simply be updated.

The Ace API surface in use, which is what a version jump can break: `ace.edit`, `ace.require`,
`editor.on`, `setTheme`/`getTheme`, `setOptions`, `setReadOnly`, `resize`, `destroy`, `focus`,
`isFocused`, `moveCursorTo`, `navigateFileEnd`, `getSession`, `session.setMode`, `setValue`,
`insert`, `remove`, `getLine`, `addMarker`/`removeMarker`, `renderer.on`, and the `modelist` and
`language_tools` extensions.

### Keeping the old plugin, disabled

UI plugins are discovered by filename: `ui_plugins.php` scans `amd/src` and treats every
`ui_*.js` as a selectable plugin. So the old implementation is kept at **`amd/src/legacy/ui_ace.js`**
— still built by grunt, invisible to the selector, and restored by moving one file back. That is
the rollback for the *plugin*.

The rollback for the *Ace build* is a git checkout of the `ace/` directory at the current commit.
It is not as cheap as a file move, and the author has accepted that: 1.45.2 goes into `ace/` in
place so no path changes anywhere.

## How we will know it worked

- **CI's 5.3 row.** It is the one that currently fails, and it fails reproducibly, so it is the
  test. The three scenarios are in `prototype_builtin_split.feature` (two) and the answer-changed
  feature; all three must pass without reruns.
- **The offline render harness** before paying for a CI cycle: drive the prototype editor and the
  question form headlessly and assert that every code field has an attached editor, not a textarea
  wearing `uiloadfailed`.
- **`filter_ace_inline`'s demo page**, which is where the render race shows up in practice.
- The Behat step should also be made to **fail fast and honestly**: if the textarea carries
  `uiloadfailed`, say so with the plugin's own message instead of spinning the full
  `get_extended_timeout()` and blaming Ace's absence.

## Open questions

1. **What does the next `filter_ace_inline` release do?** It needs Ace on pages with no CodeRunner
   question at all, so today's PHP call is the simplest thing that works and may stay. The
   alternative is importing the question type's loader module directly, which would give the filter
   the same promise — and its own render-check could then start from a known-good Ace rather than
   from a script tag of unknown status. That is the filter's decision, not this plan's, and only
   once it is taken and has reached sites can `load_ace()` be retired.
2. **Theme and mode names** across the version jump: themes are per-site configuration and mode
   names appear in question data (`acelang`), so the upgrade needs a check that every name in use
   still resolves.

## What was built, 15 December 2026

Taken in two commits so the version jump can be reverted on its own.

**1. The vendored Ace went from 1.4.13 to 1.45.2** (`4f24fc21`, 368 files). Three checks made it
safe to take wholesale rather than in stages:

- **Nothing was dropped.** 1.45.2 is a strict superset of what we shipped — 42 files added, none
  removed — so no mode or theme a question names in `acelang` can 404.
- **The local patch is now upstream.** `ace/mode-c_cpp.js` carried a 2021 change adding `int8_t`
  and friends to the C/C++ keyword list, which had survived the 2022 upgrade. 1.45.2 ships the same
  types, with the same spelling, so the patch retires rather than being carried.
- **Every private API we lean on still exists**: `$cursorLayer`, `$getStringScreenWidth` and
  `$padding` (used by `filter_ace_inline`), `$onChangeFrontMarker` and `$onChangeBackMarker` (the
  gapfiller's gap markers). Only `$blockScrolling` is gone, which has been a no-op since Ace 1.2.

**2. The bootstrap** (`amd/src/aceloader.js`, with `ui_ace` and `ui_ace_gapfiller` rewritten around
it). Both plugins carried the same three-second poll; both now share one promise per page.

**The question type stopped asking PHP for Ace.** `settings_form::require_ace()` and
`util::load_uiplugin_js()` no longer call `load_ace()`, because a page that both emits the script
tag and runs the loader would otherwise execute `ace.js` twice. `load_ace()` itself is untouched,
for the installed filters that call it.

**The loader adopts a script tag it finds rather than injecting a rival.** This turned out to be
the common case, not the corner one: `filter_ace_inline` sets up on nearly every page with filtered
text, including the question form and the dashboard, so the tag is usually already there. Measured
on the question edit form: one tag in the DOM, one network request, eleven editors.

**Verified by driving the real pages**, since none of this is reachable from PHPUnit:

| Surface | Result |
| --- | --- |
| Prototype editor (`edit.php?id=51`) | Ace 1.45.2, 7 editors, 113 rendered lines, 0 `uiloadfailed`, no exceptions |
| Question edit form | 11 editors, 1 Ace tag, 1 Ace request |
| Gapfiller question preview | markers intact: 2 backgrounds, 2 outlines |
| `filter_ace_inline` demo page | 15 editors, 94 rendered lines, 15 `<pre>` correctly hidden |
| Loader, injection path | forced by deleting `window.ace` and its tag: loaded in 8 ms, `modelist` resolved 198 modes |

**And the Behat step no longer lies.** `wait_for_ace_editor()` checks for a `uiloadfailed` textarea
each time round and fails at once with the plugin's own message, instead of spending the full
timeout and reporting *No Ace editor appeared* — the message that sent two CI investigations after
the wrong thing.

### Still to do

- The 5.3 CI row is the test that matters, and has not run yet.
- `filter_ace_inline` is untouched and still polls for `ext-modelist` after calling `load_ace()`.
  It works, but it is the remaining copy of the old pattern; open question 1 above is its decision.
