# Code checks and milestones

Richard Lobb · 2 November 2026

A companion to `coderunner6-design.md` and `coderunner6-implementation-notes.md`. It does three things:

1. Resolves every item the implementation notes marked *to check*, against the Moodle core code in a 5.2.1 checkout, and records what the code actually does.
2. Lists corrections to the design doc and the notes that came out of that reading.
3. Proposes a milestone sequence for 6.0, says where each piece should live, and records the decisions taken so far (section 6).

## Status, 12 November 2026

Built and verified on the development site. Everything below is **committed and pushed**: the question type on its `Version6` branch of `github.com/trampgeek/moodle-qtype_coderunner`, and the manager as its own public repository, `github.com/trampgeek/moodle-local_coderunner_manager`. Pushed on 12 November so that a test server has a source to pull from; before that neither was pushed anywhere.

**Where the work stands.** M0 to M4a and M6 are complete. M7 is complete through its fourth increment — the control inventory, the save path, the picker and the form itself — and has had seven rounds of review by its author, each recorded under that milestone. The prototype editor has now been used by an author too, and the four faults that came out of that are recorded under M6 and in M7's fourth round, since one of them was in the shared component and showed on both forms. **Increment 6 (Behat) is done**: the last run in the CI runner's workspace, build `749129` of 22 November, is 116 scenarios across three parallel processes with 115 passed, 1 skipped and **none failing**. What remains of M7 is the part of its share of the removal inventory that turns out to belong with `update_question_types()`; see *What the fallbacks are really waiting for*, below. Increment 5 is otherwise done: ***Make prototype from this question*** and the **legacy prototype-question banner** are both built.

**M5 has met its exit criteria as of 28 November.** All seven restore scenarios have a test, the two that must assert on the identity hash rather than on the restore completing do so, and the last divergence from design section 9 -- a question's prototype resolved through Moodle's id mapping rather than by uuid during the walk -- is closed. What is left of it is recorded under the milestone and is deliberate or the author's: one uncovered cross-site name collision, and what the prototype library's import preview should show. **The prototype-import collision dialogue was built on 29 November**, with an
exportable built-in, the support-file comparison and a *Reinstall built-in types* action -- the
whole of piece 6 of the library export/import strand, which is where it is recorded, along with
the one rule in it that is mine rather than the author's, **which the author ruled on on 8 December: option 3 stands** (see piece 6). **So what remains
of 6.0 is M8 and M9.** M7's removal-inventory tail -- `update_question_types()`
and the test helpers that needed it -- was done on 28 November, and with it the no-chain fallbacks
and M7's one reserved decision; see M8's removal inventory. What is left of M8 is two scripts and
the documentation. This paragraph is the one a reader trusts first; if it disagrees with a dated entry below, the entry is right and this should be corrected.

**Done, 13 November: no question is loaded without a chain.** The milestone's own correction said the no-chain fallbacks in `question.php` were not unreachable, because `resolve_inherited_fields()` returned early with `chainlayers` left null whenever `prototypeid` was empty. It no longer returns early: `record_own_chain_only()` records a chain of the question's own single layer for each of the three cases that resolve nothing — a legacy prototype question, which inherits nothing by definition; a question with no prototype id; and one whose stored chain cannot be resolved. `get_question_options()` does the same for a legacy prototype question, which it never passed to the resolver at all. All three then render from their own layer, which is what the CodeRunner 5 fallback computed for them anyway, by way of a five-table lookup. Five tests.

One of the five is about the `export_process` flag rather than about display, and it is the identity hash it protects, not the export format. Neither `chainlayers` nor `supportfileareas` may be recorded while that flag is set, because `generate_question_identity_hash()` walks the options object with `array_walk_recursive` and discards the keys, so anything sitting on it is hashed. Moodle XML was never exposed — `export_to_xml()` writes `extra_question_fields()`, which are columns, so a property that is not one cannot reach the file — and nor is the hash, because `restore_dbops` builds each question from a raw `{question}` record and sets the flag *before* the options are loaded (`restore_dbops.class.php:727-730`). The test asserts that rather than assuming it, for the resolvable, the broken and the legacy-prototype cases together, since a hash that stops matching is silent.

Neither property is content. `chainlayers` is each layer's raw parameters with the layer labels, and `supportfileareas` is a list of contextid and itemid pairs naming prototype-version file areas in the manager's component, for merging the files a question **inherits**. A question's own support files are in its own `datafile` area and are exported by the file API as they always were; a prototype's belong to the prototype. What the exported *format* becomes in 6.0 is M5's, and undecided.

A null `templateparamslang` is deliberately recorded as the empty string rather than as the registry default. Empty means *none*, so the parameters are used verbatim; the default is `twig`, which would start rendering parameters that have never been rendered. The empty string is what CodeRunner 5 made of a null language for a question with nothing to inherit.

**Also 13 November: the usage report changed hands.** It is readable from wherever the viewer is standing rather than only by someone who holds the capability in the prototype's own scope, the library's dependant count links on every row, and the course name in the report leads to the questions of that course rather than to the course. That restores what the retired script gave and the manager lacked — the actual questions, named — and it lumps every course the viewer cannot manage into one anonymous row instead of one row each. Decision 31 records it, including what the lumped row still lets a reader infer. Six tests, in the manager's `usage_report_test.php`; its suite is now 139 / 595.

**What the fallbacks are really waiting for, which is not the form.** With the above, nothing in production reaches them: every loaded question has a chain, and the authoring form resolves through `resolve_settings_in_place()`. What is left is `tests/helper.php`, which builds its questions from the CodeRunner 5 prototype *questions* that `update_question_types()` installs, by calling `set_inherited_fields()` with the prototype row — so its questions carry a prototype object and no chain. Giving them one is not a matter of filling in `chainlayers`: `jobrunner` refuses to run a question that has neither a prototype id nor a prototype object, and a legacy prototype question's support files live in `qtype_coderunner/datafile` rather than in a prototype version's file area, so they cannot be named as a chain file area at all. The helper would need real prototypes in the manager — which is exactly what removing `update_question_types()` makes the manager's installer the only source of. So those rows of the removal inventory are one job, not two, and they want the same install-and-upgrade check. The table below is amended accordingly, and the comments in `question.php`, `question.php`'s docblocks and `jobrunner.php` now name the test helpers rather than the form.

**Done, 13 November: `get_all_prototypes()` and `scripts/prototypeusage.php` are retired**, with their management card and four language strings. The script listed a context's CodeRunner 5 prototype questions and the questions using them, matched by `coderunnertype`, which is not what a migrated site holds; and the management page already links to the manager's library, whose per-prototype *What depends on this* page is what M6 built in its place. What went with the script was the list of actual questions, which decision 31 has since rebuilt in the manager as `questions.php`. What went with it was also the script's **course-wide** shape -- every prototype of a course against its questions, in one table, reached without picking a prototype first. **Not wanted back: the author's ruling on 9 December is that the manager's library view covers it more than adequately and is much more usable than the old script.** So this is not an outstanding task, and the retirement cost nothing.

**Increment 2's deferred exit criterion is met**, on 12 November. A question was saved through the new form on `python3` — a prototype CodeRunner 5 also knows, through `BUILT_IN_PROTOTYPE_python3` — edited, and run. All 35 legacy columns the save path wrote match what the chain resolves to.

**The site-wide verifier run cannot settle that criterion on this database, and should not be asked to.** It reported 2857 of 6144 questions changed, and every large group traces to a prototype edited in the manager since the migration: 2444 on `sandbox` to `python3_scratchpad` v6, *Changed sandbox from explicit jobesandbox to DEFAULT*; 406 on `cputimelimitsecs,memlimitmb` to `python3` v3; 2 on `template` to `c_function` v3. That is the chain working, measured by a tool written for a freshly migrated database — the same trap recorded under M7's fourth round. The per-question check above is the interpretable form of the same question, and is what closed it.

**Increment 6 (Behat) was taken off hold on 14 November** and was the last thing in M7. The expectation that a large proportion of the feature files would fail was right: 24 of the 35 died at their first form-filling step, and it proved a milestone-sized job rather than a tail. **It is finished** -- green on 5.2 by 20 November, broken by the 5.3 upgrade, and green again since: build `749129` of 22 November is 115 passed, 1 skipped, none failing. The detail of how it got there is under M7 increment 6, below.

**This paragraph and the one above it were stale until 27 November**, still reporting the 15 November scores of *99 passing, 9 failing* while the entry under M7 increment 6 had been kept current all along. A reader who trusted the summary -- which is what a summary is for -- concluded the suite was still the outstanding long pole and said so to the author, who had spent a long time making it pass. The lesson is the obvious one: a progress headline that is only ever written once is worse than none, and the runner's own build directories (`$WORKSPACE/$BUILD_ID/pretty*.txt`) are the cheap check that settles it.

**The outstanding verifier item is narrower than it reads, and the whole-site run has already been done.** M3's exit criterion was verification reporting zero differences across every question on the development site, and it was met on 5 November on freshly migrated data. What M7 left outstanding is the half of increment 2's criterion that needed a form: does a question saved through the **new form's save path** resolve identically? That is one question, not twelve thousand. **Met on 12 November**, as the status paragraph above records: a question was saved through the new form on `python3`, and all 35 legacy columns the save path wrote match what the chain resolves to.

**Two pieces of M5 have been pulled forward**, because the risk did not keep in either case and both are triggered by restoring an old course. A pre-6.0 question is now **converted as it is restored** rather than left for the migration task: the half-converted state it was left in does not read as *unconverted* but as *overrides nothing*, so the question kept its prototype's penalty regime, answer box size and the rest instead of its own, silently. And `/options/overrides` is excluded from the identity hash. Left in, it stopped a pre-6.0 backup matching anything on a 6.0 site, which duplicates every question restored — the mechanism that grew one site's bank to 560,000 questions. See M5, and decision 17, which it supersedes in part.

**And the restore met a third fault, which was not in the restore.** On 12 November a large pre-6.0 course backup was restored and all 285 of its questions arrived with a null prototype id, presenting in the form as the alphabetically first prototype of their course, so the course read as though every question had changed type. The restore had done its part: `coderunnertype` was intact and the sweep had been queued. The sweep was dying. `qtype_coderunner` lives in the question type's `questiontype.php` rather than its `classes/` directory, so Moodle's class loader cannot find it and it exists only in a process where something required that file — a web request has by the time it reaches a question, and the restore requires it explicitly, but **cron does not**. So the install task threw *Class qtype_coderunner not found* on its first question, seven consecutive runs, backing off each time.

**No test could have caught it, and that shaped the fix.** Every test file touching the class requires `questiontype.php` at the top for its own sake, so by the time any test runs the class is loaded and the dependency is invisible. The guard is therefore structural: `plugin_structure_test` tokenises both plugins' production source and asserts that every file *using* the class also loads it. Tokenised rather than searched, because the docblocks discuss the class in the same `Class::method()` form a call takes and `namespace qtype_coderunner;` heads most of the question type's files. It found the same latent trap in two more places — `qtype_coderunner\v6\migration_verifier` and `qtype_coderunner\prototype_health` — each of which would have thrown in any process that had not already loaded the file.

The detail of what each milestone built follows.

- **M0** prototype health report — 6 checks, 16 tests. **Mode-aware since 12 November**: see *The health report had to learn which site it is on*, below.
- **M1** field registry and resolver — 37 tests.
- **M2** prototype storage, Site defaults, built-in installation, user-prototype snapshot, support files, read-only list page — 72 prototypes and 251 file records snapshotted from the live site.
- **M3** question schema and migration — 12,346 questions converted in 3.3 seconds, and **all 12,346 verified to resolve exactly as CodeRunner 5 resolves them**. 405 question versions left broken for want of a resolvable prototype, which matches the health report's own count.
- **M4** the run-time switch — **complete**, four increments.
- **M4a** the upgrade end to end — **complete**. A pre-6.0 clone of the development database upgrades, migrates on cron, and ends in a state identical to the live site, question for question.
- **M6** the prototype editor — **complete**, and now exercised by an author, which found four faults; see *First use by an author* under that milestone. Everything the milestone lists is built and tested except the pre-publish bulk test, which is deferred with its reason. The UI has had two rounds of review and will need more. The two new columns are carried through save, import, export, backup and restore (decisions 17 and 18); and the 39 settings are no longer properties of `qtype_coderunner_question`, being reached through `__get`, `__set` and `__isset` with a generated `@property-read` block and a test that it matches the registry. And `get_question_options()` now resolves a question's inherited fields from `prototypeid` and `overrides` through the manager's chain, with `set_inherited_fields()` off the run-time path entirely. What remains is the collected fields.
- **M1a has dissolved into M3.** Its "faithful reimplementation of `set_inherited_fields()`" is unnecessary while the CodeRunner 5 code is still present: the verifier calls `get_prototype()` and `set_inherited_fields()` directly, which cannot drift from the thing it is checking. What remained of M1a — the question converter and the verification script — is in M3.
- **The collected fields are now merged along the chain, which completes M4's four increments.** `get_question_options()` records each layer's template parameters with their language, each layer's UI parameters with the UI plugin in force at that point, and the file areas the support files merge from. The attempt path reads all three off the options object, so it touches no prototype table — decision 16, enforced by a test that counts database reads rather than by review.

**The qt_var scheme is one combined signature, not one pair per layer** (decision 20). `question_attempt_step_data.name` is `char(32)` and CodeRunner 5's `_prototype__template_params_json` is *exactly* 32 characters, so a per-layer suffix will not fit at all; per-layer keys would have to be keyed by version id and would still be tight. The signature covers each layer's raw parameters and language and the chain's layer labels, so inserting a prototype that contributes no parameters of its own still counts as a change. In-flight attempts upgrade themselves: their stored values do not match the new key, the lookup misses, and the next page load re-evaluates and stores under it — the ordinary "changed" path, needing no backfill, and deterministic because the seed is kept in `_mtrandseed`.

Two bugs were found and fixed in the writing rather than by a test:

- **`evaluate_template_params()` memoised on the language and seed alone.** Two layers of a chain commonly share a language and always share the seed, so with more than one layer the memo would hand one layer another layer's evaluated parameters. The key now includes the parameters.
- **The saved evaluation is per layer, not per question.** `templateparamsevald` is a column, so only the question has one; reading `$this->templateparamsevald` while evaluating a *prototype's* parameters would have applied the question's saved copy to the prototype's source. It is passed in per layer instead, and a prototype's parameters are evaluated live.

**`get_prototype()` is off the attempt path but not gone.** The authoring form and the test helpers build a question without `get_question_options()`, so they have no chain; both the parameter merge and the file merge fall back to the CodeRunner 5 two-layer arrangement when `chainlayers` is absent, and `evaluate_question_for_display()` loads a prototype only then. That is what removes the five-table lookup from every page load of every attempt, which was the point. The fallbacks go with the form, in M7. `template_params_json()` survives with a narrower meaning — the question's own parameters, excluding what it inherits — which is what the form actually wants it for.

**Decision 10 is not implemented.** The legacy path by which a template parameter can act as a UI parameter is still in place, because removing it needs the fail-noisily half as well, and bundling that here would have made this increment harder to verify.

**Development site state at that date**, which is transient and recorded only so a fresh session knows what it is looking at:

- Both plugins are committed. The question type's `Version6` branch carries M0 through M7's fifth increment; `public/local/coderunner_manager/` is a git repository of its own, so M2's output and everything since has a commit. Neither is pushed anywhere.
- **Adding a language string needs `php admin/cli/purge_caches.php`** before the new control renders as anything but `[[mystringname]]`. The CLI sits at the repository root, not under `public/`. It looks exactly like a missing-string bug in the code just written, and cost two false alarms in one session.
- **Building the AMD modules needs Node 22**: `nvm use 22` (v22.11.0 is installed), because Moodle 5.2 requires `>=22.11 <23` and the system default is 24, which grunt refuses. Run `npx grunt amd` **from the plugin directory**, not the Moodle root, or it stops on an unrelated eslint error in `public/local/o365`.
- `local_coderunner_manager` is installed and its tables are populated: 72 prototypes, 251 file records.
- `question_coderunner_options` has `prototypeid` and `overrides` added and filled for every row. Additive only; no pre-existing column was written. No question is in the half-converted state a pre-6.0 restore used to leave (`prototypeid` set, `overrides` null), so nothing on the site needs the sweep; and no pre-6.0 backup has been restored here yet.
- `qtype_coderunner` requires Moodle 5.0 and declares the manager as a dependency; `$plugin->version` is `2026110603` and `$plugin->release` is `6.0.0-dev`, set in M4a because `backup_release_compare()` orders backups by the release string.
- `default_penalty_regime` is gone from the settings page; its config row is unset by the install task.
- `tests/fixtures/test-sandbox-config.php` points `jobe_host` at `localhost:4000`; it previously named the unresolvable Docker host `jobe`, which is why the whole suite appeared to fail.
- Use `~/.config/composer/vendor/bin/phpcs --standard=moodle` (3.13.6 with `moodlehq/moodle-cs`). The `moodle-local_codechecker` copy bundles PHP_CodeSniffer 3.5.8, which reports named arguments as goto labels and carried a high-severity CVE.
- Thirty-odd lint errors across the new code are all `enum` and `readonly class` blind spots in moodle-cs that Moodle core also trips; none is actionable.

Suites, at 13 November: **366 tests / 2182 assertions** in `qtype_coderunner_testsuite` (19 skipped, all sandbox-dependent), **139 / 595** in `local_coderunner_manager_testsuite`. Both gained their day's work: the question type's five for the own-layer chain, the manager's six for the usage report. The manager's figure was 133 / 573 before those six, which is not what 12 November recorded for it — that was 124 / 541, and nothing between the two dates touched the plugin. At the end of M7's fifth increment they were 348 / 2104 and 123 / 539; the difference is exactly the thirteen tests added on 12 November — six for the version deleter, seven for the health report's modes — and the manager's structural check on class loading. After M4’s second increment they were 221 / 1395 and 59 / 337, which were the pre-M4 208 / 1370 and 58 / 333 plus exactly the new tests.

One new lint error, in `question.php`: the class comment was `/*` and is now `/**`, which it has to be for the `@property-read` block to mean anything to an IDE, and moodle-cs reports any docblock after a `require_once` as an inline one. Every test file in the plugin already trips the same sniff.

Line numbers are from Moodle 5.2.1 and will drift; the surrounding function names are the durable reference. Paths are relative to Moodle's `public/` directory **except** `admin/cli/`, which in Moodle 5.x sits at the repository root, outside the document root (`public/admin/cli` does not exist). That matters for the comparison script in milestone 1.

## 0a. The front page is a course whose own bank is also the site bank

**Two faults from one assumption, reported from coderunner.org.nz on 30 November and fixed the
same day.** The site had been upgraded to 6.0; the adhoc queue was empty, the courses all worked,
and **every question in the front page course reported *Missing or broken prototype***, in the
attempt and in the editor alike. The prototype manager showed no front page questions among
python3's dependants.

**The cause.** `qtype_coderunner::prototype_contexts()` adds the site's question bank
unconditionally, then adds every bank of the question's own course. For a question *in the front
page course* those are the same bank, so the context came back twice -- measured on the
development site as `[14, 14]`, against 13 distinct contexts for an ordinary course.

CodeRunner 5 never noticed, and that is the whole reason this survived into 6.0:
`get_prototype()` hands the list to a single SQL `IN` clause and keys the result by question id,
where a repeat costs nothing. `question_migrator::resolve_prototype()` walks the list in PHP
instead and appends each hit, so one prototype seen twice became `count($visible) === 2`, read as
*more than one of that name*, and the question was left with a null `prototypeid`. Every other
course sees the site bank once and resolved normally -- which is exactly the asymmetry reported.

Fixed at source, `array_values(array_unique($contextids))`, because three callers now expand that
list: the migration, M8's legacy-question cleanup script (where a duplicate inflates the
*still needed* count) and the old resolver.

**The second fault is why nobody saw it coming.** The author ran *Check every course* and got a
clean report. The front page **was** visited -- `bulk_tester::get_all_courses()` includes it --
but `prototype_health::analyse()` subtracted the site bank from the contexts it examines, on the
sound grounds that it holds the site course's questions rather than this course's. For the front
page that removed the only bank its questions are in, so the report examined **zero** questions
and printed nothing. A site whose every front page question was broken therefore got a clean bill
of health. The subtraction is now skipped when the course being reported on is the site course.

**And a third thing, about recovery.** A site already in this state does not repair itself on
upgrade. The sweep's pending set is `overrides IS NULL OR prototypeid IS NULL`, so re-running it
does fix these questions -- but `queue_migration_if_needed()`, which runs on every upgrade, asks
only whether some question has *no overrides document*. These have one: the migration converted
them and failed only to resolve the reference. That narrowness is deliberate and recorded under
`queue_migration()` -- it cannot tell a question waiting for its prototype from one that is simply
broken, of which a real site has hundreds -- so the re-sweep is queued by a one-off,
version-guarded step in the manager's `db/upgrade.php` instead.

**The lesson worth keeping.** Both faults are the same mistake: treating *the site bank* and
*this course's bank* as necessarily different things. They are, for every course but one. Anything
that enumerates banks per course wants a test with the course set to `SITEID`, and both fixes have
one -- the migration test creates the front page's **system-type** bank through
`question_bank_helper::get_default_open_instance_system_type(get_site(), true)`, which is the
ingredient that makes the duplicate appear and which a plain `create_module('qbank')` does not
give.

## 0b. A broken question has to be repairable through its form

**Reported from coderunner.org.nz on 30 November, straight after 0a.** Three of the questions the
re-sweep could not resolve asked for `python3_pylint_prog`, and the name was simply *wrong*: what
they wanted was the built-in `c_function`, by what route nobody knows. The author did the obvious
thing -- opened one, chose `c_function` in the picker, pressed *Save changes* -- and was refused
with *This question cannot be saved until the prototype it needs exists*. There was no way
forward: the prototype the banner asked him to install is one nobody wants on the site, and even
installed it would have been the wrong question type.

**The guard was right about the danger and wrong about the facts.** It refused *every* save of a
question whose `prototypeid` is null, because `set_legacy_columns()` writes `coderunnertype` from
the chosen prototype, so a save would overwrite the name of the type the question wants -- the
only record of it, and what the sweep resolves against. The stated reason was that "the picker
falls back to the first prototype of the course when it is handed nothing", so the form was
offering a choice the author had not made. That has not been true since *Choose...* was given a
group of its own in `scope_picker::menu_element()`: rendering question 40404 of the development
site, which asks for the absent `python3_cosc121`, gives a menu of 49 options with *Choose...*
selected and no prototype chosen.

So the refusal now asks whether the author has chosen anything. Nothing chosen is still refused,
and that is still the ordinary case -- an author who opened a broken question to read it and
pressed *Save changes*. **A chosen prototype is a different act and is allowed**, because an
author who picks a type in a menu that offered them nothing until they did has said what the
question should be, and taking that choice is the only repair there is. Both messages say so now:
the banner names the two ways out, and the refusal says that no replacement has been chosen.

**The lesson worth keeping.** A guard whose condition the author cannot clear is not a safeguard
but a dead end, and the message that states it should name the way out. This one asked for an
action -- install the missing prototype -- that was impossible in the case that actually occurred.

## 0c. A prototype that appears repairs the questions that were waiting for it

**Found by fixing 0b, and the thing that made the banner's advice false.** The banner told the
author to *(re)install the prototype*, and the author's objection was exact: installing it does
nothing, because the question has a null `prototypeid` and nothing re-resolves it. It was worse
than that. `question_migrator::resolve_prototype()` looked for a CodeRunner 5 prototype
**question** of the name and then for the prototype snapshotted from it -- and 6.0 has no way to
create a prototype question, since they went on 28 November. So the only way an author can
install a question type, which is to create a prototype in the manager, was invisible to
resolution. Every broken question on the development site was in exactly that state: five names
asked for, not one of them held by a prototype question visible from the asking question's course.

**Two changes, and the second is the author's.**

Resolution now falls back to *the manager's own* name rule when there is no prototype question to
go on: the prototype of that name in the question's own course, else at site scope, which
`prototype_repository::find_by_name_for_course()` is already documented as "the lookup the
question type uses when it has only a name to go on". A name is unique among one course's
prototypes and all site prototypes together, so that is at most one prototype and needs no
tie-break. **Another course's prototype of the name is not taken**: a question may be built on
one, but only because an author chose it, and the development site shows why -- two prototypes
named `robot_turtle`, in courses 6 and 27, with two broken questions asking for that name in
course 15, and nothing able to say which was meant. The fallback also catches a prototype
question the snapshot skipped, which means `prototypetype = 1`: an ancient release's built-in,
left in the bank for ever because nothing deletes it, resolving to a question and then to
nothing. coderunner.org.nz's `python3_pylint_prog` questions were candidates for that, the pylint
types having been built-ins in CodeRunner 2 before they moved to the sample file.

And **a prototype that takes a new name sweeps the questions waiting for it**, in
`prototype_repository::create()` and `rename()` by way of
`prototype_installer::sweep_for_new_name()`. The author's proposal, and better than the *Repair
broken questions* button it replaced: a prototype save is a rare operation, so it can afford to
ask whether anyone was waiting. Nothing happens unless some question actually names it, which is
the common case -- a new question type nobody has used -- and costs one existence check.
`question_migrator::resolve_waiting_for()` is `migrate()` restricted to that one name and to
versions with no prototype, which is what makes it safe inside a save: the work is bounded by how
many questions asked for the name, not by the size of the bank. Past `MAX_INLINE_SWEEP`
questions, which only a site in the middle of its first migration reaches, the adhoc task takes
over. Bulk creation -- `install_builtins()`, `snapshot_user_prototypes()` -- suppresses the
per-name sweep through `without_name_sweeps()`, because every question on such a site is waiting
and the task sweeps once at the end anyway. A course restore is deliberately not a caller: it is
bulk too, and asks for its own sweep through `queue_migration()`.

**The diagnosis is a script**, `local/coderunner_manager/cli/report_broken_questions.php`:
per name asked for, and within that per course, how many question versions are waiting and how
many of those are current, what holds the name and where, and which of the three answers applies.
It is deliberately unlinked from the management pages -- it answers a question an administrator
has to know enough to ask, and its output is a diagnosis rather than an action. On the development
site it shows the useful detail that of 21 waiting versions only **5 are current**: the rest are
superseded versions that nobody attempts, so the number of broken questions an author would meet
is much smaller than the number the sweep reports.

**What is still not automatic is a wrong name**, which was the case that started this: nine
questions asking for `python3_pylint_prog` that wanted `c_function`. The author's route is a shim
-- create a prototype of the silly name whose parent is the right one, which the sweep then
adopts for every question of that name -- followed by the reparenting tool of item 25 below to
move those questions onto the real prototype and leave the shim deletable. **That tool is built**;
see decision 39.

## 1. The *to check* items, resolved

### 1.1 Precheck-mapped questions — the note is right

`restore_create_categories_and_questions::process_question()` (`backup/moodle2/restore_stepslib.php:5221`) has two branches. The create branch sets the `question_created` mapping at line 5329. The mapped-to-existing branch at line 5385 calls `set_mapping('question', ...)` and returns normally; it does **not** return `SKIP_ALL_CHILDREN`. So child paths, including the `local` plugin path registered at line 5080, are processed either way.

The skipping convention is entirely plugin-side: `restore_qtype_plugin::process_question_answer()` (`backup/moodle2/restore_qtype_plugin.class.php:162`) and CodeRunner's own `process_coderunner_options()` (`question/type/coderunner/backup/moodle2/restore_qtype_coderunner_plugin.class.php:111`) test `question_created` and bail. Nothing in core prevents the manager from restoring a prototype whether or not the question that carried it was created.

**Gotcha not in the note.** When there is no mapping for the question at all, lines 5228-5230 do a plain `return`, not `SKIP_ALL_CHILDREN`. The local plugin's handler still fires and `get_new_parentid('question')` will be false. The handler must not assume it has a question id.

### 1.2 Restore order — the note is right

`restore_create_categories_and_questions` is added in the **root task** (`backup/moodle2/restore_root_task.class.php:94`). `restore_plan_builder::build_plan()` adds the root task (line 105), then the type-specific plan (course, then sections, then activities), then the final task (line 124). The course-level `local` path is inside the course task's structure step (`backup/moodle2/restore_stepslib.php:1961`).

So restored questions always arrive before course-level prototypes, and a child prototype restored at the course point can have its parent at the question point, exactly as the note assumes.

### 1.3 Which `after_restore_*` method runs — answered: `after_restore_question()`, in every restore type

No extra final step is needed. The dispatch chain is:

- `restore_plan::execute_after_restore()` (`backup/util/plan/restore_plan.class.php:205`) iterates **every** task in the plan.
- `restore_task::execute_after_restore()` (`backup/util/plan/restore_task.class.php:115`) calls `launch_after_restore_methods()` on every step of every *executed* task.
- `restore_structure_step::launch_after_restore_methods()` (`backup/util/plan/restore_structure_step.class.php:423`) calls it once per distinct processing object, i.e. the `restore_local_coderunner_manager_plugin` instance.
- The method name comes from `basename($connectionpoint->get_path())` (`backup/moodle2/restore_plugin.class.php:113`), so the question connection point gives `after_restore_question()`.

Because the question step lives in the root task, which exists for `TYPE_1ACTIVITY` too, `after_restore_question()` runs on quiz duplication; `after_restore_course()` would not. It is scheduled by `restore_execute_after_restore` in the final task (`backup/moodle2/restore_final_task.class.php:105`), which core's own comment marks as the last step permitted to modify restored information. That is exactly where the linking stage belongs.

**Caveat.** It fires only if `define_question_plugin_structure()` returned at least one path, because the path elements are what gets iterated. The manager must therefore always declare its question-level path, even for a backup containing no prototypes, or linking silently never happens.

### 1.4 Mappings exist when attempt data is recoded — the note is right, but the wrong plugin does it

`recode_response` is reached from `restore_questions_attempt_data_trait::questions_recode_response_data()` (`backup/moodle2/restore_stepslib.php:6392`), called by `restore_question_attempt_step_worker()` (line 6371), and only ever on the **qtype** restorer (`get_qtype_restorer($qtype)`, line 6394). There is no `local` hook on that path.

So the `_prototypeversions` rewrite must live in `restore_qtype_coderunner_plugin::recode_response()`, calling into the manager. The note reads as though the manager does it itself; it cannot.

Timing is fine. Attempt steps are restored by `restore_quiz_activity_structure_step` in the activity task, after the root task created the questions and ran the question-level local paths that `set_mapping()` the prototypes. Cross-plugin lookup works because `restore_plugin::set_mapping()` (`backup/moodle2/restore_plugin.class.php:192`) does not namespace the item name, and `backup_ids_temp` is keyed by restore id, which both plugins share through `$this->task->get_restoreid()`. Make the item name a shared constant so the two plugins cannot drift apart.

Note also that this runs **before** `after_restore_question()`. The old-id to new-id decision must therefore be taken during the structure step, which is what the notes already require of the mapping stage. The two notes are consistent only because of that, so they should cross-reference each other.

### 1.5 Course deletion: callback or hook — both exist, and neither does what the note asks

Both fire, the callback first:

- `pre_course_delete` is still live and **not** deprecated. `delete_course()` dispatches it at `lib/moodlelib.php:4711-4718` through `get_plugins_with_function()`. Core still uses it (`tool_recyclebin`, `block_myoverview`, `block_recentlyaccesseditems`).
- The Moodle 5 replacement is `\core_course\hook\before_course_deleted` (`course/classes/hook/before_course_deleted.php:31`), dispatched at `lib/moodlelib.php:4720-4724`.

New code should use the hook.

**However, "after its questions" is not achievable with either.** Both run before `remove_course_contents()` (`lib/moodlelib.php:4734`). The only post-deletion point is an observer of `\core\event\course_deleted` (line 4749).

That is probably not wanted anyway: the test "is this prototype still used by another course" only has to ignore the dying course's own questions, which it can do perfectly well before deletion. Recommendation: do all of it in `before_course_deleted` and strike "after its questions" from the notes.

## 2. Other claims verified

These were not marked *to check*, but the design leans on them.

- **Regrade detection is sound, and the two-part test is necessary for a reason the notes do not give.** `regrade()` passes the old step id (`question/engine/questionattempt.php:1433-1435`). `start()` calls `apply_attempt_state()` only when `$submitteddata` is non-empty (lines 1067-1070). On an ordinary load, `question_attempt_step::load_from_records()` (`question/engine/questionattemptstep.php:514-516`) builds a `question_attempt_step_read_only` **with `$step->id` set**, so the id test alone cannot discriminate; the `instanceof` test is what does. The id test is needed for a third case the notes do not mention: `start_based_on()` (`question/engine/questionattempt.php:1092`) calls `start()` with resume data and no existing step id, giving a writable step with a null id. That is the quiz's "each attempt builds on the last", a real feature. So `!($step instanceof question_attempt_step_read_only) && $step->get_id() !== null` is the correct test, and the `start_based_on` case belongs in the guard unit test.
- **Two different `apply_attempt_state()` methods share the name.** `start()` calls the behaviour's; `question_behaviour::apply_attempt_state()` (`question/behaviour/behaviourbase.php:379-382`) delegates to the question's. Ordinary loads reach the question's directly through `ensure_question_initialised()` (`question/engine/questionattempt.php:1706`). CodeRunner already overrides the question's (`question/type/coderunner/question.php:262`), which is the right hook; `qbehaviour_adaptive_adapted_for_coderunner` does not intercept it, inheriting through `question_behaviour_with_save`, which delegates.
- **Refreshed versions persist.** `notify_step_added()` moves an id-bearing step from the deleted list to the modified list (`question/engine/datalib.php:1439-1450`), and `update_question_attempt_step()` (lines 256-266) does `update_record` then deletes **all** `question_attempt_step_data` rows for the step and re-inserts from the step object. A qt_var set in `apply_attempt_state()` during a regrade is therefore saved.
- **`update_attempt_state_data_for_new_version()`** is reached only in the `else` branch of `get_attempt_state_data_to_regrade_with_version()` (`question/engine/questionattempt.php:1480-1495`), i.e. when the question version actually changed. It cannot see prototype-only changes.
- **Existing parameter caching** is as described (`question/type/coderunner/question.php:386-406`), and already uses `is_a($step, 'question_attempt_step_read_only')` as its write gate. Reuse that idiom rather than inventing another.
- **Local plugins get no backup settings.** `backup_local_plugin` is an empty subclass (`backup/moodle2/backup_local_plugin.class.php:34`); `backup_plugin::define_plugin_structure()` (lines 67-77) only dispatches to `define_<point>_plugin_structure()`; `add_plugin_structure()` (`backup/util/plan/backup_structure_step.class.php:144-171`) creates no UI setting. `get_setting_value()` (`backup/moodle2/backup_plugin.class.php:85`) can read existing settings such as `users`.
- **Attachment points.** Backup offers `course` (`backup/moodle2/backup_stepslib.php:586`), `section`, `module`, `grade_item`, `question` (line 2687) and three grading-area points. Restore has matching ones, with `question` registered **twice**: `backup/moodle2/restore_stepslib.php:5058` for pre-4.0 backups and line 5080 for modern ones. A single `define_question_plugin_structure()` serves both, because `get_pathfor()` builds the path from the connection point. Convenient for legacy import.
- **`LOG_WARNING` really is invisible.** `backup/restore.php:134` adds the HTML logger only when `$backupmode != backup::MODE_ASYNC`, and captures its HTML only `if ($CFG->debugdisplay)` (line 148). `enableasyncbackup` defaults to 1 (`admin/settings/courses.php:789-790`). `restore_prechecks_helper::execute_prechecks()` calls only `restore_dbops::*`, with no plugin dispatch. Notifications are the only route for renamed prototypes.
- **Shared-bank restore behaves as described.** `calculate_question_categories()` (`backup/util/dbops/backup_question_dbops.class.php:40-85`) emits `question_category_complete` for the backed-up context and `question_category_partial` for foreign categories holding annotated questions. `restore_move_module_questions_categories` (`backup/moodle2/restore_stepslib.php:5569-5637`) repoints `question_references` to the originals when same-site and `mod/qbank:view` holds on the original bank, otherwise creates a bank with `question_bank_helper::get_default_open_instance_system_type($course, true)`. The restored copies are indeed left behind.
- **Import refusal works as planned.** `qformat_default::$stoponerror` defaults to true (`question/format.php:51`); the gate at lines 369-372 sits after parsing and before any database write; the form default is 1 (`question/bank/importquestions/classes/form/question_import_form.php:101`).
- **Migration scale confirmed.** `questiontypebase::save_question_options()` (`question/type/questiontypebase.php:586-589`) keys the extension table on `questionid`, and every question version is its own `question` row. One `question_coderunner_options` row per version.

## 3. Corrections

### 3.1 `set_inherited_fields()` is looser than the notes say, and it matters for the comparison script

`question/type/coderunner/questiontype.php:486-521`: a field counts as an override only if it is set, non-null, **not the empty string**, and `!=` (loose comparison) the prototype's value. So a blank value means *inherited*; it is not "turned into null". The only fields actually nulled are `sandbox`, `grader` and `sandboxparams` (lines 510-520). The "blank becomes null" behaviour the notes describe is in `clean_question_form()` (lines 379-394), which nulls every inherited field that is blank, or every inherited field at all when `customise` is off.

The loose `!=` is the trap. Today `'5'` and `5`, `'0'` and `''`, `'1.0'` and `'1'` all compare equal, so a question storing any of those is treated as inheriting. A comparison script that compares strictly will report thousands of spurious differences on a real site. It must normalise per registry field type, which is a good reason to build the registry before the script.

### 3.2 There is no JSON column type in Moodle

Design section 5 describes the overrides document as "a single JSON document (a native DB column type)". XMLDB offers only `INTEGER`, `NUMBER`, `FLOAT`, `CHAR`, `TEXT`, `BINARY`, `DATETIME` and `TIMESTAMP` (`lib/xmldb/xmldb_constants.php:42-58`). The column must be `TEXT`, so there is no portable server-side JSON querying.

In practice this costs little, because every query the design describes keys on `prototypeid`, a real column. But "which questions override field X" becomes a PHP scan or needs a shadow column. The design wording should be fixed so nobody plans around a facility that does not exist.

### 3.3 `UPDATE ... JOIN` is not portable

MySQL and MariaDB use `UPDATE a JOIN b ... SET`; PostgreSQL uses `UPDATE a SET ... FROM b`; SQL Server uses `UPDATE a SET ... FROM a JOIN b`. `$DB->execute()` passes SQL straight through, so the migration needs per-family SQL or a portable correlated-subquery form.

Relatedly, `insert_records()` (`lib/dml/moodle_database.php:1844`) is overridden with a genuine multi-row insert only by the mysqli and pgsql drivers; on sqlsrv it loops `insert_record()`. The one-to-three-minute estimate in the notes should be measured on more than one driver family.

### 3.4 Plugin upgrade order is fixed, not dependency-ordered

`upgrade_noncore()` iterates `core_component::get_plugin_types()` in its declared order (`lib/upgradelib.php:1953-1957`). In this checkout `qtype` is index 4 and `local` is index 41, so **`qtype_coderunner`'s upgrade step always runs before `local_coderunner_manager`'s**, whatever either declares in `$plugin->dependencies`. Dependencies gate installability, not upgrade order.

`upgrade_plugins()` itself never looks at `$plugin->dependencies`; the only version check it makes is `$plugin->requires` against the Moodle core version (`lib/upgradelib.php:712-722`). All three consumers of `$plugin->dependencies` are elsewhere and none of them affects execution order: `other_plugins_that_require()` blocks uninstall, `are_dependencies_satisfied()` via `all_plugins_ok()` blocks the upgrade from starting, and `resolve_requirements()` builds the plugin-check page display (`lib/classes/plugin_manager.php:725, 790, 845`).

This holds however the plugin files arrive. The plugin installer resolves and downloads missing dependencies, but it only places files: `admin/plugins.php:160` then redirects to `admin/index.php`, which runs the whole upgrade through `upgrade_noncore()` in the fixed type order. Dependency resolution orders downloads, never database code.

**Confirmed empirically** on the development site's own upgrade history. In the course upgrade of 24 April 2026, the first `upgrade_log` entry for each plugin type appears in exactly the fixed order, with absent types skipped: `aiplacement` (log id 4015), `aiprovider` (4021), `antivirus` (4039), `availability` (4042), **`qtype` (4060)**, `mod` (4117), `auth` (4216) ... `qbank` (4754), `qbehaviour` (4812), `qformat` (4845), `tool` (4866) ... `theme` (5017), `h5plib` (5023). `local` sits between `theme` and `h5plib` in the fixed list, so a local plugin in that run would have been reached around log id 5020 — roughly a thousand entries after the question type.

Consequence: the qtype's upgrade step cannot reference the manager's tables, because on a fresh 6.0 install they do not exist yet. Together with sections 3.6 and 3.7 this splits the migration in a specific way, set out at the head of section 4.

### 3.5 Minor

- The comment at `question/type/coderunner/questiontype.php:419` refers to `restore_qtype_coderunner_plugin::after_restore_question()`, which does not exist in that class. Worth fixing, since the notes rely on that method name.
- `install.xml` carries four columns that are not current registry candidates: `enablecombinator`, `combinatortemplate` and `pertesttemplate` are legacy-only and absent from `extra_question_fields_static()`, while `answerboxcolumns` is marked defunct but is still in the extra fields list. The registry needs an explicit "legacy, not a registry field" list so the converter can neither silently drop nor silently carry them.


### 3.6 `db/install.php` runs *after* the version savepoint

`upgrade_plugins()` (`lib/upgradelib.php:740-761`) installs a brand-new plugin in this order: run `install.xml`, then `upgrade_plugin_savepoint(true, $plugin->version, ...)`, **then** call `xmldb_<component>_install()` from `db/install.php`.

So if a migration placed in `install.php` throws, the plugin's version is already recorded as current. On the next upgrade run the plugin falls into neither the install branch nor the upgrade branch, so nothing runs again and the failed migration is never retried. Moodle's provided escape is the `installrunning` config flag set around the call (line 756) plus the `xmldb_<component>_install_recovery()` hook (lines 727-733), which must be implemented if `install.php` does anything non-trivial.

This mattered while the migration was planned to run from `install.php`. It no longer does: under section 3.9 the migration runs from an adhoc task and `install.php` only creates tables and queues it, so there is nothing for a failure to leave half done. The constraint is recorded because it will apply again to anything substantial that is ever put in that step.

### 3.7 `$plugin->dependencies` guarantees presence, not ordering

`core_plugin_manager::are_dependencies_satisfied()` (`lib/classes/plugin_manager.php:743-756`) compares against `$otherplugin->versiondisk` — the version **on disk**, not the installed version. `all_plugins_ok()` is called before the upgrade begins, on both the web path (`admin/index.php:253, 538, 745`) and the CLI path (`admin/cli/upgrade.php:215`).

So a dependency declared by the question type on the manager guarantees the manager's code is present and new enough before any upgrade step runs, and blocks the upgrade with a clear plugin-check message if it is not. It does **not** make the manager install first: the fixed plugin-type order of section 3.4 still puts `qtype` at index 4 and `local` at index 41.

### 3.8 Things that turned out not to be constraints

- **Table name length.** The XMLDB limit is 53 characters, not the 28 of older Moodle releases: `xmldb_table::NAME_MAX_LENGTH = 63 - PREFIX_MAX_LENGTH` (`lib/xmldb/xmldb_table.php:40-49`). `local_coderunner_manager_prototypes` is 35 and fits comfortably. Generated index and key names are truncated to 30 characters automatically by `sql_generator::getNameForObject()` (`lib/ddl/sql_generator.php:128, 1080-1108`), so they need no manual shortening.
- **Underscores in the plugin name.** `core_component::is_valid_plugin_name()` (`lib/classes/component.php:1529-1553`) forbids underscores only for `mod` plugins. For every other type the pattern allows them, provided the name does not start or end with one and contains no doubled underscore. `local_coderunner_manager` is valid.
- **Running a plugin CLI script before the upgrade has been applied.** Nothing blocks it. `moodle_needs_upgrading()` is consulted only by cron (`lib/classes/cron.php:70`), the check API (`lib/classes/check/environment/upgradecheck.php:75`) and one debugging guard in `lib/classes/context.php:379`. Contexts instantiate normally. So a script shipped with 6.0 can be run against a 5.x database before anyone triggers the upgrade, provided it touches only columns that already exist.

### 3.8a Core differences between the supported Moodle versions

**Two, and both were found by a CI row rather than by reading the release notes.** Written here
because neither was in the notes anywhere else: one lived in a commit message, the other in
nothing at all.

#### XML parsing: `core\xml_parser`, new in 5.1

`core\xml_parser` arrived in **Moodle 5.1** -- MDL-86256 moved the XML parsing classes into
autoloaded namespaces in August 2025 -- and `qtype_coderunner` supports 5.0, so three sites ask
`class_exists('\core\xml_parser')` and fall back to `xmlize()`:
`classes/v6/prototype_import.php`, and the test helpers in `tests/v6/chain_transport_test.php`
and `tests/v6/prototype_export_test.php`.

**It cost a CI run to find and would cost another to break.** Six tests died on *Class
"core\xml_parser" not found* on the 5.0 row of the run of 24 November 2026, invisible on the
development site because that is 5.3; fixed on 26 November. `xmlize()` alone cannot serve both
versions: in 5.1+ it survives only as a deprecated wrapper that emits a debugging message, and an
unexpected debugging message fails a Moodle unit test. So the version decides, exactly as
`qformat_xml` itself does it.

**The fallback is sound where it is taken, for a reason worth writing down**, because it looks
like a latent *Call to undefined function*: nothing in the plugin loads `lib/xmlize.php`. On 5.0
it does not have to -- `question/format/xml/format.php:28` requires it, and
`definitions_in()` requires that file for `qformat_xml` anyway. Core dropped the require in 5.1,
which is precisely the version where the other branch is taken.

**Raising the floor to 5.1 was considered and rejected on 14 December 2026.** Three guards is not
a reason to stop a 5.0 site installing CodeRunner 6; the arguments that would carry it are CI
time and 5.0's support status, not code tidiness. (Raising it to 5.1 would not have helped with
the split below in any case, which needs 5.2.)

#### Duplicating a course module: `cmactions::duplicate()`, new in 5.2

**This one was failing silently for three weeks**, and is the clearest argument for the CI step
that found it. `core_courseformat\local\cmactions::duplicate()` was implemented by MDL-86858 on
10 November 2025, a month after 5.1 branched, so it exists on 5.2 and later only. The manager's
`backup_restore_test::test_duplicating_a_quiz_does_not_copy_its_questions`, written on 23
November 2026, called it directly -- and therefore died on the 5.0 and 5.1 rows with *Call to
undefined method*, from the day it was written, unnoticed because **nothing ran the manager's
suite in CI at all**. The question type's workflow began running it on 14 December and both rows
failed at once, on the first run of the new step.

The fix is the same shape as the XML one and for the same reason: `duplicate_module()` is present
on every supported version, but from 5.2 it carries a `#[\core\attribute\deprecated]` and calls
`\core\deprecation::emit_deprecation()`, and an unexpected debugging message fails a Moodle unit
test. So the test asks `method_exists()` and takes the old route when the new one is absent,
passing a `cm_info` because both implementations want one. Both branches were exercised on the
development site before pushing: the new one as it stands, and the old one by forcing the guard
false and consuming the deprecation with `assertDebuggingCalled()`.

### 3.9 Question banks do not exist when the question type upgrades

This is the constraint that decides where the migration runs, and it is stronger than it first appears.

`mod_qbank` is new in Moodle 5.0, and `mod/qbank/db/install.php` queues `\mod_qbank\task\transfer_question_categories` as an adhoc task from its own install step. The fixed plugin-type order puts `qtype` at index 4 and `mod` at index 5 (section 3.4). So on an upgrade from Moodle 4.5, at the moment the question type's upgrade step runs:

- `mod_qbank` is not yet installed;
- no question bank module instances exist;
- question categories are still in their pre-5.0 contexts;
- the transfer has not even been queued.

The data is absent, not merely uncached, so reading the contexts by direct SQL instead of through `question_bank_helper` does not help. Many sites will install CodeRunner 6 while upgrading from Moodle 4.5, so this is not a corner case.

**Prototype installation is unaffected, and already handles it.** `update_question_types()` defers to an adhoc task precisely because "if this is an install, the qbank module hasn't been installed yet", and `moodle5_top_category()` creates the site question bank itself when it finds none. Installing prototypes needs one context and makes it; so this has never failed in practice.

**The migration is affected.** It needs, for every question, the set of contexts to search for that question's prototype by name, which is every bank in that question's course. Before the transfer runs there are no course-level banks, so `prototype_contexts()` would return only the site bank and every question whose prototype lives in its own course would be recorded as broken — silently, and at scale.

**Adhoc task order does not save it.** Tasks are ordered `COALESCE(run.running,0) ASC, run.earliest DESC, q.nextruntime ASC, q.id ASC` (`lib/classes/task/manager.php:942`), so with equal `nextruntime` they run FIFO by id. Since `qtype` precedes `mod`, CodeRunner's task is queued *first* and would therefore run *before* the transfer. The migration task must check whether a `transfer_question_categories` row is still pending in `{task_adhoc}` and, if so, re-queue itself and exit.

## 4. Milestones for 6.0

Eleven milestones. M0 is the only one that ships in the 5.x line. M1 to M4 are strictly sequential, then M4a, and then the authoring UIs; M5 comes last of the 6.0 work. See decision 19 for why the order changed.

### Where the migration runs, and why it cannot be gated

An earlier draft put a before-and-after comparison in the question type's upgrade step, to throw before the first savepoint and leave the site on 5.x so the administrator could reinstate the previous code. That cannot work, and the reason is section 3.9: at the moment the question type's upgrade step runs, the question banks the comparison would have to search do not exist.

So the migration runs from an adhoc task, which is the mechanism CodeRunner already uses for the same reason:

1. **Question type upgrade step** (plugin type index 4). Add `prototypeid` and `overrides` as nullable columns. Nothing else. No contexts are needed and nothing is read.
2. **Manager install step** (plugin type index 41). Create the manager's tables and queue the migration adhoc task. Both are cheap and context-free, so `install.php` cannot leave a half-done job behind and needs no recovery hook.
3. **Migration task**, on cron. If `mod_qbank`'s `transfer_question_categories` task is still pending, re-queue and exit (section 3.9). Otherwise install the built-in prototypes, snapshot the user prototypes, and convert every question's options.
4. **Verification**, afterwards and on demand, by CLI. It compares each question's retained old columns against its new `prototypeid` and `overrides`.

**There is no gate, and no transitional fallback.** Between the upgrade finishing and the task running, questions have a null `prototypeid` and do not resolve. That window is bounded by cron latency rather than by the size of the migration, so it exists on every site whatever its question count, and the honest instruction is that cron must run before the site is used again. That is already true of CodeRunner today: since 4.6 the built-in prototypes have not existed until the post-upgrade task has run, so nothing new is being asked of administrators. A transitional fallback to the legacy name-based lookup was considered and rejected: it would put a second resolution path back on the run-time path, which decision 1's corollary removes, for a window measured in seconds on a site whose cron is working.

**Verification is stronger after the fact than it would have been as a gate.** As a gate it compared two in-memory reconstructions produced by the same converter. As a post-migration check it compares what was actually written against the retained old columns, can be re-run as often as wanted, and runs in an environment where the question banks exist. The migration is additive — no column is dropped and no question deleted until phase 4 — so a fault found later is corrected by fixing the converter and re-running from the retained data, which is what design section 10 already contemplates, rather than by restoring a backup and losing the work since.

**Schema ownership still decides the split.** `prototypeid` and `overrides` are columns of `question_coderunner_options`, which belongs to the question type, and a plugin's `install.xml` creates only its own tables. So the question type must add them whatever the plugin order, and the manager must fill them later. The fixed type order happens to agree.

A corollary worth noting: the registry, resolver and converter still belong in the question type, but no longer because a gate runs there. The reason is the one in decision 1 — the question type defines the schema of the questions it runs.

### M0. Prototype health report (5.x)

The design doc's phase 1, and the only thing that ships in the 5.x line. Finds missing, duplicate and ambiguous prototypes and lists them with the reason. It needs nothing from M1: today's name-based lookup in `qtype_coderunner::get_prototype()` already returns the array of candidates on a duplicate and null on a miss, so the report is a loop over the site's CodeRunner questions plus presentation. The existing `scripts/findduplicates.php` and `scripts/prototypeusage.php` are the obvious models.

Keeping M0 separate from M1 matters: a comparison script in the 5.x line would be a frozen snapshot of a registry that is still changing in 6.0, and a clean run against a stale registry is worse than no run at all, because it reassures falsely.

**Exit:** run on our production sites; every anomaly it reports is one we can explain.

**The health report had to learn which site it is on** (12 November). It searched for prototype *questions* and matched them by name, which is all a CodeRunner 5 site has. On a migrated site that is the wrong question to ask: a prototype created in the manager has no prototype question of its name, and one with a *parent* can never have one, since a CodeRunner 5 prototype cannot express a parent. So every question built on such a prototype was reported broken while resolving correctly and running fine — two were, on the development site, against a child of `python3_scratchpad`.

`prototype_health::mode()` now decides which rules apply, **from the manager's own tables rather than from a version number**. The two agree on a settled site, but disagree in the window that matters: between an upgrade finishing and the install task running on cron, the manager is installed and its tables are empty, and a version check would call that site migrated and every question in it broken. `qtype_coderunner_util::default_penalty_regime()` already reads the same two conditions for the same reason.

In manager mode the prototype id decides, as `get_question_options()` says it must, and the unresolved questions are **split by what fixes them**: a question never converted is waiting on the install task, which settles the whole site in one run, while a converted question with nothing to point at needs its course's prototype restored, one question at a time. Reported together, they hand an administrator hundreds of rows to chase when the answer is that cron has not caught up. Legacy mode is unchanged, and the prototype-question checks — duplicate, shadowed and ambiguous names, stranded global extra — run in **both** modes, since they describe what the snapshot cannot take.

**Keeping legacy mode is no longer about the 5.x line.** The author decided on 12 November not to backport, so the mode's remaining job is only that upgrade-to-cron window. Still a real state — it is the one the development site was in on 11 November — but the justification has changed and the removal inventory below is restated accordingly.

**The report also named the wrong thing.** It showed a category name under a heading of *Question bank*, so a reader went looking for a bank called *LM5 - Iteration over lists* and found none: the bank was `QB1` and that was the category inside it. Bank and category are separate columns now, the bank taken from the category's context, which is also the unit prototype visibility works in.

### M1. Field registry and resolver

The new data model and nothing else. No database change, no legacy code, no migration. Pure functions over arrays, so it is wholly unit-testable and reviewable in one sitting.

1. **Field registry.** One entry per field: name, whether it is instance or inheritable, type, default, merge rule, form section and help string id. Plus the explicit legacy-column list of section 3.5. Only the inheritable flag, the merge rule and the default are consumed in M1; type, section and help string are recorded now because writing forty entries once is cheaper than revisiting them in M7.
2. **Resolver.** Resolves an ordered list of layers, root first, into effective settings **with provenance** — which layer each value came from. Provenance is built in from the start because the question form, the prototype editor's *Resolved* view and the usage report all need it. Absent means inherited; present, including the empty string, means override (design section 6), so the resolver tests key presence, not truthiness. Cycle and depth guards live here.

**Exit:** unit tests covering each merge rule at more than two levels, empty-string-as-override, the cycle and depth guards, and provenance correctness. Nothing else in the plugin calls it yet.

### M1a. Converter and migration check

Separated from M1 because it is migration machinery, not the data model, and because it cannot be meaningfully exercised until prototypes exist in their new form (M2). Scheduled immediately before M3, which consumes it.

1. **Legacy reader and converter.** A `question_coderunner_options` row to a `(prototype identity, overrides map)` pair, and today's name-based lookup extracted into an in-memory index keyed by name and the `prototype_contexts()` set.
2. **Legacy resolver.** A faithful reimplementation of `set_inherited_fields()` and the `evaluate_merged_parameters()` and `get_files()` merge rules, **including the loose comparison** of section 3.1. Development and migration scaffolding only: it is never on the run-time path, and it is deleted once the migration is retired.
3. **The standalone CLI verification script.** Streams `question_coderunner_options` with the single joined recordset the notes describe, compares each question's retained old columns against the new resolution, using the registry's normalisation, and reports totals, differing rows with field-level diffs, type-only differences counted separately, and already-broken questions grouped by prototype name rather than listed row by row. Progress output throughout. It is run after the migration task has completed, not as a gate before it; see *Where the migration runs*.

**What the comparison does and does not prove.** Migration makes every legacy prototype a *root* prototype (design section 10), so the chains it produces are always exactly two layers: prototype, then question. The comparison therefore exercises the converter's null, blank and loose-equality handling, the registry's completeness, the replace and merge-by-key rules at one level, and the name-lookup-to-identity step. It does **not** exercise multi-level inheritance, because the migration never produces any. Multi-level resolution is covered by M1's unit tests and exercised for real once authors build child prototypes in M6.

Support files are **not** compared per question. The merge rule is identical before and after, so a difference could only come from a chain difference, which the field comparison already catches, or from a basic bug that unit tests catch more cheaply.

Template parameters are compared as the raw per-layer strings plus their language and evaluation settings, never evaluated. That is sufficient, because evaluation is a pure function of (raw string, language, seed), but it is a weaker check than comparing merged output and should be read as such. `templateparamsevald` is a cache and is excluded, as it already is from the identity hash.

**Scale note.** On the development site, COSC131-25S1 has no broken current questions but 396 broken older versions, across 144 questions and only eight retired prototype names, 87% of them `python3_stage1`. Unresolvable rows are a bulk case on real data, not an edge case, which is why the comparison script groups them by name.

**Exit:** the script runs clean on our production sites, and the timing figures in the notes are replaced by measurements.

### M2. Prototype storage and the manager plugin skeleton

`local_coderunner_manager`: `version.php`, the prototypes and versions tables, the support-file area, a privacy provider, and a storage API (create, load, save, version history, name uniqueness enforced in a transaction, cycle and depth guards). The UI is a bare list page behind `qtype/coderunner:management`, enough to see state and no more.

Plus a re-runnable, idempotent **snapshot** of the existing user prototype questions, and installation of the built-ins, neither of which touches a question.

**Tables** are named `local_coderunner_manager_prototypes` and `local_coderunner_manager_versions`. The component name as prefix is **required, not a convention**: `drop_plugin_tables()` skips any table whose name does not begin with the component name (`lib/adminlib.php:379`), so a shorter prefix such as `local_crmanager_` would leave both tables behind on every uninstall, silently and permanently. A test asserts the prefix for exactly this reason.

At 35 and 33 characters they are well inside the 53-character XMLDB limit (section 3.8), and generated index and key names are truncated to 30 characters automatically, so the length costs nothing.

**Support files** are stored through the file API in the manager's own component, with the version row's id as the item id, in the context of the course that owns the prototype — so a course prototype's files travel with the course in a backup, and a site prototype's live in the front page course's context.

A version is a complete record, so a save that does not touch the files carries the previous version's forward. That costs a file record and no content, because the file API stores content by hash: on the development site, snapshotting 53 prototypes produced 251 file records holding 67 distinct contents, every one of them already stored by the question bank, so 32 MB of nominal support files — including a 30 MB zip — added nothing to disk.

Files merge by filename along the chain with the nearest layer winning, which is how a child prototype replaces one of its parent's support files without copying the rest. That merge is done by the repository rather than by the resolver, because files do not live in the overrides document; the registry's `supportfiles` entry records the rule, and both share one chain walk.

Uninstalling needs no hook of its own: `uninstall_plugin()` drops the tables from `install.xml`, unsets the settings, and calls `delete_component_files()` for the component (`lib/adminlib.php:225-251`).

**prototypes** — `id`, `name`, `courseid` (SITEID for site scope), `uuid`, `builtin`, `currentversionid`, `timecreated`, `timemodified`, `usercreated`, `usermodified`. Unique index on (`courseid`, `name`); non-unique on `uuid`, which a restore or import may legitimately duplicate (notes, *Storage*).

**versions** — `id`, `prototypeid`, `version`, `parentid`, `overrides`, `summary`, `documentation`, `commitmessage`, `timecreated`, `usermodified`. Unique index on (`prototypeid`, `version`).

The parent prototype is recorded on the version row only, never copied onto the prototype row. Resolution has to read each layer's overrides, which are in the version row, so every chain query joins to `versions` anyway and a denormalised copy would buy nothing while creating a second place for the parent to be wrong.

Summary and documentation are likewise versioned, so that the history shows documentation changes and an author can compare the current text against what it replaced. Documentation takes over the role a prototype question's question text plays today, and that is versioned today. The storage cost is negligible: a course with forty prototypes and ten versions each is a few megabytes of text, and the history pruning script of M8 bounds it.

**The Site defaults prototype is created here, not in M8.** Design section 6 puts a single *Site defaults* prototype at the root of every chain, holding the values CodeRunner 5 keeps in code and in admin settings. An earlier draft of this document scheduled it in M8, which is wrong: it is the root every other prototype is parented to, so it has to exist before anything is installed or snapshotted.

Section 10 appears to contradict this, calling migrated user prototypes "root prototypes (no parent)". The same paragraph settles it: the test case field switches "are all *on* in the Site defaults prototype, and migrated prototypes leave them unset", which a migrated prototype can only do if Site defaults is in its chain. "Root" there means directly under Site defaults rather than under a built-in, not parentless. So the built-ins and the migrated user prototypes alike are parented to it.

It differs from a built-in in one way that matters: a built-in is **rewritten by every release**, whereas Site defaults is **created once and never touched again**, because administrators edit it and an upgrade that overwrote it would discard their settings silently. It therefore carries its own `issitedefaults` flag rather than reusing `builtin`, and it cannot be deleted.

Its initial values are the registry defaults for every inherited field whose default is not null, plus the penalty regime taken from the `qtype_coderunner/default_penalty_regime` admin setting that supplies it today. A null registry default means "not set" — no CPU time limit, as against a limit of zero — so those fields are left unset rather than pinned.

This is also what makes the migration rule in M1a correct rather than merely cautious: the fields that become inheritable in CodeRunner 6 get their defaults *here*, so declining to carry whatever a CodeRunner 5 prototype question happened to store in them loses nothing.

**Redundant overrides are pruned as prototypes are created.** CodeRunner 5 stored a value for every inheritable field of a prototype question whether the author chose it or not: the editing form defaulted the grader to `EqualityGrader` and "use Ace" to true, and almost nobody touched either. Carrying those through would make each migrated prototype state preferences nobody expressed, and would stop it following a later edit to Site defaults, which is the whole point of having Site defaults at the root. So an override is dropped when the parent chain already resolves to that value, compared through `field::normalise_for_comparison()`. Collected fields are never pruned, since every layer contributes to them and a contribution is not redundant merely because it matches.

This is the *flatten* tool of design section 10, applied at migration time rather than offered afterwards, which is cheaper than creating the mess and then cleaning it up. On the development site it took the 72 prototypes from 11.2 stored fields each to 7.3, and left the built-ins stating only what they actually change — `python3` keeps its template, language and sandbox parameters and no longer claims a grader. Resolution is unaffected by construction and was checked against 1200 real questions, all of which resolved identically.

**Who installs the built-in prototypes.** Not the question type's install step: the fixed plugin-type order puts `qtype` at index 4 and `local` at index 41 (section 3.4), so at that moment the manager's tables do not exist. The adhoc task queued by the manager's install step does it, reading the definitions from the question type's `db/builtin_PROTOTYPES.xml`. One task installs the built-ins, snapshots the user prototypes and converts the questions, in that order, because they have to happen in that order anyway. The question type's existing `qtype_coderunner_setup_question_prototypes` task retires: in 6.0 prototypes are not installed as questions at all.

**Exit:** the snapshot runs twice on a real site and the second run creates no new versions; every snapshotted prototype's chain builds and resolves; for a sample of real questions the settings resolved from the snapshot match what `get_prototype()` and `set_inherited_fields()` produce today; name uniqueness including the clash with a site prototype, cycle rejection on save and the depth guard all have tests; and install and uninstall round-trip cleanly.

The earlier exit criterion, pointing M1's comparison script at the new tables, no longer applies: that script is now M1a's verifier and compares a question's old columns against its new ones, which do not exist until M3. The sampled check above is the substitute, and it is the first point at which chains deeper than two layers can be built by hand and resolved against real data.

### M3. Question schema and the migration

Built. The question type's upgrade step adds `prototypeid` and `overrides`, both nullable, with an index on the former; the manager's adhoc task converts every question after it has installed the prototypes; and a CLI script verifies the result afterwards.

**The two rules are opposites, and must be.** A field CodeRunner 5 inherited keeps the "null or empty means inherit" rule, so a question that inherited it goes on inheriting it. A field CodeRunner 5 did *not* inherit is pinned whether the column is null or not, because the question's value was effective. The prototype rule is the reverse — a prototype's value for those fields was ignored, so carrying it over would invent a preference — and a test asserts the two converters disagree in exactly that way.

Twenty fields are pinned per question. The consequence is that the new inheritance does nothing for existing questions until an author deliberately flattens them, which is the author's decision rather than the migration's.

Instance fields keep their own columns and stay out of the overrides document, which holds only what a question overrides of its prototype.

**Resolution is done from indexes built once**, not by calling `get_prototype()` per question: every version of every question has an options row, and one site has reported 410,000 questions. **Writes are batched** as a single `UPDATE ... CASE` statement per 500 rows, which avoids both `UPDATE ... JOIN` and a temporary table and so needs no per-database-family SQL (section 3.3).

**Verification calls CodeRunner 5's own code** for the "before" value rather than reimplementing it. It skips any field with no CodeRunner 5 column, since there is nothing to compare: on its first run it reported all 12,346 questions as differing in the four new test case field switches, which was the comparison's fault and not the data's.

**Measured on the development site:** 12,346 questions converted in 3.3 seconds, 0.26 ms a row, which extrapolates to about 105 seconds at 400,000 rows. Verification took 60 seconds for 12,751 rows because the old side queries per question; at 400,000 that is roughly 35 minutes, which is tolerable for a re-runnable diagnostic but would want the same index treatment to be comfortable on the largest sites.

**Correction found in M4, and it was the largest fault so far.** A migrated prototype carried only `legacy_converter::fields_inherited_in_v5()`, which is `extra_question_fields_static()` less `noninherited_fields()`. That subtraction looks like "what a prototype supplied" and is not: `noninherited_fields()` says which controls the authoring form hides behind its *Customise* checkbox. Template parameters, UI parameters and support files each reached a question by their own dedicated mechanism — `evaluate_merged_parameters()`, `evaluate_merged_ui_parameters()` and `get_files()` — so they are absent from that list while being fully effective at run time.

So migrated prototypes silently lost their template and UI parameters: on the development site, 12 prototypes' template parameters and 25 prototypes' UI parameters, reaching **11,883 of 12,346 questions**. The lost values were not decoration — `wrapper_src`, which tells the scratchpad UI where to find its wrapper, and the `isdirected` and `isfsm` flags of the graph UI.

**Why nothing caught it.** The fault was latent, not live: `evaluate_merged_parameters()` and `evaluate_merged_ui_parameters()` still read the legacy prototype *question*, so behaviour was correct and remained correct through M4's first three increments. It would have become live in the increment that moves the collected fields onto the chain, at which point 96% of the site's questions would have lost their UI configuration at once. The verifier could not see it either, by construction: decision 3 excludes support files from comparison, and the collected fields are compared as each layer's raw strings rather than as merged output, so a prototype contributing nothing where it should contribute something is invisible to it.

**The lesson is about the premise, not the code.** Three separate places had written down that a prototype's value for these fields "was ignored by CodeRunner 5". It was a plausible reading of `noninherited_fields()` and it was wrong, and no test could contradict it because every test encoded the same assumption. What found it was reading the live data before building on it — the migrated prototypes had zero template and UI parameters where the CodeRunner 5 rows had plenty.

Fixed by `legacy_converter::fields_supplied_by_v5_prototypes()`, with the language and per-try settings carried only alongside actual parameters, since alone they describe nothing. Three tests pin it. The existing data was repaired by re-running `install_builtins()` and `snapshot_user_prototypes()` with the corrected converter — 2 built-ins and 41 user prototypes gained a version 2 — which is exactly the recovery route decision 8 reserves for this case, and needed no backup.

**Exit, met:** the migration is idempotent, re-running converts nothing; it changes no existing column, which a test asserts field by field; an unresolvable question is left with a null `prototypeid` and still gets its overrides document, so it is recorded as broken rather than silently acquiring someone else's prototype; and verification reports zero differences across every question on the development site.

### M4. Switch the run-time path

`get_question_options()` and `qtype_coderunner_question::get_prototype()` resolve from `prototypeid` and `overrides`. Resolution stays inside `get_question_options()`, where the `questiondata` cache already covers it, and carries the per-layer data the collected fields need into `$options` with it, so that nothing on the per-attempt path reads a prototype table. There is no resolved-settings cache in 6.0. See decisions 15 and 16.

**There is one resolution path, not two.** A question whose `prototypeid` is null is broken and reports itself as broken, which is what the design already specifies for questions the migration could not resolve ("stored without a prototype and stay broken", design section 10) and is how a missing prototype presents today. Name-based lookup survives only in the migration and in legacy import and restore (M5) — boundary code that runs once per question, never on the run-time path. The legacy resolver of M1a is scaffolding and is not shipped as an alternative.

**Reaching the resolved settings from existing code.** **39** of the resolved settings are public properties of `qtype_coderunner_question` today — the registry's 44 fields less `supportfiles` and the four test case field switches, which are not columns — read as `$question->template` on **about 210 lines of non-test code** and a further 260 in the test suite. The non-test sites are concentrated: `question.php` 53, `renderer.php` 45, `classes/jobrunner.php` 23, `edit_coderunner_form.php` 12, `questiontype.php` 5. (An earlier draft said 42 properties and 319 lines; both were counted loosely and are corrected here.) In CodeRunner 6 those values live in a `question_settings` object, so the three options are to rewrite every call site, to keep the properties and copy them off the settings object at load time, or to delete the properties and delegate through `__get`.

M4 takes the third, staged towards the first:

- The 39 properties are removed and `__get` resolves the name through the registry, so an unknown name throws instead of evaluating to null as it does today. No call site changes.
- `@property-read` lines are **generated from the registry** into the class docblock, with a test asserting they match `field_registry::all()`. Without them `__get` costs IDE completion, type checking and static analysis; generating them means they cannot drift from the field list.
- `__get` gains a `debugging()` notice when convenient, call sites are converted to `$settings->get(...)` as each file is touched for other reasons, and `__get` is deleted when the count reaches zero. Completing that is V7 work.

The explicit form is the better end state. It is staged rather than done at once because those 210 sites sit almost entirely in code the prototype change does not otherwise touch, so rewriting them would put risk into the most stable part of the plugin during its largest release, and because a 210-site commit is not reviewable whereas file-by-file conversion is.

**Built so far.** The columns are carried everywhere a question is written or read as data, which had to come first because `get_question_options()` cannot resolve from columns it does not load:

- `prototypeid` and `overrides` added to `extra_question_fields()` **and** to `noninherited_fields()`. The second is not optional: without it `clean_question_form()` nulls both on every save, because it nulls any inherited field that arrives blank, and `set_inherited_fields()` copies a prototype question's values over them.
- `qtype_coderunner::set_prototype_reference()`, called from `save_question_options()` immediately after `clean_question_form()`, derives both columns from the question's CodeRunner 5 columns. It must run there and not earlier: cleaning is what makes a null column mean "inherited", which is precisely the converter's input contract. Its rules match `question_migrator` deliberately, and a test asserts a question saved after the upgrade needs no migration.
- `qtype_coderunner::resolve_prototype_id()` and `prototype_repository::find_by_name_for_course()` do the name lookup. A name is unique across a course's prototypes and all site prototypes, so it returns at most one and needs no tie-break.
- Moodle XML **import** needed nothing: `qformat_default::importprocess()` calls `save_question_options()` directly (`question/format.php:513`), after the question, bank entry and version rows exist, so an imported question resolves its prototype by name like any other save. Moodle XML **export** blanks both columns on the exported copy, since a local id in a shareable file is at best meaningless.
- Restore nulls `prototypeid` as the deliberate stub of decision 17, and `/options/prototypeid` is excluded from the identity hash.

Two things found while doing it. `clone $question` in `export_to_xml()` is shallow, so `options` was shared with the caller and every "export only" change leaked back into the live question; options is now cloned too. And the migrator's own tests had to be changed to null the two columns before migrating, because a fixture saved through the form now arrives already converted — a test of the migration would otherwise pass without the migration running.

**The three write prerequisites dissolve into `__set`, and that is the whole trick.** Built, and the plan here was wrong about what it would cost. The concern was that `__get` fires only for *undefined* properties, so any assignment to one of the 39 names would create a real property that shadowed `__get` for the rest of the request — making `twig_all()`, `make_question_from_form_data()` (`edit_coderunner_form.php:1762-1774`) and `initialise_question_instance()` blocking prerequisites, each needing to be rewritten before the properties could go.

Defining **`__set`** removes all three at once. A write to a field name is intercepted and lands in the field values, so there is no property to shadow with and no call site to change. A write to anything else keeps the dynamic-property behaviour the authoring form depends on — it assigns every submitted form field, most of which are not question fields at all — so `#[AllowDynamicProperties]` stays rather than being a prerequisite. Removing it is V7 tidying, not a condition of this milestone. `twig_all()` likewise needs no change: its assignments now land in the field values, so the mutation is contained without having to return a new settings object.

**`__isset` is required, not optional**, and this part was right. `initialise_question_instance()` copies an option onto the question only when `isset()` says it is absent, and `classes/jobrunner.php:81` tests `empty($question->prototype)`. It returns true exactly when the value is not null, which is what `isset()` reported when these were declared properties. `__get` delegates an unknown name to `question_definition::__get()` (`question/type/questionbase.php:156`), which serves `latestversion` and returns null for a name nothing knows — the same as reading an undefined property did before. It does not throw: the plan's "an unknown name throws" would have to be reconciled with core returning null there, and nothing yet needs it.

**Two of the fields had property initialisers** — `answerboxlines = ''` and `validateonsave = 1` — and code reads them before a question is loaded, so those values are kept in a constant and served when nothing has set the field. Without this the two silently become null.

**What `__get` cost, and it was not the call sites.** No call site needed changing, as predicted. What did break was code that iterates a question object's *properties*, because the 39 are no longer among them:

- `export_to_xml()` cleared an inherited field by iterating the prototype object with `foreach ($row as $field => $value)`. It now iterates the inherited field names and reads each through `__get`. The rewrite also fixed a live hazard beside it: `get_prototype()` returns an *array* of candidates when a name is ambiguous, and the guard tested only truthiness, so the loop ran over the candidate list; it now tests `is_object()`.
- Two test fixtures built a question with `make_question()` and handed it to `save_question()` as the editing form. Production never does that — the form is always plain form data, and `questiontypebase::save_question_options()` reads it with `property_exists()` — so the prototype was saved without its template, time limit or template parameters, and five tests failed for that one reason. The base test case gained `form_data_from_question()`, which flattens a question into form data, and both fixtures use it.

This is the general lesson for the rest of the conversion: `__get` is transparent to anything that *reads a named field*, and invisible to anything that *enumerates properties*. The second set is small and findable, but it is where the work is.

**Resolution switched, and the whole suite passed unchanged.** `get_question_options()` now calls `resolve_inherited_fields()`, which builds the chain through `prototype_repository::chain_for()` from `prototypeid` and the question's `overrides`, and writes every resolved inherited field into the options object. Downstream sees the same flattened options it always has, so no call site changed and 221 tests passed with no edit to a single assertion — which is the result M3's verifier predicted, since it had already shown all 12,346 questions resolving identically both ways.

Four details that were decisions rather than mechanics:

- **`prototypeid` is the only authority on whether a question resolves.** A null one means broken, and the CodeRunner 5 name lookup is deliberately not consulted as a fallback, since a second resolution path is what this release removes. A chain that throws — a missing prototype, or parent links forming a cycle, both of which bad restored data can produce — is treated the same way.
- **Only `INHERITED` fields with a column are written.** Instance fields keep their own columns, collected fields are merged per layer rather than resolved to one value, and a field with no column is not part of the options object.
- **`customise`, which the CodeRunner 5 form still needs, is computed from provenance** — whether the question's own layer supplied the value — but only over `legacy_converter::fields_inherited_in_v5()`. Over the whole field set it would report every question as customised, because the migration pins twenty fields on every one of them.
- **`$question->prototype` is still loaded by name**, and only to merge the collected fields. That is the last use of the legacy lookup on this path, and it goes with the next increment.

`set_inherited_fields()` now has no run-time caller. What is left is the CodeRunner 5 form (`edit_coderunner_form.php:1788`, M7), the migration verifier, which calls it deliberately as its "before" side, and the test helper.

Whether this milestone also pins attempts to prototype versions is an open decision; see section 6. If it does, it additionally carries the `_prototypeversions` qt_var, the regrade detection and refresh of section 2, and the guard unit test including the `start_based_on` case.

**Exit:** the existing PHPUnit suite's **assertions** pass unchanged — its *fixtures* must change, because `tests/helper.php:1356-1393` builds question objects by direct assignment to about 25 of the 39 names and would otherwise shadow `__get` in every test, hiding the resolver from the very suite meant to exercise it — plus a test that `apply_attempt_state()` reads no prototype table (decision 16), a test that a null-prototype question presents as broken, and a before-and-after measurement of exam-start database cost against 5.x (decision 15). The question form is still the old one, deliberately. This is the highest-risk milestone and every form change stays out of it.

### M4a. The upgrade, end to end

Short, and the thing that makes a real course testable. Everything the migration needs exists — the question type's upgrade step adds `prototypeid` and `overrides` at version `2026110600`, and the manager's `install.php` queues the task that fills them — but the *delivery* has never been exercised. On the development site the prototypes were installed by running the task directly, not by the path a real site takes.

Three faults stand in the way, all found by looking at the site rather than the code:

1. **Cron is not processing adhoc tasks there.** Nineteen copies of `qtype_coderunner_setup_question_prototypes` are queued and unrun, the oldest from 6 April 2026. So the queue-on-install, run-on-cron mechanism the whole migration depends on has never actually been observed working.
2. **`update_question_types()` was called unconditionally** — at the end of `db/upgrade.php`, outside every version guard — so every plugin upgrade queued another copy of that task. That is where the nineteen came from. It cannot simply be deleted: the CodeRunner 5 form resolves prototypes by name against the prototype *questions* it installs, so it has to survive until M7 replaces the form. **Fixed** by passing `$checkforexisting` to `queue_adhoc_task()`, so a duplicate is not queued while one is still pending.
3. **The manager has no re-queue path.** `install.php` queues the migration task only on a fresh install, so a site whose task was lost, or which installed the manager before the task existed, has no route back. An upgrade step that queues it when the prototype tables are empty gives one.

**Adding a column to `extra_question_fields()` requires a version bump, and this bit for real.** The `core/questiondata` application cache holds the options object, built from whatever that method listed at the time. `questiontypebase::initialise_question_instance()` then reads *every* field in the current list off it (`question/type/questionbase.php:1027` region), unconditionally. So a cache entry written before a field was added makes every subsequent question load warn `Undefined property: stdClass::$overrides`.

Only an upgrade purges that cache — `purge_all_caches()` runs at the end of `upgrade_plugins()` (`lib/upgradelib.php:1871` and nearby). Adding the two columns to the list without bumping `$plugin->version` therefore left a site whose schema was already current, so no upgrade ran, so the stale entries survived. The release is not exposed to this, because the schema step and the field-list change ship at one version and a 5.x site gets a single purge on the way through; but every development change to that list needs its own bump, and `admin/cli/purge_caches.php` is the manual remedy.

`$plugin->release` is set to `'6.0.0-dev'`. It had been left at `'5.10.9'`, which matters beyond tidiness: core compares release strings through `backup_release_compare()`, so a 6.0 backup claiming to be 5.10.9 would be mis-ordered against a real one.

**Done, and exercised on the development site's own 12,751 questions.** The fault above is fixed by `prototype_installer::queue_migration_if_needed()`, called from both the install step and every upgrade, which queues the task when the prototype tables are empty *or* a question still has a null `prototypeid` — a conversion that stopped part way, or a question restored from a pre-6.0 backup. Four tests cover the decision, because it is silent when wrong in either direction: too eager and every upgrade queues pointless work, too shy and a broken site stays broken.

Running the upgrade for real confirmed the whole chain, including both negative cases:

- the two plugin steps ran, and `moodle_needs_upgrading()` went false — which matters more than it sounds, because `\core\cron::run_main_process()` refuses to run *anything* while an upgrade is pending (`lib/classes/cron.php:70`), so a half-finished upgrade silently stops cron altogether;
- exactly **one** prototype-setup task was queued, not another nineteen, so the duplicate check holds;
- **no** migration task was queued, the recovery check correctly finding nothing to recover;
- cron then ran the queued task and drained the queue.

A real question loaded through the question bank resolves a three-layer chain, a 55,000-character inherited template, twelve support files merged along the chain, and — the test that matters for the correction recorded under M3 — a question declaring no UI parameters of its own receives all four of its prototype's, `wrapper_src` included, with the right UI plugin.

**Exit, met: a pre-6.0 clone upgrades to exactly the state the live site is in.** The development database was cloned, the two new columns and their index dropped, the manager's tables and its version rows removed, and the question type's version rolled back to `2026091501`. That clone then upgraded, ran cron, and migrated:

- the question type's `2026110600` step added the columns to 13,213 rows in **2.12 seconds**, so the step was exercised rather than skipped;
- the manager installed from scratch and its install step queued the migration task;
- cron ran it: **19 built-in prototypes created, 53 user prototypes created, 4 skipped** as same-name duplicates with the reason given, then **12,346 questions converted and 405 left broken** — the same counts as the live site, and the same prototype names behind the broken ones;
- comparing the two databases row by row, **not one of the 13,213 questions has a different overrides document**, none resolved in one and not the other, and both carry the collected fields on the same 18 and 38 prototypes.

So a migration run from scratch reproduces a migration run incrementally, which is the property the whole additive design rests on.

**One trap worth knowing for anyone repeating this.** Rolling back the versions recorded in `config_plugins` is *not* enough to make Moodle notice: `moodle_needs_upgrading()` compares `$CFG->allversionshash` against a hash of the **code's** `version.php` files (`lib/moodlelib.php:7797-7827`), and returns early without looking at the database at all. With the code unchanged the hash matches and the upgrade is declared unnecessary. The row has to be deleted from `config` as well. A real upgrade is unaffected, because there the code does change — this is purely an artefact of simulating one, and the reason the first attempt reported "No upgrade needed. Thanks for coming anyway!".

**Exit:** a clone of the development site, restored from a pre-6.0 database, upgrades through the plugin-check page with cron running normally, the migration task runs itself, the verification script reports zero differences, and a question in a real course renders and grades. That is the first point at which an author can be let near it.

### M5. Backup, restore, import and export

**Moved to last of the 6.0 work (decision 19).** Much of what made this urgent is already handled by M4's boundary code: Moodle XML import resolves a question's prototype by name through `set_prototype_reference()`, export carries no local id, and restore resolves by name too. What remains genuinely outstanding is a course backup carrying the prototypes themselves, and id- and uuid-based matching for the cases a name cannot settle.

**What the identity hash is for, and why this milestone is not a tidying exercise.** The hash exists to stop a quiz duplication from duplicating every question behind it. Moodle changed quiz duplication to match a backed-up question against an existing one by a hash the question type supplies, and until a question type supplied one correctly, duplicating a single quiz copied the whole question bank. CodeRunner lived through exactly that: the change went unnoticed here until sites reported their question banks growing exponentially, and many sites had an explosion before CodeRunner was updated. The 410,000-question site in the implementation notes is a survivor of it rather than a site with 410,000 questions anybody wrote: it now reports 560,000, and its teacher has confirmed the cause (open question 27).

So the exclusion list is load-bearing, not cosmetic: a field wrongly left in makes two identical questions hash differently, and a restore that cannot match them makes copies. Treat anything in this milestone that touches the hash as a change with a known, observed failure mode.

**Done, and pulled forward out of this milestone: `overrides` is out of the hash, because leaving it in re-armed the duplication bug.** Decision 17 kept `overrides` in the hash deliberately, since it is content rather than an id. Measured against real questions on the development site, that choice broke matching in three ways, and the first is the one that mattered.

- **A pre-6.0 backup restored into a 6.0 site matches nothing.** The backup has no `overrides` element; the database side has one. Core's hash is a sorted multiset of *values* (`generate_question_identity_hash()` walks the question with `array_walk_recursive` and discards the keys), so one extra value changes it. Question 31520 hashes `a720fdef…` from the database and `e9ac0b3d…` as a pre-6.0 backup describes it. No match means restore creates a copy — of every question in the backup. That is precisely the mechanism that built the 560,000-question bank discussed in open question 27, and 6.0 would re-arm it for any site that restores an old course or quiz.
- **Key order alone changes the hash.** The same overrides document with its keys reversed hashes `bfdf5d39…`. Core's value sorting does not help, because `overrides` is a single string value rather than a structure it can walk into.
- **Line endings inside the JSON change the hash.** Question 31519, with 152 KB of overrides, hashes differently with CRLF inside the document. Core *does* normalise CRLF, but only for a value that is text containing it; the newlines inside the JSON are escaped two-character sequences, so the normalisation never sees them.

**So `/options/overrides` joins the exclusion list, for as long as the legacy columns are written.** Those columns already carry the same content — decision 26's inverse converter writes them from the overrides — so the JSON was redundant in the hash while costing all three failures above. One line of `define_excluded_identity_hash_fields()`, and the same check on the same question now reports both sides as `e9ac0b3d…`: a pre-6.0 backup matches what is in the bank.

What excluding it gives up is one degenerate case: a question that overrides a directly-read field to the value another question inherits has identical columns and so hashes alike. The two behave identically for every student, and CodeRunner 5 matched them too, so restore reusing one for the other is right rather than merely tolerable.

**Six tests, and half of them check the opposite failure.** Excluding too much would make every question match, and a restore would then quietly reuse one question in place of another — the same silence in the other direction. So beside the three cases above there are checks that a changed template and a changed question text still change the hash, which is what says the exclusions have not reached further than intended.

**Pulled forward rather than done here**, because the risk did not keep: the trigger is restoring any pre-6.0 course or quiz backup into an upgraded site, which is an ordinary thing to do at the start of a teaching year, and M5 is last in the order. The rest of this milestone's hash work — the legacy conversion in `convert_backup_to_questiondata()` and the scenario tests — stays here.

It comes back into the hash in **phase 4**, when the legacy columns go and it becomes the only record of what a question overrides. By then it must be canonical — keys sorted, line endings normalised where the JSON is encoded — and pre-6.0 backups will have aged out. Canonicalising is cheap in itself but rewrites the `overrides` column of every question, so it is phase 4's work and not a patch to slip in beside it.

**A core trap found in the writing.** `generate_question_identity_hash()` clones the question it is given, but the clone is shallow: `$questiondata->options` is the same object, so removing an excluded field mutates the options of the object you passed in. Nothing in core is harmed by it — `restore_dbops` hashes each question once and then keeps only its id — but anything that hashes a question and then reads its options back will find them altered. Pass a freshly loaded question each time.

**The identity hash has never included inherited values, which narrows this milestone.** The hash is built from `get_question_options()` output on the database side, but the caller sets `export_process = true` first (`backup/util/dbops/restore_dbops.class.php:728-730`), and CodeRunner skips `set_inherited_fields()` on exactly that flag (`questiontype.php:452`). So both sides of the comparison have always used the question's own raw columns, and the existing exclusion list already covers the two things `get_question_options()` adds, `customise` and `prototype`. The identity-hash work here is therefore confined to the new columns; see decision 17 and the revision above.

**Also pulled forward: a pre-6.0 question is converted as it is restored.** The second piece of M5 to come forward, and for the same reason as the first — the trigger is restoring an old course, which is an ordinary start-of-year action, and M5 is last in the order.

The restorer resolved a question's prototype by name and left its overrides document null. That state does not read as *not converted yet* to anything downstream; it reads as *overrides nothing*, because `resolve_inherited_fields()` decodes a null document to an empty override set and then writes every inherited field from the chain onto the options object. So the sixteen fields CodeRunner 5 read straight from the column — the penalty regime, the answer box size, the attachment settings, all-or-nothing and the rest — were replaced by the prototype's. The question rendered and graded perfectly well with settings that were not its own, which is the kind of failure the identity-hash work above is also about: silent, and discovered by someone's marks being wrong.

Demonstrated on the existing `backuptester_V5.0.3.mbz` fixture, with a `java_class` prototype installed as a 6.0 site has:

| Field | The question's column | What it resolved to |
| --- | --- | --- |
| `penaltyregime` | `0, 10, 20, ...` | `10, 20, ...` |
| `answerboxlines` | 25 | 18 |
| `template` | null, meaning inherited | the prototype's, which is right |

**The obvious alternative was to let the migration task find it**, which is attractive because both the task's criterion and the migrator's own select on `overrides IS NULL` — precisely "arrived from a pre-6.0 backup" — and because it reuses tried code for both halves. It is not safe, for two reasons. The window is not short: nothing queues that task except the manager's install and upgrade steps, so on a site that is not being upgraded the questions stay wrong indefinitely. And the window is not visible: a question with a resolved prototype and no document looks resolvable and resolves wrongly, where a question with *neither* would report itself broken.

So the conversion happens in the restore, by the converter the migration itself uses — `legacy_converter::question_overrides()`, per question, exactly what the task runs in bulk. There is no window rather than a short one, and the task's sweep stays as the recovery path for a site restored on an earlier build. Moodle XML import already did this correctly, through `set_prototype_reference()`.

**And the sweep is needed after all, which the first reading of this got wrong.** The argument for converting during the restore was that it made the migration task's sweep unnecessary. It does not, because of what a backup carries: a pre-6.0 course brings its own prototype *questions*, and those become prototypes in the manager only when the install task runs. So a restored question of a type the course owns is converted correctly and still has nothing to point at — `find_by_name_for_course()` searches the course's own scope and the site, and the name is in neither yet. Every question in a restored course built on that course's own prototypes arrives broken.

The task already fixes both halves in the right order: `snapshot_user_prototypes()` creates the prototypes, then the migration resolves the questions. Two things stopped it.

- **The migration selected only rows with no overrides document**, so a restored question — which now has one — was skipped for ever. The selection takes a null prototype id as well, and a row that already has a document **keeps it**: only its reference is resolved. That is what the restored question needs, and it preserves the one case where the two converters are not inverses, an author clearing a pinned field's override.
- **Nothing asked the task to run.** It is queued by the manager's install and upgrade steps alone, so on a site that is not being upgraded the restored course stayed broken indefinitely. The restore now asks for it directly, through `prototype_installer::queue_migration()`, and only when a question actually failed to resolve.

`queue_migration_if_needed()` is deliberately **not** given the new criterion. A real site has hundreds of permanently broken question versions — 405 on the development site — so asking "is any prototype id null?" there would queue the task on every upgrade for ever. Nothing in the data distinguishes a question waiting for its prototype from one that will never have it, which is why the caller that knows says so instead of the query guessing. The consequence is that a broken question is re-examined on every sweep, which is cheap and honest.

**Two more faults the reading turned up.** A legacy prototype question was being given a prototype id, which is meaningless for a question that is not a question with a prototype; it now gets neither column, which is what the save path already decided. And emptiness is tested rather than presence, because Moodle backup writes a null column as an empty element and the restore carries it through as `''` — which `json_decode()` reads as nothing at all. That is the same trap the Moodle XML importer set for the question form, where it was solved with an explicit marker; here testing `=== ''` is enough.

Three tests, two of which fail without the fix. What is asserted is the resolved values rather than that the restore completed, because the restore completed before too.

**The question backup needs a portable prototype identity, not just `prototypeid`.** The case that decides the format is a quiz backup from course A restored into course B on another site, where the prototype was never in the backup because it lives in course A's bank or at site level. There is no id mapping to look up, so the question element carries the prototype's **uuid** as well as its id: the id resolves a same-site restore directly, and the uuid finds an existing copy on another site through `find_by_uuid()`. The name is not carried as a new element, because `coderunnertype` already holds it for as long as it exists (decision 18).

The uuid is not a column of `question_coderunner_options`, so it cannot travel through `extra_question_fields()` the way `prototypeid` does. It is added by changing the options element from `set_source_table()` (`backup_qtype_coderunner_plugin.class.php:63`) to `set_source_sql()` with a left join to the prototypes table, which is a change to the backup format rather than to the column list. Because it is computed at backup time it is current by construction, which `coderunnertype` is not.

**Done, 23 November: the manager's restore side, and why name fallback stays.** The course backup wrote prototypes and their whole version history into `course.xml` and nothing read it back; `restore_local_coderunner_manager_plugin` now does. An arriving prototype is matched by uuid anywhere on the site and **reused, never copied** -- which is what keeps it consistent with the question side, since `restore_qtype_coderunner_plugin::resolve_prototype()` runs in the root task and prefers the backed-up id when the uuid agrees, so on a same-site restore the questions are already pointing at the originals before this code runs. Copies would be orphans. (**Superseded 28 November**, below: the question side no longer resolves anything while the questions are being read, and `resolve_prototype()` is gone. Reuse still keeps the two sides consistent, but by a stronger route -- it is recorded as an id mapping, and the mapping is what the question side resolves through.) Only when there is no match is the prototype created, in the target course, with its version numbering as backed up and each version's `overrides` kept as the exact stored JSON -- `prototype_repository::restore_prototype()`, so that every write to the two tables still goes through the repository. A name that clashes is suffixed by `free_name()`, generalised out of `stock_name()`, rather than failing a restore that is otherwise fine.

Three things the writing turned up, none of them guessable from the plan:

- **The backup carried no way to identify a parent.** A version's `parentid` is a local id, and a parent that is a built-in or Site defaults is deliberately *not* in the backup, so there was nothing to resolve it by. The version element now carries `parentuuid` and `parentissitedefaults` as well. A built-in's uuid is derived from its canonical name (decision 23) and so is the same on every site; Site defaults needs the flag instead, because `ensure_site_defaults()` creates it with a **random** uuid, so the target's own copy carries a different one and only "this is the Site defaults prototype" crosses a site boundary.
- **The backup annotated no files at all**, so a restored prototype would have arrived without its support files -- `__pystylechecker.py` among them, which is the same failure this day's other work was about. Annotated on the *version*, since the file area's itemid is a version id. One limitation falls out of core and is recorded rather than worked around: the context a file annotation searches is fixed when the structure is defined (`backup_structure_processor::process_nested_element()` takes `VAR_CONTEXTID` for every row), and a prototype's files live in its own course's context, so **an out-of-course ancestor's files do not travel**. It costs nothing in the cases that matter, because such an ancestor is matched by uuid on the target and keeps the files it has; only a cross-site restore of a chain whose ancestor is absent there lands a prototype without files. Closing it means not scoping prototype files by course, which is a migration and belongs with phase 4.
- **A grouped path element only receives children whose paths are also declared.** The parser produces a chunk only for a path it has been told about, and a grouped parent accumulates its children from those chunks, so declaring just `/prototypes/prototype` delivered the prototype with no `versions` at all -- silently. Core's one grouped example, `block_rss_client`, declares its children for exactly this reason.

**Linking is narrowed to the prototypes the restore brought.** The root task restores questions before the course task restores prototypes, so a question built on its own course's prototype is stored broken and only `after_restore_question()` can fix it. That stage matches by name -- the same rule that failed earlier, retried -- but **only over the prototypes this restore created or reused**, read back from the `backup_ids_temp` mappings. The question type's resolver searches a course's and the site's whole scope, which is right when a question is saved and wrong here: it would let a cross-site restore link every question to an unrelated site prototype that merely shares a name.

**The name fallback in `resolve_prototype()` is kept, after review on 23 November.** Dropping it when a uuid is present was proposed and rejected, and the author's objection is the decisive one: a quiz-only restore (`TYPE_1ACTIVITY`) has no course task, so `define_course_plugin_structure()` never runs, nothing restores a prototype at all, and the name is the only route there is. Removing it would break this milestone's seventh exit scenario outright. (**The decision stands; this reason for it does not.** The question connection point, built since, carries a quiz backup's prototypes, so a quiz-only restore does map them. The reason that stands is recorded with the 28 November entry below.) The cases where the fallback is safe were checked rather than assumed: same-site restores never reach it, because the uuid matches; a built-in always resolves by uuid; and a course-owned prototype restored into a *new* course has nothing to collide with, because `find_by_name_for_course()` sees only the target course's own scope and the site's.

What that leaves is one narrow exposure: a cross-site restore where the backup's uuid is absent on the target **and** the target has a *site-scoped* prototype of the same name from a different lineage. The question is then linked to that prototype and graded against its template. Deliberately not closed: the author's reading is that an edited site prototype should only be tweaking memory limits and timeouts, which a check of the restored course picks up.

**The other half of that exposure is gone as of 28 November**, and the test that pinned it (`backup_restore_test::test_a_clashing_name_is_suffixed_rather_than_refused`) now asserts the opposite. It was a *prototype in the backup* whose name had to be suffixed on arrival: the question remembered the name it no longer carried, so neither the resolver nor the linking stage could reach it. Resolving through the id mapping reaches it by construction, because an id survives a rename where a name does not -- which was also the fix this paragraph proposed by another route, recording each question's backed-up uuid. What remains above is only the case where the backup carries no prototype to map.

One premise worth correcting while it is fresh, because it shaped that discussion: **a prototype in another course travels only if it is an ancestor** of one of the backed-up course's own. `prototypes_for_course()` skips anything whose `courseid` is not the course being backed up, and only `collect_with_ancestors()` reaches outside it. A borrowed, non-ancestor prototype travels only through the question connection point, which was the next increment then and is built now (`test_a_borrowed_prototype_travels_with_the_question`).

Four tests, round-tripping a real course through `backup_controller` and `restore_controller`: same-site reuse, cross-site creation with history and files and the linking stage, a chain restored as a chain, and the name clash above. The cross-site cases are simulated by taking the backup and then deleting the course and the prototype, which leaves the site in the state another site is in -- holding the backup and nothing it refers to.

**Done, 23 November: plain Moodle XML export derives its legacy columns from the chain** (decision 32's paragraph on derived legacy columns). It calls the save path's own `set_legacy_columns()`, so there is one derivation and export cannot drift from what save writes, and dropping the columns in phase 4 will not move the format.

**What it replaced was wrong today, not merely dated**, which the decision's phase-4 framing rather understates. Export looked the prototype up by name among CodeRunner 5 prototype *questions* and then nulled every field whose value equalled the prototype's. Three consequences, all live:

- **A prototype created in the manager has no such question**, so the lookup returned null, nothing was nulled, and the row went out verbatim — every inherited value written as though the question pinned it. The question arrived at the far end fully specified and no longer following the prototype it names. This is the ordinary case for any prototype made since M6 shipped the editor.
- **Where the lookup did succeed it nulled too much.** The comparison covered the fields CodeRunner 5 read *directly*, which 6 deliberately pins on every question; those were exported blank and came back inherited, quietly taking the importing site's value in place of the author's.
- **It can throw.** `get_prototype()` reaches `prototype_contexts()`, which raises *no system-level question bank found* when there is none — and section 3.9 records that banks do not exist on every site, which is why the new `export_test` fixture hits it when the derivation is disabled. Export had no business being able to fail that way.

The CodeRunner 5 comparison survives in `blank_inherited_fields_from_prototype_question()`, reached only by a question with **no** overrides document. On a real site there is no such question — the migration wrote one for every row and the save path writes one for every save — so nothing in production goes there; what does is `tests/helper.php`, which builds its questions from the prototype *questions* `update_question_types()` installs. It goes when the helpers get real prototypes in the manager, which the removal inventory already records as one job with removing `update_question_types()`. Removing it now would leave the helpers exporting every inherited value, which is exactly what `prototype_test::test_export()` catches, and that test is worth keeping alive.

Three tests in `tests/v6/export_test.php`, over a prototype that exists only in the manager: an inherited field is written empty, an overridden one is written with its value, and neither CodeRunner 6 column is written. The golden-XML `prototype_test::test_export()` is unchanged and still passes, which is what says the helper path still behaves as it did.

**Found and fixed, 23 November: carrying the prototype uuid had re-armed the duplication bug.** The worst kind of regression this milestone can produce, found by asking what was left for `convert_backup_to_questiondata()` to do and discovering the answer was *undo today's other change*.

`convert_backup_to_questiondata()` exists for one purpose: to build the object `generate_question_identity_hash()` hashes (`restore_questions_parser_processor::dispatch_chunk()` is its only caller). It merges the whole `coderunner_options` element onto the question. Adding `prototypeuuid` to that element, so a cross-site restore could find its prototype, therefore put the uuid on the **backup** side of the comparison — and the uuid is not a column, so `get_question_options()` never puts it on the **database** side. Core reduces a question to a sorted multiset of its *values*, so one extra value on one side changes the hash. **No 6.0 backup matched anything**, and a restore that cannot match copies: every question in the backup, every time. That is the mechanism behind the 560,000-question bank in open question 27, re-armed eight hours after the exclusion list was written to disarm it.

Excluded, for the same reason as `prototypeid` beside it: both are pointers at a prototype rather than anything about the question, and `coderunnertype` already carries the prototype's name as content. Two tests, each verified to fail without the exclusion — one on the hash itself, and `backup_restore_test::test_duplicating_a_quiz_does_not_copy_its_questions`, which duplicates a real quiz through `formatactions::cm()->duplicate()` and counts the CodeRunner questions before and after. **That second one is the regression test this milestone says the duplication bug never had**, and it belongs in the suite permanently rather than being a check done once.

The general lesson, which is cheap to state and was expensive to learn twice in one day: **any new element on the question side of a backup changes the identity hash unless it is excluded**, because the database side is built from columns and `extra_question_fields()` alone. A backup element that is not a column is, by construction, asymmetric. Adding one is a change to the matching behaviour whether or not that was the intent.

**Done, 23 November: the question connection point.** The course point writes only the prototypes a course owns plus their ancestors, so a prototype borrowed from another course's bank had no way out of a backup -- and a quiz-only backup (`TYPE_1ACTIVITY`) has no course task at all, so for that shape the question point is the *only* source of prototype content there is. Both points now write the same shape, from one `build_prototype_subtree()`, and the restore reads one set of paths for both.

**The mechanism, which the earlier note said to work out before writing code.** It turned on three facts about the backup API, none of them in the plan:

- `set_source_array()` is evaluated **once**, at structure-definition time, so it cannot vary by question. Only `set_source_sql()` with `VAR_PARENTID` can. There are four `set_source_*` methods and no callback among them.
- **Write-once is expressible in SQL**, because `annotate_ids()` writes as the element is written: `backup_structure_processor::process_final_element()` calls `$final->annotate()` immediately, so the next question's query already sees the previous one's rows. The source therefore filters on `NOT EXISTS` against `backup_ids_temp` and the prototype's id is annotated under the same item name the course point already inserts, so a course backup never repeats what `course.xml` holds. This is not tidiness: the source runs once per question, and a single `overrides` document is 152 KB on the development site, so fifty questions sharing a prototype would be measured in hundreds of megabytes.
- The **chain walk is bounded, in SQL**, as a UNION of one term per level generated in a loop -- two joins per level, because a prototype's parent is recorded on its *current version* rather than on the prototype. A recursive CTE is not portable across Moodle's databases and a PHP walk cannot vary by question. `MAX_CHAIN_DEPTH` is 8: the design warns an author past about four levels, so eight is generous for anything built on purpose, and a deeper chain loses only its topmost layers, and only on a cross-site restore. Built-ins and Site defaults are *excluded* rather than stopped at, which selects the same set -- everything above a built-in is itself a built-in or Site defaults, the installer having created those chains -- and is the more robust of the two.

A plan the restore made easier: because the restore reuses by uuid, **writing a prototype twice is harmless**, which demoted write-once from a correctness requirement to a size optimisation. That was the reason for building the restore side first and it held.

Four tests, each verified to fail when the question point's source is emptied: a borrowed prototype travels with its question; a borrowed *chain* travels whole; a prototype shared by three questions is written once, asserted against `questions.xml` itself; and a quiz-only backup carries its prototypes, restored with `TARGET_CURRENT_ADDING`. The manager's suite is 163 / 696.

**Done, 24 November: Moodle XML carries the chain, both ways.** `v6\chain_transport` writes
`<prototypeuuid>` on every question and `<prototypechain>` in the first question of a file that
needs it, and reads both back; `import_from_xml()` hangs the uuid and the chain on the question
object, because `save_question_options()` -- which resolves them, adopting on a uuid match and
creating what the file defined, parents first -- is given no format object to ask. The per-file
record of what has been written is keyed by the `qformat_xml` object, since that is the only thing
that identifies one file: the question type instance behind the calls is the single one
`question_bank::get_qtype()` hands out for the whole request.

Two things learned in the writing. **`qformat_default::error()` is protected**, so the
implementation notes' instruction to report a missing prototype with `$format->error()` was never
possible; the refusal instead raises the public `importerrors`, which is what the stop-on-error
gate reads, and sends its message through `\core\notification::error()`. And **a uuid match
deliberately reaches across courses** (`find_one_by_uuid()` falls back to any course's copy, as the
restore does), so a test cannot simulate a receiving site with a second course on the same site:
the first three import tests failed until they presented uuids the site had never seen.

Fourteen tests across `v6/chain_transport_test` and `v6/chain_import_test`: the definition written
once per file and again in a second export, a built-in ancestor named but not carried, a two-level
chain root first, support files out and back, adoption rather than duplication on a uuid match,
creation of a whole chain, the CodeRunner 5 shape still resolving by name, and an unsatisfiable
prototype refusing the import with nothing written.

**Done, 24 November: the CodeRunner 5 compatible prototype export.** `v6\legacy_prototype_export`
resolves a chain into one prototype question -- `prototypetype` 2, `coderunnertype` the leaf's
name, every inherited field set, both CodeRunner 6 columns blank -- and the manager offers it as
*Export for CodeRunner 5* on each row of the library, through `exportlegacy.php`. It is written
through `qformat_xml::writequestion()` rather than by hand, so the element set cannot drift from
what the importer at the far end expects; the question type's own `export_to_xml()` sees
`prototypetype` 2 and leaves the columns alone, which is what its legacy branch is for. The one
thing the reused writer cannot produce is the support files, since it looks in
`qtype_coderunner/datafile` under the question's own id while a prototype's files live in the
manager's area under its version's, so they are spliced into the `<testcases>` element the writer
always emits -- which is where CodeRunner 5 reads a question's files from. *Site defaults* is not
offered: flattened, it would arrive as a question type that defines nothing.

**Flattening the collected fields, corrected by the author the same day.** The first attempt
merged each layer's template parameters as documents, and he objected: template parameters are a
*program*, not a document. Only the language `None` means the text already is the JSON; Twig is
rendered in process against the attempt's seed, and every other language is evaluated on the
sandbox server, which is why the run time evaluates each layer in its own language and merges the
*results* (`question.php::evaluate_parameter_layers()`). An export has no seed, no sandbox, and no
business baking one attempt's values into a question type meant to be reused. So there are three
cases: nothing contributes and nothing is carried; **one** layer contributes and its parameters,
language and per-try flag travel verbatim, which is sound whatever the language because nothing is
combined, and is all but the rarest chain; **two or more** contribute and combining is possible
only where every one of them is `None`, so anything else is refused, naming the layer and its
language, on the library page rather than as an error page.

Looking for that found a second fault in the same method. **UI parameters are a document**, so
merging them is sound, but a layer counts only if the UI plugin in force at that point in the
chain is the one finally resolved -- parameters meant for the graph UI must not be handed to Ace,
which is the rule `evaluate_merged_ui_parameters()` applies and the first attempt ignored
altogether. Both merges now go through the run time's own `qtype_coderunner_util::merge_json()`,
so neither can drift from it.

A third fault, found by a test's own failure message: `qtype_coderunner_exception` takes a string
*identifier* and its placeholders and calls `get_string()` itself, so handing it a rendered
message produces `qtype_coderunner/<the whole message>` and a trailing `$a contents:`.

Eight tests, reading each file back through the same `import_from_xml()` a 5.x site would use,
since what matters is not the shape of the file but what an importer makes of it; the three
parameter rules were each checked to fail with their rule neutered. The download itself
was driven against the development site, which is the only way to exercise a page that ends in
`send_file()`: `PROTOTYPE_cpp_function.xml`, with `coderunnertype` `cpp_function` and
`prototypetype` 2.

**Done, 25 November: the seven exit scenarios, each with a test.** Where they live, and what each
one turned out to be about:

| Scenario | Test |
| --- | --- |
| Same-site course restore | `backup_restore_test::test_a_same_site_restore_reuses_the_prototype` |
| Cross-site course restore | `test_a_cross_site_restore_creates_the_prototype` |
| Quiz duplication | `test_duplicating_a_quiz_does_not_copy_its_questions` |
| Course copy | `test_a_course_copy_reuses_the_prototype` |
| Course import | `test_a_course_import_reuses_the_prototype` |
| Pre-6.0 legacy backup restore | the question type's `restore_test::test_restore_from_v5_0_3` over a real `.mbz`, with `test_a_legacy_backup_keeps_each_questions_own_settings` and `identity_hash_test::test_a_pre_6_0_backup_matches_the_question_it_describes` |
| Quiz borrowing another course's shared bank | `test_a_quiz_borrowing_another_courses_bank_keeps_its_prototypes` |

**A course import cannot double a question, and the first version of its test wrongly asserted
that it could.** *Import course data* restores with `TARGET_CURRENT_ADDING`, and core matches an
incoming question against an existing one only within one category -- but an import recreates the
backup's question *bank module* in the target, so the incoming question lands in a category of its
own. Measured rather than assumed: two imports leave two `qbank` modules, each with its own copy,
which is ordinary Moodle behaviour and not a CodeRunner fault. So the import test asserts what an
import does promise -- the prototype reused, the question resolving through it -- and the
duplication the identity hash guards is quiz duplication, which has its own test.

**Two things the scenarios needed that an ordinary restore does not.** A course copy is MODE_COPY
on both halves, and the restore controller refuses to be constructed without the copy data,
leaves a *file* rather than an unzipped directory, and needs `prepare_copy()` before a precheck
will run -- the sequence is `asynchronous_copy_task::execute()`'s, which is the only authority on
it. And each new test was checked to fail with its subject neutered, which found that the import
scenario exercises the *question type's* `resolve_prototype()` rather than the manager's course
point: neutering the manager's uuid reuse leaves it passing, and neutering the resolver fails it.
(No longer so since 28 November: resolution reads the mapping the manager writes, so neutering
either half fails the test.)

**The borrowed-bank scenario confirms the out-of-course file limitation**, which is now pinned by
an assertion rather than left out: the borrowed prototype's rows travel and its support files do
not, so `assertArrayNotHasKey` records the gap and will fail when phase 4's file scoping closes
it.

**And the legacy conversion in `convert_backup_to_questiondata()` is not needed after all.** Its
reason was that the conversion to overrides JSON changes the hash, so a pre-6.0 backup had to be
converted before the comparison. Excluding `/options/overrides` from the hash removed that
premise, and all three things the conversion was for are now covered without it: the hash matches
both ways (`test_a_pre_6_0_backup_matches_the_question_it_describes`), a real pre-6.0 `.mbz`
restores (`test_restore_from_v5_0_3`), and a restored legacy question keeps its own settings
rather than taking the prototype's (`test_a_legacy_backup_keeps_each_questions_own_settings`),
because the conversion happens in the restore step instead. Recorded here for the author to
contradict if he wanted it for something else.

**~~Still outstanding beside M5~~, built on 29 November:** the prototype *library* export and its import through the manager
(decision 32's "importing a newer release of a library updates each prototype with a matching
identifier, after showing the author what will change"). That is design section 9's, assigned to
no milestone. **The file format is now settled as decision 36** -- one file carrying both the
resolved CodeRunner 5 payload and the CodeRunner 6 chain, selected by checkbox on the library
page. What is still the author's is **what the import preview shows**.

The work decomposes into five pieces, in this order:

1. **Done, 27 November: one emitter.** `v6\legacy_prototype_export` is now `v6\prototype_export`
   (class, file and test renamed with `git mv`, so the history follows). `chain_transport` grew
   `write_for_prototype()` beside `write_for()`, so a prototype carries its chain through the same
   code and the same per-file state as a question -- which is what makes the deduplication cover a
   whole selection rather than one file's single question. `prototype_export::file_for()` writes a
   selection into one file and `file()` is a one-prototype wrapper on it. The selection is sorted by
   chain depth, so parents are written before children whatever order the boxes were ticked in; the
   leaf's own definition sits in the chain beside its ancestors, as a question's does.

   Three tests: both halves in one file, with the chain saying which layer owns what; parents-first
   ordering from a reversed selection; a shared ancestor written once while each prototype still
   stands alone for CodeRunner 5. Checked against real data too -- three of course 15's prototypes
   selected in the wrong order came out ordered, with four definitions for three prototypes, the
   fourth being the site ancestor carried once.
2. **Done, 27 November: the library page.** A checkbox per row, in a toggle group named *export* for
   the ones *Select all* covers and *shipped* for the built-ins it does not. The group names must
   not share a prefix: `getToggleGroupElements()` matches targets with `[data-togglegroup^=...]`, so
   *builtin* under *export* would be toggled with it. The togglers are `core/checkbox-toggleall`
   links with `data-checkall` 1 and 0, so *Select all* and *Select none* need no script of this
   plugin's; `data-toggle="toggler"`/`"target"` rather than the deprecated `"master"`/`"slave"`,
   which is safe back to 4.5 and so on every version CI tests. The *Export selected* button is
   **not** a `data-toggle="action"` element, which would disable itself until something is ticked:
   that watches one group, and a selection of built-ins alone would leave it disabled. An empty
   selection is refused by `export.php` instead.

   `exportlegacy.php` is now `export.php` and takes `ids[]` by POST, because a library selection
   does not fit a URL. It refuses an empty selection and a hand-posted *Site defaults* rather than
   silently dropping either, and names the file for the one prototype where that is what was asked
   for, and otherwise for **the course whose library it came from**. That was a count until the
   author read `coderunner_prototypes_6.xml` as course 6 and went looking there for prototypes that
   had come from course 15: a bare number after an underscore reads as an id, and how many things
   are inside a file is the one number the person who asked for it already knows. A selection from
   the site page is named for the site's own shortname, which tells a recipient which site it came
   from. `exportlegacy` and `exportlegacy_help` are gone; what the help string said that is still
   true -- import the prototypes **before** the questions that use them, or `jobrunner.php` refuses
   every one of them -- is now in `exportselected_help` on the button.
2a. **Done, 27 November: navigation into the library.** Reaching it took three clicks from a
   question -- out to the course, into *CodeRunner management*, then on -- and the site-scope
   library could only be reached by deleting the course id from the URL by hand, since the site
   home had no CodeRunner link at all. Both reported by the author.

   `qtype_coderunner_extend_navigation_frontpage()` puts the dashboard on the site home, gated on
   the capability **at system level**, which is what `management.php` asks for when it is given no
   course id; in practice that means administrators, which is what a page anybody may read needs.

   The direct library link is the **manager's**, in a new `local/coderunner_manager/lib.php`,
   because the question type cannot reach a question edit page at all: `extend_navigation_course()`
   reaches a course's administration node, and a question is edited in a question bank *module*,
   whose secondary navigation is that activity's. Of the hooks that run for every context,
   `extend_settings_navigation()` is offered to `local` plugins alone
   (`settings_navigation::load_local_plugin_settings()`).

   **Two things about that hook cost a round trip each.** A node added at the root of the settings
   tree appears *nowhere*: the secondary navigation does not render that tree, it copies nodes out
   of one branch chosen by page type (`modulesettings`, `courseadmin`, `frontpage`), so the node
   must be hung under the right one -- the first attempt ran, built the node, and showed no link on
   any of three pages. And the capability check was wrong for the one case that mattered: the front
   page's context **is** a `context_course`, for the site course, so a front-page teacher would have
   been offered a link the destination refuses. The rule is now the destination's own -- system
   level when the link carries no course id, the course otherwise.

   The node is placed **directly after** *CodeRunner management* rather than appended. The hook runs
   last of all and the secondary navigation appends what it does not recognise, so the author found
   the two entries eighth and twelfth with ten unrelated items between a pair that explain each
   other when adjacent. `add_node()` can only insert *before* a key, so the placement names the
   management node's successor; and the management node had to be given a key, having had none.

   **Two entries into one library, kept deliberately.** The dashboard is a hub of ten tools -- bulk
   tester, question browser, prototype health, cache purge, analytics, attempt downloads -- of which
   the library is one, and the one an author opens daily. So this is a shortcut to the most-used
   child rather than a second path to the same page, which is what Moodle does with *Grades* beside
   *Gradebook setup*. If it is ever to be one entry, the principled cut is to drop the library link
   where the dashboard appears and keep it only where the dashboard cannot, which is one early
   return in the hook.

3. **Built, 27 November, except the author's verdict on the preview: the manager's import page.**
   `v6\prototype_import` holds it, in the question type and symmetrically with `prototype_export`,
   for the same reason: the file is Moodle XML for questions and reading a chain out of it is
   `chain_transport`'s. `plan()` and `apply()` are separate calls over the same file rather than one
   call that remembers -- a preview and its confirmation are two requests, the file waits in the
   author's draft area between them, and `apply()` re-plans rather than trusting the preview, so a
   library changed underneath is seen. A refusal anywhere imports nothing, which is Moodle's own
   stop-on-error rule: half a library is worse than none. `chain_transport`'s
   `create_from_definition()` and `write_files()` became public to serve both doors, and the commit
   message is now a parameter so the history says which door a version came through.

   **The preview as built is a table of rows, not a diff of fields** -- name, the version here, the
   version in the file, and what will happen as a coloured badge (*New*, *New version*, *Unchanged*,
   *Refused*). The reasoning, for the author to overrule: a prototype's content is a template of
   some hundreds of lines and a set of support files, so a field-level diff of a release would be
   pages an author scrolls past, which is the same as not showing it. What is needed before saying
   yes is the *shape* of the change -- which of my prototypes gain a version, which arrive new,
   which are left alone -- and the per-version detail is already one click away in each prototype's
   own history.

   **Two bugs came out of rendering it against the development site's real library**, neither
   reachable from a unit test written against a fixture:

   - `find_one_by_uuid()` falls back to **any** course's copy, deliberately, because a restore that
     cannot find the original would otherwise duplicate it. For an import that is wrong and
     dangerous: importing into course A and matching a copy in course B adds a version to *B's*
     prototype and changes every question in B that resolves against it. The preview for a course
     holding neither prototype reported both as already here. `find_in_scope_by_uuid()` is the
     strict counterpart, and the import uses it. **The question-import door still uses the loose
     one**, which is the restore-shaped choice and is left alone here, but it means a question
     imported into course A can be pointed at course B's prototype -- worth a decision of its own.
   - A **trailing space** in a stored summary made an unchanged prototype read as changed for ever.
     The file carries text through `writetext()` and it returns through `getpath(..., true)`, which
     trims, so an untrimmed local value is not representable in a file. `python3` on the development
     site has exactly that, so a file exported from that very site read back as a new version of it.
     Both strings are now compared trimmed.

   Eight tests, every fixture a real export file rather than hand-written XML, so that the two
   halves of decision 36 are tested against each other: a file the emitter would not produce proves
   nothing about an import. They cover creation parents-first, a newer release adding one version,
   idempotent re-import, a name clash refusing the whole file, a question file refused as a library,
   an empty file, and the two bugs above.

   **The upload path was then driven end to end**, by seeding the admin's draft area with an export
   file as the picker would and posting the form against it: stage one rendered the preview, stage
   two redirected to the library with *Import finished: 0 added, 0 updated, 3 already up to date*,
   and the database held 122 prototypes and 217 versions both before and after -- which is what
   says an all-*Unchanged* import writes nothing. A file of prototypes course 6 already had was
   used deliberately, so that exercising the write path on the development site could not mutate it.

   **Three faults the author found by using it, 27 November.**

   - **A file exported from a course and imported straight back reported three of its six
     prototypes as *New version*.** The cause is the same class as the trailing space found the day
     before, and the second instance is what made the rule worth naming: **compare what the
     transport preserves, not what the database holds.** XML 1.0 requires a parser to normalise
     `\r\n` to `\n` (section 2.11), so a `\r` cannot survive the round trip, and documentation typed
     into a browser arrives as CRLF -- the ordinary case, not an edge one. `as_carried()` now
     normalises line endings and trims, and is the one place either is done. The overrides need none
     of it: they travel as JSON inside the XML text, so `json_encode()` has already turned every
     control character into an escape sequence the parser never sees as a line ending, which is why
     a template with CRLF in it compared equal and these did not.
   - **A file of built-ins was reported as holding no prototypes.** It holds three; decision 34 is
     why none is *defined* in it. `definitions_in()` now counts the prototypes a file names as well
     as the ones it defines, and the two differing is the signal: names without definitions is a
     file of built-ins, which a CodeRunner 5 site may well need and a 6.0 site can do nothing with.
     A built-in beside a real prototype is reported in the preview too, so the table cannot have
     fewer rows than the file has prototypes without saying why.
   - **The delete buttons did not look like Moodle's** and the enabled/disabled pair differed by a
     shade the author could not see. They are now `action_icon()` with `t/delete` and `text-danger`,
     which is what `qbank_deletequestion\delete_action` uses, and the unavailable one is a faded
     grey icon rather than a disabled button of the same colour -- a difference nobody has to look
     for, and not one carried by colour alone, since the live one is a link and the other is not.

   **The fixture the author asked for is `tests/fixtures/prototype_export_c_function.xml`,** and it
   is not the file he offered. His was 1.6 MB -- ten times everything else in that directory, in a
   repository people clone -- and emptying the base64 payloads still left 312 KB. `c_function` is
   the smallest genuine export on the development site that carries the real-world oddity that
   mattered, CRLF documentation, with no support files: 6 KB. The test imports it into a course that
   has never seen it, then re-plans the same file and requires *Unchanged*, which is the property
   that broke twice.
4. **Done, 27 November: the question-import door.** `set_prototype_reference()`'s prototype branch
   now calls `adopt_imported_prototype()` before falling back to the sweep: a prototype question
   carrying a uuid goes straight into the manager through `chain_transport::adopt_or_create()`,
   which was already written for questions and needed nothing new. **It never changes a prototype
   already here** -- it adopts on a uuid match and writes nothing -- so a second import of the same
   file changes nothing, which is the whole of what makes this door tolerable. Adding incoming
   content as a new version stays with the manager's import, which has an author to show it to.
   Nothing is reported to whoever ran the import, deliberately: see decision 36 on `$result->notice`.

   One test, which deletes the fixture prototypes and imports the file into a site that has neither:
   the prototype and its ancestor are created, the chain resolves as it did, and a second import
   adds no duplicate and no version.
5. This note, replaced by what was built.

6. **Done, 29 November: a collision dialogue on prototype import, an exportable built-in, and a
   way to reinstall the built-ins.** This came out of a real lock-out, and the whole of it is
   recorded here because establishing it took a long conversation and several wrong turns of mine.
   **What was built, and the two places it differs from the design below, are at the end of this
   piece.**

   **What happened.** The author set out to rebuild `db/builtin_PROTOTYPES.xml` as a *prototype*
   export, since that file defines the built-ins. Some built-ins on the development site had been
   edited, so the stock halves carry names like `python3 (stock)`, and those names could not be
   edited back -- correctly, because the admin's own split copy holds the plain name. He then
   deleted the built-ins that no questions used, intending to re-import them, and was told the
   file *"holds only CodeRunner's built-in question types, which every CodeRunner site already
   has, so there is nothing to import here"*. At that point there was no route back to the deleted
   built-ins at all, let alone to their unedited form.

   **Three separate faults, and only the first is about collisions.**

   **a. A built-in cannot be exported.** `chain_transport::definitions_for()` skips every
   prototype with `builtin` or `issitedefaults` set -- *including the leaf the author selected*.
   Decision 34's exclusion is there so that a receiving site does not acquire a second copy of a
   built-in it already has as an incidental **ancestor**; it was never meant to make a built-in
   unexportable on purpose, and it means the exporter **cannot produce the file the author intends
   to create**. The rule becomes: skip a built-in when it appears as an ancestor, carry it when it
   is explicitly in the selection. `prototype_export::file_for()` already knows the selection, so
   it passes that down.

   **b. A uuid collision never asks, and the content comparison has a bug.**
   `prototype_import::classify()` does: uuid found **in this scope** (`find_in_scope_by_uuid`,
   deliberately not another course's copy) -> `UNCHANGED` if the content matches, else `VERSION`,
   adding a version to the local prototype and **keeping the local name**, the file's name
   discarded; no uuid match but a name clash in scope -> `REFUSE`, and because a refusal anywhere
   imports nothing, one such row aborts the whole file; otherwise `CREATE`. The preview reports
   the outcome as a badge and offers **no choice at all**.

   `unchanged_from()` compares the overrides, the summary and the documentation and **not the
   support files**, with a comment pleading cost. **That is a plain bug**: in
   `python3_scratchpad` nearly all the functionality is in the support files, which change while
   everything else stays put. (My "compare content hashes rather than bytes" was beside the point
   and the author rejected it: the incoming files arrive base64 in the XML and have to be decoded
   either way. The comparison is cheap because it is one prototype's files -- though note it fires
   on *every* row when a newer release of a library is imported over an older one, which is
   decision 32's main use case, so "rare" is wrong even though "cheap" is right.)

   **What to build**, as the author set it out:

   1. On a uuid collision, compare the content **and the support files**.
   2. If identical, report that this prototype was skipped, and why.
   3. If different, report that it differs -- at minimum both version numbers, more if it is cheap
      -- and offer three choices: **skip**, **import as a new version**, or **import as a
      brand-new question type** with a different name and a new uuid.
   4. Built-ins go through the same process, with one difference: choosing *new version* splits the
      built-in first, appending ` (stock) ` to the existing one exactly as an admin's edit does.

   **The semantics the author settled**, which are also what the code already does, so the wording
   describes the mechanism rather than fighting it: *new version* means existing children inherit
   from the new version; *brand new* loses all descendants, because a child's definition names its
   parent by uuid and a brand-new parent has a fresh one. He considered and **declined** any extra
   wording about that, on the grounds that the prototype tree makes the outcome immediately
   obvious. Wording generally is "just language decisions" and can be tweaked over time.

   **c. There is no way to reinstall the built-ins.** `queue_migration_if_needed()` is called from
   the manager's `db/install.php` and `db/upgrade.php` and nowhere else, and its criterion is
   "prototype tables empty **or** some question has a null `prototypeid`" -- so after deleting
   *some* built-ins neither holds and even a plugin upgrade will not queue it.
   `install_builtins()` would recreate exactly what is missing, idempotently, and has no caller an
   administrator can reach. A *reinstall the built-ins* action is a thin wrapper over it, and is
   the thing that would actually have rescued the author.

   **Two decisions recorded as proposed rather than agreed**, because they were raised and not
   ruled on:

   - **An imported definition over a split built-in pins everything.** A definition carries a full
     override set, so storing it as the child layer over stock leaves stock decorative -- the
     opposite of what the parent relationship buys a hand-edit, where a thin child layer is the
     point. Either accept that, or diff the import against stock to keep the layer thin.
     ***Ruled on 30 November: not worth the effort.*** The author's reasoning, and it closes this:
     diffing would be extra code for a tiny optimisation in an extremely rare event. It is stored
     as-is, which is what the code already does.
   - **Keep deriving built-in uuids from the canonical name** (decision 23) once the file is a
     prototype export carrying `<uuid>` explicitly, and treat the file's uuid as informational.
     Otherwise there are two sources for one fact and a hand-edit of the file silently forks every
     site's built-ins. *(Settled in practice on 29 November: the new file was installed and all 19
     came out with the derived uuid, so the file's `<uuid>` elements are already informational.
     `builtin_uuid()`'s own comment, which claimed the file carried none, is corrected.)*

   **Facts worth not re-deriving.**

   - **Summary and documentation are language strings, not file content.** `builtin_summary()`
     reads `qtype_<name>_summary` and `builtin_documentation()` reads `qtype_<name>`, both from
     the *question type's* lang file, and the installer calls them whatever the file says. All 19
     summary strings exist; on 29 November all 9 built-ins still on the development site matched
     their string exactly, and the 10 deleted ones' strings are still there, so a reinstall
     restores their summaries too. **They should stay in the lang file**: a prototype export does
     carry `<summary>` and `<documentation>`, and moving them into it would take 38 pieces of
     English out of AMOS and stop them being translatable. The author agreed. So "an export of the
     built-ins does not capture the summaries" is correct behaviour, not a gap.
   - **`split_builtin()` works the opposite way round from the obvious reading**, and anything
     touching built-in collisions has to match it: the **stock copy is a new row**, taking the
     built-in's uuid, the ` (stock) ` name and the `builtin` flag, while the row being edited
     **keeps its id**, is given a fresh uuid, loses the flag and becomes a **child of stock**.
     Questions refer to prototypes by id, so nothing is re-pointed, and the admin's layer sits
     over stock so later releases still flow through.
   - **Importing onto a built-in without splitting is futile.** `install_builtins()` restores an
     edited built-in on the next upgrade, which `prototype_installer_test` asserts. The split is
     what makes an import survive, not a consistency flourish.
   - **`find_builtin_by_name()` is the way back** for a built-in whose uuid predates the derived
     scheme, and it matches either the plain or the ` (stock) ` form, but only while the row is
     still flagged built-in.
   - **Core's question import can never carry this dialogue**, which was asked directly and is
     worth keeping straight: `import_from_xml()` has no way to say *handled, nothing wanted* -- a
     falsy return means *not my type*, ending in `xmltypeunsupported` and aborting under the
     default *Stop on error* -- and `$result->notice` is worse, because `importprocess()` returns
     inside its own loop and abandons the rest of the file while reporting success. The dialogue
     is possible only in the manager's own import page, which already has the right shape:
     `plan()` and `apply()` are two requests with the file waiting in the author's draft area, and
     `apply()` re-plans rather than trusting the preview.
   - **`db/builtin_PROTOTYPES.xml` is still a Moodle XML question export** -- `<quiz>`, a category
     element, 19 questions with `prototypetype` 1 -- carrying no uuids, no summaries and no chain.
     Its format is **now free to change**, which is open question 24 and M9's to settle: the
     CodeRunner 5 importer that was the only reason for the shape went on 28 November. The author
     intends to rewrite it as a prototype export, which needs (a) first. M9 warns against changing
     the format twice: splitting the template-parameter variants into separate prototypes and
     declaring parameter definitions (design section 6) are named as the same pass.
   - **The file lives in the question type and its reader in the manager**
     (`prototype_installer::read_builtin_definitions()` reads `$CFG->dirroot .
     '/question/type/coderunner/db/builtin_PROTOTYPES.xml'`), so a format change moves both
     plugins together, manager pushed first.

   **Sequence agreed with the author:** (a) the export fix, (b) the file comparison, (c) the
   three-way dialogue, (d) the reinstall action -- then commit *and push* both plugins, because he
   will pull onto the test server once and then export the full set of built-ins there, where none
   are edited, and import that file into the development site as the round-trip test.

   ---

   **What was built, 29 November, in that order.**

   **(a) The export fix.** `chain_transport::definitions_for()` and `write_for_prototype()` take
   the selection, which `prototype_export::file_for()` passes down -- it is the only caller that
   has one, and a question export passes none, so decision 34's exclusion is untouched where it
   was meant to apply. A built-in in the selection travels; the same built-in reached as an
   ancestor does not. *Site defaults* is excluded either way and `export.php` still refuses it
   before the emitter is reached.

   Two tests, one per half of the rule, and ticking both a built-in and its child carries the
   built-in once with the child still naming it as parent -- which is what *Select all* does.

   **(b) The file comparison** is `chain_transport::files_match()`, keyed by filename and compared
   by content hash. **Both doors use it**, because the question-import door's
   `differing_settings()` had the same omission and, by its own stated criterion -- the settings a
   question actually resolves from, which is why it leaves summary and documentation out -- could
   not: a support file is exactly such a setting.

   The original comment's premise was wrong as well as its conclusion. **The comparison reads no
   files**: the incoming bytes must be decoded whatever is compared, and the local side is
   `stored_file`'s `contenthash` column, which is `sha1` of the content -- the same function
   `file_storage::hash_from_string()` applies to the incoming bytes. So it is cheap *and* it fires
   on every row of a newer release, which was the objection.

   Three tests: a changed support file, an extra local support file (the direction a count would
   get wrong), and -- asserted first, and worth as much -- that a file exported from the library
   still reads back as *unchanged*, which is what fails if the comparison and the emitter disagree
   about encoding.

   **(c) The three-way dialogue.** `prototype_import::apply()` takes `$choices`, keyed by the
   file's uuid because the plan is rebuilt on apply and a row's position is not a promise. A
   missing or unrecognised answer is *new version*, which is what this door did before it asked,
   so a mangled post cannot do something nobody chose. The preview is now a POST form of its own
   -- `single_button()` renders a form, so Cancel became a link styled as one -- and a built-in
   row says on screen that a new version splits it and keeps CodeRunner's copy as ` (stock) `.

   **The one rule here that was mine rather than the author's, and the sub-decision it settles. Ruled on by the author on 8 December: it stands, with its consequence accepted -- a hand-imported release supersedes the author's own edit of a built-in, and "there's no loss of data and anyone who's a bit baffled about what happened can find the overridden version and restore it if that's what they wanted".**
   `prototype_import::local_copy_of()`. The uuid of a split built-in stays with the **stock** row,
   because that is how `install_builtins()` finds what to update, so a second import matches stock
   -- pristine content that no question resolves from -- and would split again. A newer release
   imported over an older one would then make a second *layer* rather than a second *version*,
   which is decision 32's main use case broken. So a uuid match that lands on a built-in is
   redirected to the layer over it, identified through decision 23: a built-in's uuid is derived
   from its canonical name, so the layer is the non-built-in child whose name derives to the
   built-in's own uuid.

   **The first version of that rule was wrong and a test caught it**: "the built-in's one
   non-built-in child" describes a real site's `python3` with one user prototype hanging from it
   just as well as a split, and would have added that author's work to a version of python3. The
   derived-uuid form asks the question properly. A built-in whose uuid predates the derived scheme
   is not recognised and splits a second time, which is the old behaviour and self-repairing --
   `upsert()` writes the derived uuid onto those built-ins on the installer's next run.

   **(d) The reinstall action** is `local/coderunner_manager/reinstall.php`, a confirmation and a
   call to `install_builtins()`, with a button and a help icon on the library page shown at site
   scope to a site administrator -- the same rule as importing at site scope, since the capability
   is declared at course level and so governs where it can be overridden rather than who may
   change a site-wide question type. One test in the manager, that a deleted built-in comes back
   with its derived uuid and its summary and that the others are left alone, which is what the
   action rests on.

   **Two tests asserted the old behaviour and were rewritten**, which is the clearest measure of
   what (a) changed: `test_a_file_of_builtins_says_so` said a file of built-ins held nothing
   importable and now says a file of built-ins can rescue a deleted one, and the built-in-beside-a-
   prototype test now covers the ancestor case, where `namedonly` counts. That key is in fact zero
   for anything this version writes -- it counts a prototype the file names *as a question's own*
   and does not define -- so the `builtins` problem is now reachable only through a file written
   before this fix. (It was called `shipped`, which said where such a prototype came from rather
   than what the number meant; the author asked for the clearer name.) The branch stays, with one test using a real export stripped of its
   `<prototypechain>`, and its message now says to export the selection again.

   **Verified end to end over HTTP against the development site**, not only in PHPUnit: logged in,
   seeded a draft file with a tampered export of `java_class`, posted the upload form, read the
   preview's three radios, and posted the confirmation answering **skip** so that nothing was
   written -- *"Import finished: 1 left alone."* The same run confirmed the derived-uuid rule
   against real data: `builtin_uuid('python3')` is exactly the uuid of that site's `python3
   (stock)`, so a collision on it is attributed to the `python3` layer at version 3 rather than to
   stock at version 2.

   **(e) A stock copy is read-only, decided with the author on 29 November after he worked
   through the splitting scenarios.** He checked three of them against the implementation and all
   three held, which is recorded here because the checking turned up two things neither of us
   knew.

   *The upgrade cannot lose the ` (stock) ` name*, and structurally rather than by luck: the
   installer's update path calls `save_new_version()`, a version record has no name, and
   `save_version_inside_transaction()` writes only `timemodified` and `usermodified` to the
   prototype row. Nothing in that path writes `name` at all. It also passes
   `$existing->parentid()`, so stock keeps its own parent rather than being re-rooted.

   *Editing a stock copy was worse than untidy.* Measured: with `python3` overriding
   `memlimitmb` and an administrator then editing `python3 (stock)` to raise the same field, the
   edit **reaches nothing** -- the layer above goes on winning -- while leaving a
   `python3 (stock) (stock)` and a third layer behind. So the author's ruling: refuse the
   operation rather than support a foolish one. A stock copy is now read-only in `edit.php`
   (through the `$readonly` flag that already gates every write path there, with its own
   notification saying why), an import that lands on one is `REFUSE` with a reason, and
   `split_builtin()` throws a `coding_exception` as the backstop, so no code path can produce a
   second split.

   That also retires `local_copy_of()`'s weak spot: where it cannot find the layer, the import
   now fails loudly instead of splitting again, so it has to be right only about the ordinary
   shape.

   **One thing the change broke, and the root fix for it.** `is_stock_copy()` reads *name does not
   derive to own uuid*, and three test fixtures minted built-ins with random uuids -- a row that
   cannot exist in production, since `install_builtins()` always passes the derived uuid -- so
   each was read as a stock copy and refused. Rather than fix each fixture,
   `prototype_repository::create()` now **derives a built-in's uuid from its name when no uuid is
   given**. The invariant is enforced where built-ins are made instead of being asked of every
   caller, the installer is unaffected because it passes the uuid explicitly, and
   `split_builtin()` stays the one intended exception because it passes the uuid it means.

   **(f) The shipped file became a prototype export on 29 November, and the installer reads
   it.** The author rewrote `db/builtin_PROTOTYPES.xml` and asked, before pushing it, whether the
   install path still worked. Tested rather than reasoned about: install the 19 built-ins from the
   old file, export them as a prototype export, swap that in as the shipped file, install into a
   fresh database -- **identical field for field**, same uuids, parents, overrides, summaries,
   documentation and counts, and the second run reports all 19 *unchanged*, which is what would
   otherwise have added a version to every built-in on every upgrade. The file roughly doubles,
   53 KB to 126 KB, being the resolved columns beside the chain.

   Three things make it survive the format change. `read_builtin_definitions()` is tag-driven and
   **does not filter on `prototypetype`** (which was already 2 in the old file).
   `legacy_converter::prototype_overrides()` **pulls** the fields the registry knows rather than
   iterating the columns, so `<prototypeuuid>`, `<prototypechain>`, `<prototypeid>` and
   `<overrides>` fall away instead of being refused -- which, given the registry refuses an
   unknown field name elsewhere, was the thing most likely to break. And summaries and
   documentation still come from the language strings, so the resolved `questiontext` changes
   nothing.

   **The one real gap, and closed at the author's insistence rather than noted for later.** The
   reader skipped `<testcases>`, which is exactly where a prototype export splices support files,
   and `install_builtins()` passed `[]` for them -- so the first built-in to need a support file
   would have had it dropped in silence, with everything else looking right. It cost nothing today
   (no built-in has one, in either format) and the author's answer to a caveat that would have to
   be remembered was to fix it now. `read_builtin_definitions()` returns `['columns' => ...,
   'files' => ...]`, the `<file>` elements converted from `simplexml` into the shape the question
   type's carried-file pair already reads, and `upsert()` takes a `?array $carriedfiles`:
   **null means no opinion, while an array -- empty or not -- is the complete set**, which is how
   a release that *drops* a file drops it here rather than inheriting it from the previous version
   for ever. `chain_transport::files_match()` now takes the elements rather than a definition
   object, so the built-in installer and both import doors answer that question with one
   implementation. Four states in one test: installed, unchanged on a second run, replaced, and
   removed -- plus a second test that the reader finds a file where `prototype_export` actually
   writes one, rather than where a hand-written fixture says it should be.

   **Still unruled**, and unchanged by any of this: the two sub-decisions recorded above as
   proposed rather than agreed -- whether an imported definition over a split built-in should be
   stored as-is (it is) or diffed against stock to keep the layer thin, and whether built-in uuids
   go on being derived from the canonical name now that the file carries `<uuid>` explicitly.
   `local_copy_of()` leans on the second being kept.

`backup_local_coderunner_manager_plugin` with the course and question structures and write-once recording through `backup_ids_temp`; `restore_local_coderunner_manager_plugin` with both structure methods and linking in `after_restore_question()` per section 1.3 (the linking ended up in the question type's own `after_restore_question()` instead -- see the 28 November entry below); **excluding `/options/overrides` from the identity hash**, which is the first thing to do here and the smallest, and legacy conversion in `convert_backup_to_questiondata()`; then the single Moodle XML format, with each chain's definition carried once per file, and legacy prototype-question import. If attempts are pinned, this also carries the `recode_response()` extension of section 1.4 and backup of each prototype's whole version history.

**Done, 28 November: a question's prototype is resolved through the id mapping, in the
after-restore stage.** The implementation had diverged from design section 9, which says in as
many words that *new backups use the id mapping*: the manager did its half and the question type
was given a uuid-based resolver instead of following it. Section 9 now also records the orderings
the decision rests on, which it was silent about before.

**What changed.** `process_coderunner_options()` no longer resolves anything. It **records the
reference** -- the backed-up prototype id, its uuid and the question's type name -- through
`restore_dbops::set_backup_ids_record()`, which is the only form of the call that takes an `info`
payload, and writes the options row with a null `prototypeid`. The new
`restore_qtype_coderunner_plugin::after_restore_question()` then resolves every recorded
reference: `get_mappingid(prototype_repository::BACKUP_ITEM, ...)` first, then the uuid, then the
name. It writes each column, uncaches the questions it wrote, and asks for the prototype sweep
once if anything was left unresolved. `set_v6_columns()` keeps only the overrides conversion and
no longer needs a context.

**The manager's `after_restore_question()` is deleted**, with `prototypes_this_restore_brought()`.
Its name-based retry existed for one case -- a question whose prototype came later in the plan --
and the mapping settles that case exactly, where the retry could be defeated by a rename or by a
name the restore had to suffix. The manager's restore side is now one job: restore or adopt each
prototype, and map it.

**What went with it was the retry's narrowing**, and that is a loss rather than a wash, so it is
worth naming. The retry matched only over the prototypes *this restore brought*, which kept a
cross-site restore from linking a question to an unrelated site prototype that merely shared a
name. Nothing is narrowed now: a question with no reference at all reaches the name route over
the target course's scope and the site's, which is `find_by_name_for_course()`'s rule and what
CodeRunner 5, Moodle XML import and the migration sweep all use. Every question the retry used to
catch is still caught -- by the mapping where the backup carried a prototype, by the name where it
did not -- but the ones caught by name are now matched more widely. That widening is the exposure
already recorded under *the name fallback*, and accepted there for the same reason. Its class comment said the question path had to be
declared so that the linking stage would run; it is now `after_execute_question()`, which brings a
question-point prototype's support files across, that the declaration keeps alive.

**The divergence was in the timing more than in the route, which took a while to see.** The old
resolver's uuid branch would have found a restored prototype perfectly well -- it simply ran
during the walk, before the course task had restored anything, so the uuid matched nothing and
control fell through to the name. Deferring is therefore the behaviour change; the mapping is what
deferral makes available. Measured, by neutering `after_restore_question()` and running
`backup_restore_test`: **10 of its 13 scenarios fail**, each with a null prototype id. The three
that survive are the three that never resolve a question's prototype -- a prototype written once
however many questions use it, a course deletion, and quiz duplication, which matches its
questions to the ones already there and so writes no options row at all.

**And the mapping is preferred over a uuid lookup at the same moment, although the two agree
today.** They agree only because both sides call `find_one_by_uuid()` with the same course id --
which is a coincidence of implementation, not a property. That function's last resort adopts a
copy in an unrelated course, which `prototype_repository`'s own comment calls a choice rather than
a necessity; if it or the manager's adoption rule ever changes, the mapping follows and a second
search does not. One record of a decision, instead of two searches that happen to agree.
`prototype_for_reference()` is static and takes the mapped id as an argument, so each route can be
tested on its own, and `test_the_id_mapping_decides_wherever_the_other_routes_point` pins the
precedence by handing it an impostor of the right name *and* a different uuid.

**One claim in the plan for this was wrong, and it is the kind that matters.** "A 6.0 backup with
neither mapping nor uuid" was called an impossible state deserving a `coding_exception`. It is
reachable and ordinary: a question whose prototype has been deleted backs up with a null
`prototypeid`, and the backup's left join then writes a null uuid beside it -- which is the state
of 405 question versions on the development site. Throwing there would abort the course restore of
any site with a broken question in it. So the only assertion is the one no data can describe: a
mapping that points at a prototype row that is gone. Everything else that resolves to nothing
leaves the id null, and the question reports itself broken at the point of use.

**The name route is reached from "no reference at all" rather than from "a legacy backup",** which
needs no discriminator and is why there is none. It covers a pre-6.0 backup, whose prototypes are
prototype *questions* in the bank so that `coderunnertype` is the only identifier in the file, and
equally a question that was already broken where it was backed up from -- which is what
CodeRunner 5 did with every question and what the migration sweep still does. Testing whether the
backup carries a `prototypeuuid` *element* would have worked too, and was not used: it depends on
Moodle writing an empty element for a null column, which is true but is a fact about the backup
writer rather than about the data.

**The fall-through from an unmatched uuid to the name is kept**, as the author decided on 23
November. The reason recorded then -- that a quiz-only restore has no course task, so nothing
restores a prototype and the name is the only route -- has since been made stale by the question
attachment point, which carries a quiz backup's prototypes. The reason that stands is the
substantive one: a prototype absent from the target site is usually one whose canonical name is
there under a different identity, a built-in that has been split or a library installed rather
than restored.

**`request_prototype_sweep_if_unresolved()` is now `request_prototype_sweep()`**, asked once at
the end of the stage. During the walk "unresolved" meant only "not resolved yet", and for a
course's own prototypes it always did, so the old call fired on information that was never final.
It is now asked on the answer.

**Two comments were corrected the same day** because each had misled a reader into a wrong
conclusion during this very discussion: `resolve_prototype()`'s claim that *Moodle does not remap
these*, which reads as *no mapping is available* and is false -- `get_mappingid()` needs no
annotation on the asking side, only a plugin that wrote the rows; and `find_one_by_uuid()`'s
justification, which described a restore creating same-uuid copies that the code cannot produce,
since it adopts whenever any copy exists anywhere and so can only fail to reuse when it is
creating the first one. The duplicates its tie-break is for come from the manager's **import**,
which deliberately does not look outside the scope being imported into.

**Nine tests in `restore_test`** for the routes and the walk: the mapping winning over a contrary
name and uuid; the backed-up id never used as an id, with an impostor holding it on this site; a
mapping pointing at nothing raising `coding_exception`; the uuid resolving a prototype the backup
did not carry; a backup with no reference resolving by name; an unmatched uuid falling through to
the name; a reference that resolves to nothing leaving the column null; the walk leaving the
column null whatever the backup said; and the two that were already there for a legacy prototype
question and an empty overrides element.

**Checked through the restore UI as well**, because every test above drives the controllers
directly: `backup_and_restore.feature` backs a course up and restores it through the wizard, then
opens the restored question's edit form and matches its fields. It passes, which it could not if
the question arrived without a prototype -- the form would show *the prototype cannot be found*
and no inherited field would have a value. The local Behat site had to be reinstalled first
(`./runbehat --init`), outdated since the Moodle 5.3 upgrade.

**And `test_a_clashing_name_is_suffixed_rather_than_refused` now asserts the opposite of what it
used to.** It recorded a known limitation -- the question left pointing at an unrelated
site-scoped prototype that merely shared the name, graded against its template -- and that
limitation is closed: the question follows the prototype that travelled with it, under whatever
name the suffix gave it. It is also the clearest evidence of the change end to end, because the
name the question remembers is exactly the name the suffix took away.

**Exit:** one test per scenario: same-site course restore, cross-site course restore, quiz duplication, course copy, course import, pre-6.0 legacy backup restore, and a quiz borrowing from another course's shared bank.

Two of those carry a specific assertion beyond "it restores". The pre-6.0 legacy restore and the quiz duplication must each **match an existing question rather than copying it**, asserted on the identity hash itself and not on the restore completing, because a hash that stops matching is silent: the restore succeeds, and the bank quietly doubles. That is the regression test the duplication bug never had.

### M6. Prototype editor UI

**Done, 30 November: bringing an earlier version back is an edit, and a save that changes
nothing records nothing.** Reported by the author, who had noticed that each use of *Restore*
left two versions behind: one saying *Restored the content of version n*, and one with his own
commit message and *No fields changed* against it.

**What was actually happening**, reproduced over HTTP before anything was changed. `Restore` was a
GET link carrying no form data, and `restore_version()` wrote exactly one version -- so the second
was the author's own *Save as new version*, pressed on the page the restore redirected him to.
That page looks precisely like an unsaved form, with his typed message still to write and a Save
button under it; the only clue that the restore had already been saved was the history table
beside it, which he had indeed read. So the design was asking for the second save.

**The author chose Moodle's question-version model** after asking what else in core does this.
The survey is worth keeping, because the four precedents fall into two camps:

- **Question bank** (`qbank_history`): no restore action exists at all. The version list carries
  the ordinary question actions, so the author presses *Edit* on a past version; opening it writes
  nothing, and saving inserts a new version via `versions::get_next_version()`.
- **Wiki** (`mod_wiki`): *Restore this version* goes to a confirmation page, then writes a new
  version, then returns to the **view** -- never the editor.
- **Admin presets** (`tool_admin_presets`): *Restore this version* reverts immediately and shows a
  results page naming what it could not revert.
- **Policy documents** (`tool_policy`): no restore of an archived version, but a *Minor change*
  checkbox lets the author declare at save time that an edit is not version-worthy.

Both live models avoid the trap for the same reason: **neither leaves the author in an editor
above content that has already been saved.** The wiki sends them to the read view; the question
bank has not written anything yet. The prototype editor did the one thing neither does. The
question bank's model won on familiarity -- "one that every CodeRunner author is likely to be
familiar with" -- and because the editor is already shaped like it, having the *Save as new
version* / *Save draft* pair the wiki lacks.

**What that came to.** `restore_version()` is gone; `version_for_editing()` reads a version and
refuses a number that does not exist. `edit.php` takes `fromversion` instead of `restore`, needs
no sesskey because it writes nothing, chooses `$editing` from that version, and seeds the commit
message for the author to edit. The version travels as a hidden field so that the save compares
against the same baseline the form was built from, and `effective_parentid()` takes the version
being edited, so opening an old version brings back the parent it had.

**And the second half, which is the part with teeth.** *No fields changed* had two causes, not
one. A genuinely empty version -- now refused, by `differences_from_current()`, asked by the
editor's save and by publishing a draft. And `changes_from()` comparing only the parent and the
overrides, so a version that changed **only the summary, the documentation or a support file**
denied it: measured, three such versions in a row all claiming nothing had changed. Both halves
were needed, because refusing empty versions while the description stayed blind would have left
the phrase appearing over real changes. So `changes_from()` now reports summary and documentation,
`prototype_repository::differences_between()` completes it with the support files a version cannot
see for itself, and **the guard and the history's description are the same definition** -- which
is what makes the guarantee hold rather than merely being likely.

Two details worth not re-deriving. The guard is asked **after** the rename, because a name lives
on the prototype and not on its versions: a rename-only save has already done its work and is
reported as the save it was, not as nothing. And publishing a draft that matches the current
version is declined rather than silently discarded -- the draft is the author's to remove.

Verified over HTTP throughout: opening version 1 writes nothing, saving it appends one version
carrying the author's own message, saving again unchanged is declined with *Nothing was saved*,
and a rename-only save lands with *Prototype … saved* and no new version.

The registry-driven shared editor component, the library view, child-prototype creation, documentation, history with diff and restore, draft and publish, and the usage report, which replaces `scripts/prototypeusage.php` rather than extending it. The push to attempts in progress is not built, because decision 11 does not pin attempts.

**Built.** In order: field labels; the library view with dependant counts; the shared `settings_form` component; the editor and its form; Ace on the code fields; splitting a built-in on first edit (decision 23); change history with a per-version diff and restore; documentation through Moodle's editor; support-file editing; the usage report; draft and publish; and — added 16 November, see below — deleting a prototype.

**Addendum, 16 November: deleting a prototype, which this milestone had missed.** Reported by an author on the test server as *there doesn't seem to be any way to delete a prototype*, and he was right: no page offered one. Neither this milestone's scope nor M8's listed it, so it was an omission rather than a deferral.

**The missing button was the smaller half.** `delete()` refused the site defaults and a prototype with children, and nothing else — so wiring a button to it would have **orphaned every question on the prototype**, since a question holds its prototype's id. The design doc says twice that the manager refuses to delete a prototype still in use, and only the child half was built; only the child half was tested, too. A guard on dependent questions comes first, and the button second.

The deletability rule is now one method, `undeletable_reason()`, which `delete()` calls and the library page also asks so that a disabled button's reason and the refusal an attempt would meet cannot drift apart. It takes the question and child counts as an optional argument, because the library page has already gathered them for the rows and a page listing scores of prototypes should not pay two queries each to decide a button; the rule is written once, and only where the numbers come from differs. The count of dependent questions is taken the way `usage_counts()` takes it, by question rather than by version, so the refusal agrees with the number shown beside the prototype. Descendants need no separate check, because a prototype with children is refused before that point.

**The author's decisions, 16 November.** A **disabled** button rather than a hidden one, so that an author looking for the action finds it and is told why; **outright refusal** rather than an offer to re-point the dependants, with re-parenting the children of one prototype — or a chosen subset of them — left as separate future work belonging on the page that lists a prototype's children; and a **hard delete**, carrying the warning *this will delete all N version(s) of this prototype, irrecoverably*. The action lives only on the library row, which is where an author surveys; an edit regretted in the editor is undone by restoring an earlier version instead, and tidying a prototype's history stays a later question.

**The capability is checked twice, and the second time is the one that matters.** The page checks management rights for the course being browsed, but a course's library also lists the site prototypes it may use, so the action re-checks against the prototype's **own** scope through `prototype_candidates::may_edit()` — which is what already decides whether the editor link is offered. Without that, a teacher with rights in their own course could delete a site prototype by its id.

Exercised end to end on the development site rather than only in tests: thirteen rows correctly disabled with their reasons (children, question counts from 1 to 300, and the site defaults), nine offered, the confirmation carrying the irrecoverable warning and the version count, and a throwaway prototype created, deleted through the page and confirmed gone from both tables with no version rows left behind.

Several things were decided while building and are worth keeping:

- **The override control needs no JavaScript.** Each field gets its standard element, an `advcheckbox` beside it, and `disabledIf`, so core greys the input while the box is clear. Decision 21 cost nothing and saved a component.
- **An overridden field says what it would fall back to.** Clearing the override greys the control but leaves it showing the value being discarded, because nothing redraws; the note beneath names the inherited value instead, so the choice is never blind. Shown only when the field is overridden, since otherwise the control already shows it.
- **A restore writes a new version** rather than rewinding, so the history stays complete and the restore is itself in it. A draft, by contrast, is deleted when discarded: an abandoned draft is not history, and keeping it would make the version numbers jump for no reason an author could explain.
- **A draft is a version nothing resolves against.** The prototype keeps pointing at the published version, so an author can work on a prototype thousands of questions depend on without those questions moving under them. Saving a second draft replaces the first.
- **The usage report counts in SQL and maps contexts in PHP.** Grouping by question bank context rather than walking to the course in SQL keeps the query portable; there are only as many contexts as banks however many questions they hold. Site defaults, with all 72 descendants, reports in 234 ms.
- **Two Moodle traps**, recorded so they are not rediscovered: `MoodleQuickForm::getElementValue()` and `toHtml()` both fail under PHP 8.3 through PEAR code that calls a non-static method statically, so a form cannot be rendered or read that way in a test; and the `FORMAT_` constants are defined as *strings* while the columns holding them are integers.

**A bug found while starting M7, and it was reachable from the editor's own form.** `showsource` — the control labelled *Template debugging* — is a field of the question alone, and it sits in the **Template** section, which the prototype editor shows. So the editor offered an override checkbox for it. Ticking that box and saving would have stored an instance field on a prototype, and from then on `prototype_chain` would have refused to build any chain containing that prototype as a non-last layer, which `get_question_options()` catches and reports as a broken question. One tick would have broken every question beneath the prototype, silently, with nothing to point at the cause.

Nothing had tripped it: all 119 stored versions on the development site were checked and none carries an instance field, which is consistent with the editor being, as recorded above, unexercised by an author. Fixed in two places, because the rendering and the writing are separate paths and either alone would leave the other able to do the damage: `settings_form::fields_of()` now leaves instance fields out unless the caller says it is editing a question, and `overrides_from()` refuses to store one whatever the form submitted. Tests cover the component view, the write path, and the difference between the two views being exactly the instance fields.

The lesson is about where the field set comes from. The registry's `form_section` says where a field appears, and its `field_kind` says who may supply it; the editor was built from the first without consulting the second. M7's first increment — the control inventory — is the same kind of check applied to the question form, which is why it caught nothing here: it enumerates the CodeRunner 5 form, and CodeRunner 5 had no prototype editor to enumerate.

**First use by an author, and what it changed.** The editor was used to make a child of `python3_scratchpad`, which found three faults in it and one in the shared component (recorded in M7's fourth round, since it showed on both forms). All four are of one kind: the form told the author something that was not so.

**A change of parent did not rebuild the form.** The parent menu was built, and nothing watched it. Everything else the form says about a field comes from the parent chain — the value it would inherit, which ancestor supplies it, which test case fields are offered — so a child created in one pass showed an empty template and *Parent: not set* for a parent that had both, and only told the truth after a save and a reload. It now does what the question form's prototype picker does: a hidden no-submit button, pressed by `prototypereload.js` when the menu changes, and the page reads the submitted parent in preference to the stored one. The author's typing survives, because the rebuilt form is populated from the submission and the UI wrapper syncs each Ace editor into its textarea on submit.

The button is added **after** the save buttons, although the menu it serves is at the top of the form, because a browser's implicit submission presses the *first* submit button: a hidden one any earlier rebuilds the form instead of saving it whenever an author presses Enter in a text field. The script finds the button by id, so the position costs nothing. The question form's picker reload sits beside its menu and so does have that behaviour — pressing Enter in the question name reloads rather than saves — and should be moved the same way.

**And the menu's own default disagreed with the form beside it.** A prototype being created was shown Site defaults' values as what it would inherit — which is right, since design section 6 puts Site defaults at the root of every chain — while the menu read *No parent*, and saving stored the second. The menu now shows the parent the form was built against, which is one place rather than two.

**A draft was continued only halfway.** The overrides came from the draft; the summary, the documentation, the support files and the parent came from the published version. So an author returning to a draft saw four of its fields as the version it was drafted from, and saving again wrote those back over the draft's own. All five now come from the version being edited, draft or published, which is the thing `$editing` was already naming.

**The section headings said nothing about what the prototype changes.** The marks beside changed fields were there — the shared component puts them on — but the count on the header and the footnote explaining the marks were in the question form alone, so the editor marked two test case fields and said nowhere what the marks meant. The count and the legend are in the component now: `settings_form::section_label()` and `settings_form::changed_count()` are shared, and `add_section()` emits the legend itself when it has marked anything, so the two forms cannot disagree again. The question form is unchanged to look at and three methods shorter.

The wording of the mark went with it. *This question changes this setting* is false on a prototype form, so both strings are layer-neutral: *This setting is changed here*. No parameter was needed, which is the reason to prefer it to passing the layer's name down.

**Not built, and deliberately:** the bulk tester is not run before publishing. The design asks for it, but the bulk tester lives in the question type and design section 5 anticipates moving it into the manager later; wiring the two together now would be work done twice. The publish banner shows the number of questions a publish would affect, which is the part of that feature that informs the decision.

### M7. New question form

The prototype picker with its grouping, and the capability check on save as well as in the picker; registry-driven sections with inherited and overridden states, revert, and change counts; test case field switches; *Make prototype from this question*; the legacy prototype-question banner; removal of the *Customise* checkbox.

**Exit:** besides Behat coverage of override, revert and prototype-change, an automated test enumerating the registry against `extra_question_fields_static()` and the old form's elements, so the notes' "the field set comes from the current code" rule is enforced rather than remembered.

**The increments.** The exit criterion comes first, because it is the checklist the rest of the milestone works from rather than an audit at the end of it.

1. **The control inventory.** Done, as `tests/v6/form_control_inventory_test.php`. Every one of the **85** named controls of `edit_coderunner_form.php` is recorded with what accounts for it in CodeRunner 6 — a registry field, a value of the question itself, CodeRunner 5 layout that the registry's sections replace, or a deliberate removal with its reason — and four checks hold the record and the code to each other in both directions: nothing the form defines may go unrecorded, and no registry field may exist that neither a CodeRunner 5 control nor a short declared-new list accounts for. The thirty-nine column-backed registry fields map one to one onto the thirty-nine fields the old form offered; the five that do not are `supportfiles`, which the old form calls `datafiles`, and the four test case field switches, which are new.
2. **The save path.** Done. `legacy_converter::question_columns()` is the inverse of `question_overrides()`, and `qtype_coderunner::set_legacy_columns()` applies it when a save carries the marker `OVERRIDES_SUPPLIED`, which only the CodeRunner 6 form sets. Fourteen tests, eight on the converter and six on the save path.

    **The columns fall into three groups, not two, and the third is the interesting one.** A field CodeRunner 5 inherited by name is written null when the question does not override it, because null is how CodeRunner 5 spells "inherited". The four collected fields follow the same rule for a different reason: each reached a question by merging the prototype's contribution with the question's own, so an empty column is a question that contributes nothing rather than a question with no parameters. The remaining sixteen are the ones CodeRunner 5 read straight from the column with no other source — the penalty regime, all-or-nothing, the attachment settings, the answer box size, `twigall`, `globalextra` and the rest — and a field the question *inherits* under CodeRunner 6 has to be written out at its effective value. That is the one place the two models cannot agree, because CodeRunner 5 has no way to express "inherited" for those fields, which is exactly the freedom CodeRunner 6 adds.

    So the two converters are inverses over every override set the migration can produce, and over the ones it cannot — an author clearing a pinned field's override — the columns describe the same question without recording that the value is inherited. Re-converting such a row would pin the field again, which is harmless and never happens: the migration skips any question that already has a prototype id. Both halves are asserted rather than argued.

    **A marker, not a test for the columns' presence.** The discriminator between the two kinds of save had to be explicit, because Moodle XML export writes `prototypeid` and `overrides` as empty elements and the importer carries them through, so an imported question would otherwise be mistaken for a form submission and lose its name-based resolution. A test covers that case directly.

    **`coderunnertype` is written from the prototype, not from the form.** Whatever name the picker was displaying is not trusted; the name is read from the prototype the id resolves to, which is what makes it the frozen portable identity decision 18 keeps it for.

    **Deferred to increment 4, with its reason.** The exit criterion as written — a question saved through the new path verifies clean — cannot be met until there is a form to save through: the verifier's "before" side resolves through the CodeRunner 5 prototype *question*, which only agrees for a chain CodeRunner 5 could express, and no unit fixture has one. What is asserted instead is the half M7 could break: that a saved question resolves identically whether its settings are read from the new columns or re-derived from the legacy ones. The full verifier run goes on the development site's own data once the form can save a question.

    The form's two sides — `chain_for($prototypeid)` with no question overrides for what it inherits, and the `overrides` column for what it overrides — are left to increment 4, where the consumer is.
3. **The prototype picker.** Done. `local_coderunner_manager\prototype_candidates` holds the scope rules and the queries, `qtype_coderunner\v6\prototype_picker` renders them, which is the split design section 5 asks for. Thirty-seven tests, sixteen on the scope rules and twenty-one on the rendering.

    **The picker is two menus, reading as a sentence: _from_ ‹course› _use_ ‹prototype›** (design section 7). The course menu holds the question's own course, named *This course*, and every other course that owns prototypes and that the author may build on; it is drawn only where it would hold more than one entry, so an author with rights in one course sees a single menu. *Site* is not one of its entries — the built-ins are site-scope and are offered as the second group of the *This course* list. Choosing a course **replaces** what the prototype menu holds with that one course's library, which is one group and so renders as a plain menu. The prototype menu starts at *Choose…* and nothing is ever preselected.

    A change of either menu rebuilds the form through the one hidden no-submit button, which `prototypereload.js` now watches both menus for. The course menu reloads on any change; the prototype menu still ignores the placeholder.

    **`settle_selection()`, called from the form's `definition_after_data()`, decides what each menu shows.** It has to be the form's late hook rather than a default: on a no-submit reload formslib fills every element from the submission in preference to the question's stored values, and the submission is one render out of date. An author who looks at another course and comes back submits the *placeholder* as the prototype, because that is what the menu showed them while they were away, so the stored prototype read as *Choose…* in a scope that holds it. The hook settles the rendering only: what is saved is what the author submits, and a placeholder submitted as the prototype fails the picker's required rule, which is the right answer for someone who pressed *Save changes* while reading another course's library.

    **A prototype the question already uses is offered even where the author may not browse its course**, as one option of that course's scope and nothing else of it. The rule `may_choose()` applies on the save — the capability is on changing the reference, not on keeping it — has to hold in the picker too, or an author with rights only in their own course could not edit such a question at all: the menu would not hold the question's own value, so saving would either re-point the question or fail that same required rule. The course menu reaches that scope whatever the rights in it, and the scope the picker opens on is the one that owns the current value.

    **`borrowable_courses()` resolves the cheap filter first, and that is what pays for the menu.** The courses that own prototypes are one `SELECT DISTINCT courseid` over the manager's table and number a handful on a real site; the capability is then resolved against just those. Asked the other way round, through `get_user_capability_course()`, the cost is one row per course the user can see — for an administrator, the whole site — which is not affordable on every build of the question form, and the menu is drawn on every build.

    **`ids_used_in_course()` and its per-request cache went with the *Borrowed* group**, which was the only thing that read them, along with `reset_caches()` and the ten test setUps that called it. The cost measurements for that query are in this file's history and in git, should a future grouping by use want them.

    **The required rule is `addGroupRule()` naming the prototype menu, and the refusal is `validation()`.** A rule added to the group is handed the group's whole value, which with two menus in it is an array that `HTML_QuickForm_Rule_Required` casts to "Array" and passes; and even named, the rule is evaluated on the server *after* `PARAM_INT` has cleaned the submitted placeholder to `0`, which is a non-empty string. So the server-side refusal is `validation_error()` from the form's `validation()`, where `empty()` reads 0 as unanswered — before the sample answer is made into a question and run, so an author who has chosen no type never waits on the sandbox to be told so, and whether *Validate on save* is ticked makes no difference. Five cases of that are asserted in `question_form_test`. The rule still earns its place in the browser, where the value is `''` when the JavaScript sees it: *Save changes* with nothing chosen is blocked without a request and the message appears against the group, which the group-level rule did not do.

    **The pair of menus moved to the manager, and the prototype editor's *Inherits from* is now the same control** (26 November). It had been a flat menu of this course's prototypes and the site's, with no way to reach another course, which the design has always allowed for a child prototype as much as for a question; and the two menus had already been caught disagreeing once, which is why `as_options()` is shared. `local_coderunner_manager\scope_picker` holds the pair, the scope it opens on and the agreement between the two menus; each form keeps its own label, help, required rule and anything else on the row. It lives in the manager because the question type requires the manager and not the other way round.

    Two things are the caller's, and are what the component is parameterised by: the leading option, which is *Choose...* with no value for a question and *No parent* with 0 for a prototype, and a set of exclusions, which is how a prototype is kept from inheriting from itself or its own descendants. The exclusions are applied inside the component because they decide whether a group is empty, and so whether the menu is grouped at all.

    **The editor needed one thing the question form does not, and the browser is what found it.** Its leading option is a legitimate saved value, so a stale submission is indistinguishable from an author choosing *No parent*: after looking at another course's library and coming back, the parent read as *No parent*, and saving would have made the prototype a root without a word. The render now records which scope it drew, in a hidden field, and `scope_changed()` says whether a submission came from a different one; `edit.php` keeps the stored parent when it did. The field had to be forced in `settle()` too, because formslib fills a hidden element from the submission as it fills everything else, so the value created with it was the scope of the render *before* this one — two changes in a row then looked like none at all. A cross-course parent is also refused on save without the capability, which the menu alone had been standing in for.

    Checked in the browser against the development site's own data, where seven courses own prototypes: the form loads on the scope that owns its prototype with that prototype selected and its chain beside it; choosing another course replaces the list and shows *Choose…*; coming back restores the prototype; and picking one from another course rebuilds the form on it.

    **The three groups are a partition, not three lists.** (Superseded: the groups are *This course* and *Site*, and another course's library is a scope of its own rather than a third group — see the paragraphs above and decision 30.) Design section 7 reads as though *used in this course* and *from other courses that questions in this course already use* could both hold the same prototype. They are implemented as disjoint sets — used here and of this course or the site; the rest of this course and the site; used here but belonging to another course — so nothing is offered twice, and only the third group needs its course in the label. A test asserts the disjointness rather than leaving it to reading.

    **The autocomplete cannot have option groups, and does not need them.** `form-autocomplete.js` rebuilds its suggestions from `option` elements that are **direct children** of the select (`originalSelect.children('option:not(...)')`), so anything inside an `optgroup` would vanish the moment JavaScript loaded — the groups would be visible until the page finished loading and then gone. It does support a **disabled** option: the suggestions template documents one, renders it `aria-disabled="true"`, and keyboard navigation skips it. So each group is introduced by a disabled option carrying no value, and the tree is shown by indenting with non-breaking spaces. Both behave the same in the plain select and in the enhanced list, so decision 21 holds with no custom combobox and no JavaScript of our own.

    (Written while the picker was an `autocomplete`, and superseded by *The picker is a `selectgroups`, not an `autocomplete`* below: the groups are real `<optgroup>` elements now and nothing is faked with disabled options. The indentation by non-breaking spaces is still what the code does.)

    **Taking the indentation out of the option text: tried on 16 November, reverted, on hold.** The author's objection is sound and still open — a closed select shows the chosen option's text verbatim, so a saved question's type reads as `    python3` at rest, and leading spaces also defeat the keyboard type-ahead this element was chosen for, since type-ahead matches from the start of the text. A native select has one text per option, so the only way to separate the open list from the closed display is to move the indentation into CSS. **That does not work in practice: Chrome does not paint padding on an option in a dropdown**, confirmed in the browser after two cache purges, and whether any browser does is not something the rendered HTML can settle. The change was reverted whole.

    Two core traps found on the way, recorded because the next attempt would otherwise pay for them again, and because neither is visible to a unit test — both were found in the CLI render of the form:

    - **`export_for_template()` drops an option's `class` by name**, in `lib/form/selectgroups.php` and `lib/form/select.php` alike: it collects the option's other attributes and skips `class` explicitly. A class on an option therefore styles nothing and reports nothing. A `data-` attribute survives, and the select's own class cannot be set either, because the element's template writes it and passes only the remaining attributes through.
    - **An option added to a group that `addOptGroup()` did not create loses its heading.** Adding options one at a time is necessary if they are to carry attributes, since `loadArrayOptions()` passes none — but a group holding only options has no `label`, and core's template renders an `<optgroup>` only inside `{{#text}}`. The result is every option present and every heading silently gone.

    Rejected with it: naming the parent as a suffix (*python3_function (under python3_scratchpad)*), as too clunky to read, and promoting the breadcrumb into the menu, which makes the tree itself read badly. Worth knowing if it is picked up again: measured on the development site the indentation distinguishes **two of the twenty-two** site options and four of the twenty-four the course owns, the rest sitting at one uniform level under *Site defaults*, so what it conveys is small — and the chain beside the menu already names what the selection inherits through.

    **And therefore every label is escaped.** HTML_QuickForm writes an option's text into the select unescaped (`select.php`, `$option['text']` straight into the tag) and the autocomplete takes that option's `html()` and renders it through `{{{label}}}`. A prototype's name is author-supplied text stored as given, so it reaches a context that treats it as markup twice over. A test puts a `<script>` tag in a prototype name and checks what comes out.

    **Another course takes two steps, through a no-submit button.** The second step is what the design asks for, and it earns its place for a second reason: `get_user_capability_course()` is the one expensive call here, and behind the button it runs only when an author has said they want another course, rather than on every load of the question form. Only courses that have prototypes of their own are offered, since choosing one with none would show an empty list.

    **The used-in-this-course query had to change shape, and the measurement that matters is what it scales with.** Written as one join with the context test inside it — the obvious reading of the notes — MySQL drives from `question_coderunner_options` and filters by context last. Finding the course's bank contexts first and handing the join an explicit list of them makes the optimiser start at `question_categories.contextid` instead. Best of three, warm, on the development site's 13,213 options rows:

    | Course | Banks | Its own questions | Contexts first | One join |
    | --- | --- | --- | --- | --- |
    | Moodle5.2 | 1 | 19 | 0.3 ms | 42.3 ms |
    | Testing2 | 1 | 3 | 0.6 ms | 40.9 ms |
    | TestCourse | 12 | 100 | 0.8 ms | 41.4 ms |
    | COSC131-26S1 | 176 | 3,562 | 17.2 ms | 41.4 ms |
    | COSC131-25S1 | 144 | 9,497 | 31.0 ms | 41.7 ms |

    The single join is **flat in the course and linear in the site**: nineteen questions cost the same as nine and a half thousand, because it reads every options row on the site either way. At 400,000 rows that is something like 1.2 seconds, paid on every load of the question form, in an empty course as much as a full one.

    Driving from the contexts makes the cost the **course's own** questions, at roughly 3 to 5 µs each plus a little per bank. A site growing to 400,000 questions does so by having more courses, not a bigger COSC131, so a course of that size stays at its 17 ms however large the site around it becomes. The case left to watch is a single course holding a very large bank, which would be seconds rather than milliseconds; nothing on the development site is shaped that way, and a site that is can be measured the same way, per course rather than in total.

    Collecting only the contexts that actually hold question categories keeps that list proportional to the number of banks rather than of activities — 176 instead of 511 for COSC131-26S1.

    An earlier draft of this section quoted 190 ms and 6 seconds for the single join. Those were cold single readings rather than warm ones; the figures above replace them, and the conclusion they were offered for is the one the table makes properly.

    So the notes' session cache is **not** built. It would have to be invalidated whenever any question in the course was saved, and until it was, a prototype just used would be missing from the group named for the prototypes the course uses. A per-request memo is enough, because a form builds its picker once — `create_editing_form()` is called once per request, so the query runs once when the authoring form is opened, once per submission including a failed validation or a cancel, and once per no-submit reload such as *From another course…* or *Add 3 more*. Nothing on a student's path builds the form, so no attempt or grading request touches it.

    **Depth is counted within the group.** A group is usually a subset — *used in this course* especially — and indenting an entry three levels because of ancestors that are not on screen says nothing to the author reading it. A prototype whose parent is not in its group is a root there.

    **The capability check is on changing the reference, not on keeping it.** This is the part that would have been wrong if it had been left to the obvious implementation. An author with rights only in their own course must still be able to edit a question that borrows from another course: refusing the save protects nothing, because the reference was authorised when it was made, and it would make the question uneditable. For the same reason the picker always offers the prototype a question already has, whatever its scope — a picker that omitted it would silently re-point the question on the next save.

    **A Moodle trap, which cost a test failure before it cost anything else.** `SITEID` is `define('SITEID', $SITE->id)`, so it holds whatever the database returned for the site course's id — a **string** under MySQL. `$courseid === SITEID` is therefore false for every integer course id, and the three comparisons written that way all had to become `=== (int) SITEID`. A loose comparison would have worked, which is how this survives in code that otherwise compares strictly.

    **One question for the maintainer.** Decision 23's split leaves a `<name> (stock)` prototype beside the edited one, and the picker offers it like any other: the development site shows `python3 (stock)` in the second group. It is a legitimate thing to build on, and it is also an implementation detail of having customised a built-in. Whether the picker should hide a built-in that has a same-named child holding its name is left open.

    **And a second, larger one: the groups may be drawn along the wrong line.** Two children of `python3_scratchpad` created in the prototype editor did not appear beneath their parent in the menu; they were in *This course and the site*, among the built-ins, because nothing used them yet. That reads as a bug, and the reading that follows is why it may be one.

    Measured on the development site, by course, as the picker itself builds the groups:

    | Course | In scope | *Used here* | *This course and the site* | Own prototypes used |
    | --- | --- | --- | --- | --- |
    | COSC131-26S1 | 45 | 25 | 20 | 21 of 24 |
    | COSC131-25S1 | 38 | 21 | 17 | 17 of 17 |
    | TestCourse | 32 | 19 | 13 | 11 of 11 |
    | PCTest | 22 | 1 | 21 | 1 of 1 |

    Three things come out of that. **A course uses nearly everything it owns** — 21 of 24, 17 of 17, 11 of 11 — so for a course's own prototypes the distinction separates almost nothing. **The second group is the site library**, essentially: 21 built-ins less the handful the course uses, plus whichever of the course's own are new. And **the first group is not the small, stable one the design claims**: on a mature course it is the larger of the two (25 against 20), because a mature course uses most of what it owns plus a few built-ins.

    So what the grouping actually protects is reading past the site's built-ins before reaching the course's own, which is a distinction of **scope**, not of use — and expressing it through use costs two things. A new prototype is by definition unused, so the menu files an author's newest work among the built-ins at the moment they are about to use it for the first time. And usage is not hereditary: a parent can be in use while its child is not, so **no usage-based grouping can keep a tree intact**, which defeats the indentation the picker exists to show. Scope is hereditary in practice, since children are made in the same course as their parent.

    **Settled as decision 30, and built:** two groups by scope — *This course*, then *Site* — each in tree order, with *Borrowed from another course* and the *From another course…* step unchanged. It fixes the report by construction and keeps what the grouping was for. On the development site's own data the course group now shows `python3_scratchpad` with all four of its children beneath it, the two new ones among them.

    An empty group is not offered, and where that leaves a single group the heading goes too: a site whose courses add no prototypes of their own gets a plain menu of the built-ins rather than one unselectable row above them. `selectgroups` cannot render an ungrouped option, so the element is a plain `select` in that case and a `selectgroups` otherwise.

    The usage query is kept, because *Borrowed from another course* needs it. Retiring that group would retire the query — the most expensive thing the picker does (17–31 ms on the large courses, after the contexts-first rewrite above) and the only reason for the per-request memo — and the group is empty for every course on the development site. A question that already uses a foreign prototype keeps seeing it either way, through the selected-id path. Not done: the group costs nothing to keep once the query runs, and the two-step would otherwise be the only way back to a prototype a sibling question already depends on.
4. **The form.** Registry-driven sections with change counts in place of the *Customise* and *Advanced customisation* panels, the question-specific controls and all of CodeRunner 5's validation kept, and the test case field switches deciding which test case columns appear.

    **Instance fields first.** The shared component had to learn that only a question has them, which is both what lets the question form render its answer, answer preload and validate-on-save boxes as plain controls — an override checkbox there would be a choice between a value and nothing — and the fix for the M6 bug recorded above.

    **Built.** `edit_coderunner_form.php` goes from 1,922 lines to 1,601: out come the *Question type* panel, the Details panel, the *Customise* and *Advanced customisation* panels, `load_error_messages()`, `is_valid_new_type()`, `get_languages_and_types()` and the hand-built global-extra and attachment panels; in go the picker, the registry-driven sections with their change counts, and the reading back of a prototype reference and an overrides document. All of CodeRunner 5's validation is kept. Seven tests build the form and read it; the whole suite is 290 tests, and the only one that had to change was the graph-UI save test, which mock-submits form data and now has to name a prototype and pin its fields — a helper, `pin_every_field()`, does that for any CodeRunner 5 form data.

    **Validation reads the resolved question, not the submitted data, and it has to.** Decision 21's override control greys a field with `disabledIf`, and **a disabled control is not submitted at all**, so a question that inherits its CPU time limit arrives with no `cputimelimitsecs` key. Every check that read `$data[...]` would have been checking nothing, or null. They read `$this->formquestion` instead, which is the question with its chain resolved — which is also the more correct thing to check, since what wants validating is the value the question will use, whichever layer supplies it.

    That resolution is the question type's own: `resolve_settings_in_place()` is a two-line public wrapper over the `resolve_inherited_fields()` the run-time path uses, called with the form's question as both arguments, because the form flattens a question's options onto the question itself. So the form cannot drift from the resolver, and the no-chain fallbacks in `question.php` — which existed only because the form built a question without one — are now unreachable and go with the rest of the removal inventory.

    **A bug this uncovered, and it would have been bad.** An empty integer box was cast to **0**. `legacy_converter::cast()` did `(int) $value`, so an author clearing the CPU time limit stored a limit of *zero seconds* rather than no limit — and every run of that question would have failed. Decision 2 already recorded that for an integer field null and 0 are different values; the cast did not honour it. Found by the graph-UI save test refusing to validate, fixed in `cast()`, and pinned by a test. A deliberate `0` is still a `0`.

    **The test case field switches govern the form, not the data.** A column the prototype switches off is not built, and `get_data()` puts the stored values back before the question is saved, so hiding standard input does not blank the standard input of test cases that have it. Validation needs the same treatment, because `copy_testcases_from_form()` reads all four columns of every row and runs before `get_data()` does; one method serves both.

    **Every section starts closed, and the first draft was wrong about this.** It opened any section holding an override, so that a change would be visible without hunting. On real data that opens most of the form: the migration pins twenty fields on every existing question, so a migrated question overrides something in five of the eight sections. Rendering a real question from the development site showed *Template parameters · 4 changed*, *Grading and penalties · 6 changed*, *User interface · 7 changed*, *Template and grader · 2 changed* and *Extras · 1 changed* — all true, and all saying only that the question was migrated. The count on the header is what stops a closed section hiding a change, which is what the design relies on, so the sections stay closed.

    Worth knowing for M9: those counts will read as noise on every pre-6.0 question until an author deliberately flattens one. Nothing is wrong, but the signal the design wanted — *this* question is customised — is not there for migrated questions, and will only appear for questions written after the upgrade.

    **The section headings now have one definition.** `form_section::label()` holds them, in the question type with the registry, and the prototype editor reads them from there too; it had its own copy of seven of the nine.

    **`authorform.js` is no longer loaded, and that is a deliberate loss.** It drove the *Customise* checkbox, the question type menu's AJAX reload through `ajax.php`, the prototype-missing banner and the test-type visibility — all of which belong to a form that no longer exists, and it would have thrown on the missing elements and taken the page's JavaScript with it. What it also did, and what is kept, is attaching the question's UI plugin to the answer and the answer preload: the form now does that itself from the resolved settings, so an author writing a sample answer still gets the editor their students will see, and the settings sections get Ace through `settings_form::require_ace()`. What is lost for now is the live reaction to changing the UI plugin or the precheck setting without saving. That is worth restoring, and is listed with the JavaScript work in increment 6 rather than pretended away.

    **First round of review, and what it changed.** The form was read by its author, and most of what came back was one fault wearing six hats.

    **The grey banding was Bootstrap, not the form.** Every field appeared as its own grey panel with a 3 mm white gap, in the picker, between the test case controls, and down every section. The cause was a rule in `styles.css` that painted each form row grey, listed by id the forty-odd rows to leave alone, and closed the gaps with `margin-bottom: 0`. Two things were wrong with it. It described the CodeRunner 5 form, so a registry-driven one — with an override checkbox and a provenance note beside each control, under names the list had never heard of — came out banded, grey row, white gap, grey row. And `margin-bottom: 0` never worked at all: Boost's `mb-3` carries `!important`, as all Bootstrap spacing utilities do, so the old form banded too and nobody had looked closely. Replaced by painting the *container* of each of the form's own sections, which leaves the margins alone and makes the gaps the same colour as everything round them. Core's General and Tags sections are left alone, as before.

    **The picker is a `selectgroups`, not an `autocomplete`.** The design asked for an autocomplete, for its filter box. Built that way it read badly, and the complaint was precise: it put the current selection in a panel above a search box, where every other Moodle selector puts the menu beside its label with the value showing in it. The precedent named was the question category selector — which is `MoodleQuickForm_questioncategory`, and that **extends `selectgroups`**. So following it costs nothing in convention and gains real `<optgroup>` elements, which removes the disabled-option hack the autocomplete forced (it rebuilds its suggestions from the select's direct children, so an optgroup's contents vanish once its JavaScript loads). What is given up is the filter box, for a native select's keyboard type-ahead. If the library grows past what type-ahead can cope with, that is the point to revisit it — and decision 21 is satisfied either way, since both are standard elements.

    **The chain sheds its root, and often all of it.** *Site defaults › c_program* told an author nothing: every prototype descends from Site defaults, so naming it points at the one layer nobody navigates to from a question form. With it gone, a prototype whose parent *is* Site defaults leaves a trail of one name — the name already showing in the menu — so there is nothing to show at all. What survives is the case the trail is for: a prototype built on another prototype. It now sits beside the menu on the same row rather than in a panel below it, and the one-line summary has the row under it.

    **The test type column is gone unless the precheck is *Selected*.** Under every other precheck setting the answer is the same for every test, so the column read *Check only* on every row of every question and asked the author to read past it. CodeRunner 5 hid it with JavaScript driven by the precheck menu; the setting is resolved before the form is built, so it is simply not offered. Like the four test case field switches it governs the form and not the data: a column that is not shown keeps what it holds.

    **And the change counts now count changes.** This was the substantial one. *Template parameters · 4 changed*, *Grading and penalties · 6 changed* and the rest were counting overrides, and the migration pins twenty fields on every pre-6.0 question whether or not the value differs from what the chain supplies. So the form reported as changed a long list of fields holding exactly the value they would have had anyway — including `hoisttemplateparams` and `templateparamsevalpertry` at their defaults, which is what prompted the complaint. `settings_form::is_redundant()` compares an override against what the field would inherit, through the registry's own normalisation, and the headers count only overrides that make a difference. On the question that reported five changed sections, the count is now **one**.

    The overrides themselves are left in the data. Dropping one on save would unfreeze behaviour the migration deliberately froze, which is the author's decision and not the form's (M3), so a redundant override is still shown as an override — it simply stops being counted as a change.

    **What the counts then revealed is a Site defaults problem, not a form problem.** Across 2,000 questions of the development site, the typical question has twenty overrides of which **six or seven** are genuinely different. The fields most often different are `penaltyregime` (1,920 of 2,000), `uiparameters`, `templateparams`, `answerboxlines`, `maxfilesize` (1,289) and `precheck` (1,127) — and for three of them the reason is that Site defaults disagrees with what CodeRunner 5's form actually defaulted to:

    | Field | Site defaults | Commonest value in the site's questions |
    | --- | --- | --- |
    | `penaltyregime` | `10, 20, ...` | `0, 10, 20, ...` (7,252) |
    | `maxfilesize` | 0 | 10240 (9,979) |
    | `precheck` | 0 (Disabled) | 1 (Empty) (7,792) |

    Editing Site defaults to match would make thousands of overrides redundant and the counts fall further, and it changes no existing question's behaviour, because each pins its own value. It only sets better defaults for questions written from now on. That is M8's and M9's business rather than M7's, and it is the first thing the prototype editor will be used in anger for. The collected fields — template and UI parameters — are different: a question's contribution adds to its prototype's rather than replacing it, so showing them as changed is right.

    **The provenance note stops naming Site defaults.** It said *Inherited from Site defaults* on row after row. The layer is worth naming when it is one the author could go and edit — the prototype their question is built on, or an ancestor of it — and is noise otherwise, so a value coming from Site defaults or from the registry default now reads simply *Inherited*.

    **Second round of review.** Three faults, two of them mine from the first round.

    **The form could not save.** Taking `clean_question_form()` out of the form's question builder took the test cases with it — that call is what turns the submitted arrays into `$question->testcases` — so a question with *Validate on save* set died in `jobrunner.php` on a null test case list. Restored, with a test on the invariant rather than on the symptom, because the symptom needs a sandbox and the invariant does not. The same call had been doing two other jobs: nulling a sandbox of `DEFAULT`, and tidying a penalty regime typed as `10%, 20%, ...`. The second had broken differently and silently — the tidying reached the column, and the column is now written from the overrides, so the untidied value was what got stored. It is tidied before it becomes an override now, in one place that both save and validation pass through.

    **The `<<` buttons stopped working.** The table of failed test cases offers a button per row that replaces a test case's expected output with what the sample answer produced, and it lived in `authorform.js`, which the new form does not load. It is now `qtype_coderunner/replaceexpected`, forty lines that depend on nothing but the ids the failure table renders. That is the second thing lifted out of `authorform.js` rather than lost with it, after the answer box's UI plugin; what remains in that module really is all machinery of the old form.

    **And the test cases wanted CodeRunner 5's styling back, not a redesign.** The first round replaced the per-row grey with a panel per section, which suited the settings sections and ruined the test cases: the box round each test case lost three of its four sides, leaving a ghost, and the fields lost the five pixels of padding that separated one from the next. The box is drawn properly now — sides on every row of a test case, top on its first field, bottom on its controls, which is why the controls are the last element of the repeat whether or not the test type is offered — and the padding is back. The lesson is that the per-row rule was carrying two different jobs, a background for the settings fields and a box for the test cases, and only the first wanted replacing.

    **Third round of review, which settled the override control.** The question the control asks turned out to matter more than the control.

    **The test cases wanted CodeRunner 5's borders back, and the lesson is where they belong.** The faint `#bbb` lines down each row and the `#ccc` line under the controls are restored. What had made them look like a ghost was not the borders but the background: with the grey on the *container*, a border on a row cannot line up with it, because Boost's rows carry negative margins. Background and border have to live on the same element. The grey is on the rows now, so the band between test cases is the container showing through — white, as it was.

    **A prototype change rebuilds the form.** A hidden no-submit button and a twenty-five-line module that clicks it when the menu changes. The rebuild needed nothing else: `chosen_prototypeid()` already reads the submitted value, so the chain, the summary, the documentation, every inherited value, every provenance note and the test case columns the new prototype offers all follow. Two properties worth recording. The author's typing survives, because the rebuilt form is populated from the submission. And with no JavaScript nothing is lost — change the menu, save, and the saved question shows the new settings — so this is an enhancement rather than a dependency.

    Chosen over fetching the three pieces of prose through `ajax.php`, which would have been cheaper than first thought — that script is an `AJAX_SCRIPT` page with its own `require_login()`, `require_sesskey()` and capability check, so no web service is involved. What decided it is that a prototype change can alter **which elements exist**: the test case field switches and the precheck setting decide whether the standard input, expected, extra and test type columns are built at all. Patching that from the browser means adding and removing repeated form elements, which is the most rot-prone thing in a Moodle form. The server gets it right by construction.

    **The override control asks about inheritance now, and the three attempts are worth recording.** The complaint was that *Override ✓* against a value identical to the parent's reads as a mistake, on a form where the migration has pinned twenty such fields.

    1. An *Inherit* Yes/No **menu**, the inverse of the stored state. Right about the semantics — *Inherit: No* is a true statement where *Override ✓* looked like an error — and wrong about the form: two bare Yes/No menus side by side, one for the field and one for inheritance, give an author no way to tell which is which.
    2. So a **checkbox** carrying the visible word *Inherit*, separated from the field's own control, which greys while the box is ticked. The label is what the first attempt was missing.
    3. And the note beside it says **`Parent: Yes`**, not *Inherited: Yes*. Two words for one idea, next to a box asking about that idea, read as a second opinion on the same question.

    The note is also now unconditional. It had shown the value only when the field was overridden, on the grounds that an inherited field's control already displays it — which made the line mean one thing in one state and another in the other. It answers exactly one question, what ticking *Inherit* would give you, and says so in the same words either way. The layer is named only when it is one the author could go and edit: `Parent: Template grader (from python3)` where a prototype supplies it, `Parent: Yes` where Site defaults or the registry default does.

    **A marked field means a changed field.** A mark on the provenance line, shown only where the override differs from what would be inherited, so it agrees with the header count by construction; and one footnote per section that has any, saying what the mark means. The glyph was `i/warning` until the fourth round of review replaced it, for the reason recorded there. Per section rather than once per form, because a legend outside the sections would sit in a collapsed region or far from what it explains.

    **Rejected, and the reason is worth keeping.** The cheaper proposal was to keep the checkbox and tick it only when the value differs from the parent. That is not a display change: the box is the input that decides whether the override is *saved*, so rendering it clear would drop the override on the next save — nineteen of them, on a migrated question, as a side effect of editing one field. The field would then follow the chain, and a later edit to Site defaults would move thousands of questions. Dropping redundant overrides is worth doing, but as a script the maintainer runs deliberately, and only where the value comes from the registry default with nothing in the chain setting it, so that there is nothing that could later change under the question.

    **Two strings left unused** by the rewording — `inheritedvalue`, `inheritedfrom`, `inheritednotset` — for M8 to clear.

    **Fourth round of review: the code fields ignored the Inherit box.** Every control on the settings form is greyed by `disabledIf`, which sets the `disabled` attribute on the input — and that is enough for every control but the seven that Ace takes over. Ace hides the textarea, puts an editor of its own beside it, and reads the textarea's `readonly` attribute **once, as it is constructed**, watching nothing afterwards. So the template, the result columns, the template and UI parameters, the sandbox parameters and the two extras all stayed fully editable while reading *Inherit ✓*, on both forms. The consequence was worse than the appearance: a disabled control is not submitted, so an author who typed into an inherited template had the edit dropped on save with nothing said.

    Fixed in two halves, which is what the asymmetry of Ace's reading forces. The markup carries the initial state — `settings_form::input_element()` adds `readonly` to a code field it is rendering as inherited, which Ace honours as it starts up, so there is no race against the AMD loader. `inheritedcode.js`, thirty lines, follows the checkbox from then on: it sets the editor read-only, keeps the textarea's attribute in step, and puts a class on the field's row that greys Ace's wrapper, because a read-only editor is otherwise indistinguishable from an editable one.

    So decision 21's "no JavaScript at all" now holds for every control but the code fields, and the class docblock says so rather than claiming otherwise. What is given up is small and worth naming: with scripting disabled entirely an inherited code field cannot be typed into until the form has been saved with *Inherit* clear — but with scripting disabled `disabledIf` does not grey anything either, so that form was already half-functional.

    **And the mark is an asterisk, not a warning triangle.** Shown to two colleagues of the author, the mark read as a warning rather than as a marker — and it was one: `i/warning` maps to `fa-triangle-exclamation text-warning` in core's icon map (`icon_system_fontawesome.php:354`), so it is a hazard triangle, and it carries the amber from the map whether or not the caller asks for it. It is now `i/asterisk` in `text-primary`, at the scale of the note it sits beside. An asterisk is also what a footnote reference *is*, so the mark and the per-section legend that explains it are now the same device rather than two; the legend carries the same glyph, decoratively, and the mark keeps the label for assistive technology.

    Rejected: a *Changed* text badge, which would have described itself and retired the legend altogether, but puts six or seven badges down a section of a migrated question. The asterisk costs the least ink of anything that stays findable, which is the mark's whole job — the count on a closed header says a section holds a change, and the mark is how it is found once the section is open.

    **One question for the maintainer, left open on purpose.** The eight settings sections at the foot of the question form are a lot of closed headings for an author who only wants to write a question, and the proposal was a single *Customisation* section holding them as subsections. Moodle's form package does not do that, and the reading is worth recording. A `header` element is strictly flat: `renderHeader()` closes the fieldset that is open and opens another (`formslib.php:3550`), so two headers are siblings and never nest. `setAdvanced()` on a header does not hide its section either; it marks the fields advanced, so the heading stays and its contents move behind *Show more…* (`formslib.php:2025-2056`). Raw HTML cannot wrap the headers, because an `html` element renders inside whichever fieldset is open, so the opening `div` would land in one fieldset and the closing one in another and the browser would repair the nesting away. And `core\output\local\collapsable_section`, which is the component core would want here, takes its content as rendered HTML, which a form's elements cannot be turned into in isolation — `toHtml()` is one of the two PEAR methods that throw under PHP 8.3, recorded under M6.

    What would work is one real `header` whose fieldset contains eight hand-written Bootstrap collapses, with `collapsable_section.mustache`'s attributes copied for the accessibility. The costs are: Moodle's remembered per-section open state is lost for the subsections, the *Show more…* machinery applies to the block rather than to each section, and a validation error inside a collapsed subsection will not open it as core's own does, so an erroring subsection would have to be left open by the form. The cheaper alternative is CodeRunner 5's two-step — one closed section holding a *Customise* checkbox, the sections appearing after a no-submit reload — which costs a round trip and makes an author who only wants to *read* what the prototype sets tick a box that says they mean to change it. Nothing is built either way until the maintainer chooses.

    **On hold, with the reason.** Shown the form, two colleagues of the author did not share the concern, and said that Moodle forms routinely carry sections nobody opens. It waits for further feedback rather than for a decision, so the reading above is recorded for whoever picks it up.

    **A fifth round, and this one was a bug with teeth: pressing *From another course…* saved the question.** Reported as "it drops me into the quiz page I was editing", which is what it looked like. What it was doing was saving a new version of the question — four of them, in the author's case — and redirecting to `returnurl` as a successful save does. The access log settled it: each POST returned 303, each had a Jobe run immediately before it (so *Validate on save* had run, which only happens on a real save), and `lastchanged` climbed 31944, 31945, 31946, 31947.

    **The mechanism, which is worth understanding because it will recur.** A no-submit button is recognised by formslib finding its *name* in `_noSubmitButtons` on the request that carries the press — and that is a **different request from the one that drew the button**, built by a `definition()` that sees the press in `$_POST` and therefore takes a different branch. `add_other_course_step()` registered the name in each of its two branches, but the second branch returns early when the author has no other course to borrow from, and that early return skipped the registration. So for exactly those authors, the press arrived as an ordinary submission: formslib validated the question, ran the sample answer against the sandbox, saved and redirected.

    Which authors? `borrowable_courses()` asks `get_user_capability_course()` and drops the author's own course, so **anyone with CodeRunner management rights in one course only** — the common case for a teacher, and the case the author's own account happens to be in, with one course out of eight. A site administrator never saw it, which is why it survived the round of review that built the step and a unit test that already covered the "nowhere to borrow from" state: that test asserted the message and not the registration.

    The fix is to register the name **once, unconditionally, and before the element is created**, which also fixed a quieter fault in the same place. `MoodleQuickForm_submit` asks `isNoSubmitButton()` as it is constructed (`lib/form/submit.php:97`) and only then marks itself `data-skip-validation`, `data-no-submit` and `onclick="skipClientValidation = true"`. Registered afterwards — as both of the picker's buttons and the prototype editor's were — the button is honoured by the server but still runs every client-side rule on the form in the browser, and the picker itself carries a required rule. Core registers before adding, for this reason (`lib/formslib.php:1172`). All three buttons do now, and a test asserts the markers are on them.

    Two lessons, both general. A no-submit button's registration must not depend on anything that can differ between the render and the press. And a test for a state like "nowhere to borrow from" should assert the invariant the state threatens — here, that the press is still a press — not only the message it shows.

    **A sixth round, and it settled what the Inherit control means on a field that merges.** The question was asked of the two JSON documents — template parameters and UI parameters — which are the registry's collected fields: every layer that holds one contributes it, and the contributions are merged key by key with the nearest winning. The control was offered on them like any other field, and three things followed from that, each of which looked like a separate bug.

    A new question showed a **copy of the nearest ancestor's document** while saying *Inherited*, because `inherited_value()` returns the nearest contribution — which is the right thing for a field that replaces and the wrong thing for one that merges. Unticking the box then stored a duplicate, which merges to no effect and stops following the prototype it was copied from. Migrated questions showed the field **marked as changed with an empty box**, because `is_redundant()` compared the empty document against the parent's and found them different; at run time an empty document contributes nothing, so the question changed nothing. And the control itself asked a question with no answer: an empty contribution and no contribution are **the same state**, so *Inherit ✓* and *Inherit ✗ with an empty box* mean the same thing.

    Measured on the development site, across the 12,756 migrated questions that carry an overrides document: `uiparameters` is present on **all** of them and empty on **10,199**, and `templateparams` is present on all and empty on 3,545. So four questions in five were reporting a change to their UI parameters that did not exist.

    **Settled: a merging field has no Inherit control.** It holds this layer's own document and nothing else — empty where the layer contributes nothing — its label carries a second line saying *(merges with parent)*, and the note beneath says what it merges with: the merged document where every contributing layer can be read as JSON, and the contributing layers by name where one cannot, since a document written in Twig cannot be merged without being run. The mark is shown when the document says something, which is what *changed* means for a field that adds rather than replaces, and `is_redundant()` now asks emptiness rather than difference. An empty document is **dropped on save** — the one place where dropping an override is safe, because contributing nothing and holding nothing are provably identical, so nothing the migration froze comes unfrozen.

    **What is deliberately not claimed.** A document identical to the parent's also changes nothing, and is still marked, because saying otherwise would need the parameters evaluated — in Twig or on the sandbox — which a form cannot do. An unreadable document is treated as saying something for the same reason.

    **What does not exist, and is worth knowing.** There is no way to *prevent* a merge. Template parameters from every contributing layer merge, nearest key winning; a key the chain supplies can be given a different value but cannot be removed, and CodeRunner 5 was the same, so nothing is lost. UI parameters have one escape, and it is a side effect rather than a choice: `merge_rule::IF_SAME_UI` means a layer's UI parameters count only where the UI plugin in force at that layer is the one finally resolved, so changing `uiplugin` discards every ancestor's. A per-field *replace rather than merge* flag would be a new feature.

    **And the same for the two companions, which settles the rule.** `templateparamslang` and `templateparamsevalpertry` are collected too, and they are not inherited either: they qualify the layer's *own* contribution, and `chain_layers()` gives a layer that does not set the language the **registry default**, not its parent's. So a control reading *Inherit* beside a note reading *Parent: Twig* promised something the run-time path does not do — a question contributing Twig parameters while leaving the control alone would have been evaluated as *None*. Not reachable on any migrated question, since the migration pins the language on all 12,756, but a trap for anything written in the new form.

    They lose their controls too, and the rule is therefore simply **a collected field has no Inherit control**. Each is shown at its own value or the registry default, is stored only when it says something — a non-empty document, or a qualifier away from the default — and is marked when it is stored. The baseline for *says something* is the registry default and not the layer above, because the default is what the run-time path gives a layer that stays quiet. A consequence worth knowing: on the development site 963 questions pin `templateparamslang` as `twig` while contributing no parameters at all, so they will show a mark against a language that qualifies nothing until the parameters arrive or the pin is dropped. Dropping a qualifier when its document is empty would clear those, and `perlayerwith` in the registry already declares which qualifier belongs to which document — but an author who blanks their parameters mid-edit would silently lose the language with them, so it is not done.

    **The prototype editor now refuses an unreadable merging document.** Every question beneath a prototype merges its template and UI parameters, so one that cannot be read breaks all of them at once, and the question form — which has validated both since CodeRunner 5 — would have reported the breakage against the question rather than the prototype that caused it. Readability is the whole of the check: there are unlimited ways to write a prototype that breaks its children and only this one is cheap to catch. Two cases are skipped because the document is not JSON yet: template parameters in a language other than *None* are a program that produces JSON when it runs, commonly a Python one, and either document may hold Twig, which is JSON only once rendered — detected by its delimiters, since rendering it needs a question, a seed and a student.

    **A seventh round: four tidying faults and one that broke questions.**

    **The sandbox menu's `DEFAULT` was stored, and there is no sandbox of that name.** `get_sandbox()` refuses a question that asks for one, so a prototype saved with it breaks every question beneath it — which is what happened to the development site's `python3_scratchpad`, whose author saved it with the commit message *"Changed sandbox from explicit jobesandbox to DEFAULT"*. `DEFAULT` is the menu's name for **null**, meaning "whichever sandbox claims the language", and CodeRunner 5 converted it in `clean_question_form()`. Under CodeRunner 6 the columns are written from the overrides document, so mutating the question object after the submission has been read no longer reaches what is stored — **the same trap as the penalty regime's in the second round, one line below it in the same method**, and it was not looked for. The conversion is now in `legacy_converter::cast()`, which both forms and the migration pass through; and `get_sandbox()` treats a stored `DEFAULT` as null, so data that already holds it — this site's prototype, or a question imported from a site that stored it — works instead of being refused.

    The lesson generalises past this field: anything `clean_question_form()` does to a value is invisible to CodeRunner 6's storage. Those are the penalty regime, the sandbox, and nothing else, which is now checked rather than assumed.

    **The parameters, their language and their per-try switch are one composite, and are rendered and counted as one.** The registry has said so since M1 — `perlayerwith: ['templateparamslang', 'templateparamsevalpertry']` on `templateparams` — and nothing but a test had ever read it. The form presented the three as peers, which is what made the section hard to read: two of the controls are inert unless the third says something, and counting them separately reported one authoring decision as two or three changes. The components now sit in the document's own group, each behind its label, the group carries their shared help, and `add_section()` and `changed_count()` skip any field another field names as a component. On the development site's question 31943 the Template parameters section goes from *3 changed* to *2* — the parameters, and the hoist flag, which is a genuine second decision. A field pinned without parameters is no longer a change at all, which clears the 963 questions holding `twig` against nothing.

    This is the cheap form of the abstraction the author asked about: the three are one composite whose parts have no meaning in isolation, and a properly typed field hierarchy would say so in the type system. The registry already says it in data, and the form now reads it, which buys the visible half without a migration or a class hierarchy. The honest remainder is that `settings_form` dispatches on four predicates where polymorphism would read better; that is mechanical to change and buys nothing an author can see.

    **An unrecorded template-parameter language now means *None*, which is what it has always meant everywhere else.** The empty string reaches `evaluate_template_params()` from every cast of an absent language — a null column, a prototype in the fallback path — and, since the previous round, by design: a question whose language is *None* stores no override, so the legacy column is written null. Read as neither *None* nor *Twig* it fell through to the sandbox, which was asked to evaluate the parameters in a language called "". Fixed by the author in `question.php`; a test pins it, and pins that it agrees with *None*.

    **And two on the prototype list page.** Its intro said built-in prototypes cannot be edited, which decision 23 stopped being true; the wording now says where they are edited and what the first change does, and the unused `cannoteditbuiltin` string goes. More seriously, the page offered links nobody but an administrator could follow: `edit.php` and `usage.php` both take their context from the prototype's *own* course, so a site prototype is governed by the capability at system level, which a teacher holding it in one course does not have — and a course's page lists the site prototypes beside the course's own, so every built-in row led to *you don't have permission*. The page now names a prototype it cannot offer and prints the usage count without linking it. Checked by rendering the page as the site's own non-admin author: 21 site rows unlinked for them, all linked for an administrator.

    **A halfway house was built and then backed out, and the reason is CodeRunner 5.** In CodeRunner 5 a teacher could not see a site prototype at all — the prototypes were questions in a system-level category they could not browse — and read what their question type set by ticking *Customise* on a question, which filled the form with the resolved values. CodeRunner 6 does that better and without the checkbox: every control of the question form shows the inherited value and names the prototype it comes from. So the prototype *library* is for the people who manage prototypes, and the question form is where an author reads what their type sets. That is the rule now, and the links a non-administrator cannot follow are simply not offered.

    What was built first is recorded below, because two of the three things it uncovered are real whichever rule holds, and because the reasoning is what would have to be revisited if the view is ever wanted.

    **The halfway house, built and reverted.** `edit.php` threw for any non-administrator opening a site prototype, so the read-only view it computed for exactly that case — `$readonly = $isbuiltin && !(is_siteadmin() && $courseid == SITEID)` — was unreachable, and the list page's answer to that was to withhold the links. Both are wrong: design section 8 wants a built-in "readable by anyone choosing it", because an author cannot build on a prototype without seeing what it sets.

    **What was called a widening of access mostly is not.** The question form already shows every value a site prototype supplies, in the controls of any question built on it, to any author who can edit that question — the template included. What the editor adds is the change history with its commit messages and the list of support files. The two things that *were* real are worth recording, because neither is about policy.

    The first is that `$readonly` meant **"is a built-in"** rather than "I may not write this", so removing the gate on its own would have handed a non-administrator write access to every site prototype that is not a built-in, Site defaults among them. It is now `!prototype_candidates::may_edit($prototype)`, the same predicate the list page asks before offering a link, and the `$isbuiltin` term survives only to choose which read-only notice to show.

    The second is that the page was conflating two courses, which is why the gate looked like the whole of the problem. A prototype's **scope** is where it lives: it decides whose library lists it, which parents it may choose, where its support files are stored and who may change it. The author's **vantage** is the course they are working in, and that is where the right to *read* it comes from, because the capability is declared at course level and a teacher does not hold it at system level. `edit.php` took both from the prototype, so the system-level capability check refused a teacher before the administrator gate ever ran. The two are separate variables now; the list page's links carry the vantage; and creating a site prototype stays an administrator's business, which is the one thing the old gate was right about.

    One consequence to know: the right to read comes from a named course, so a bare `edit.php?id=<site prototype>` with no `courseid` still falls back to the system-level check. Every link the plugin renders carries the course, so only a hand-typed or bookmarked URL reaches that, and it fails as it did before rather than newly.

    The usage report was left as it was — its context is the prototype's own, so a site prototype's report stays an administrator's. **Superseded on 13 November by decision 31**, which gives the report the viewer's vantage and the library's count an unconditional link, and leaves the editor's rule alone.

    **What survives the revert, and why.** The scope-and-vantage split and the read-only view go; `edit.php` reserves a site prototype to administrators again, and the list page names one without linking it. Two things stay.

    The first is `inheritedcode.js` refusing to unlock a frozen field, which is a bug of its own and was never about prototypes. Formslib freezes a form the author may only read by rendering every control `readonly disabled` — and the *Inherit* checkbox as a real input, disabled, and unchecked wherever the layer overrides the field. The script read that as "not inherited, so unlock it" and handed back a fully editable Ace editor. The question form freezes itself the same way whenever the author may neither edit nor save a copy (`edit_question_form.php:301`), so that was a live fault on a page CodeRunner 6 has had all along, found only because the prototype editor put a frozen form in front of an author. A disabled checkbox is not a statement about inheritance: it says the author has no say, and the markup's own state stands. `require_ace()` also takes a read-only flag now and does not ask for the script at all in that case.

    The second is the knowledge that `$readonly` in `edit.php` means *"is a built-in"* rather than *"I may not write this"*. Under the restored gate it is unreachable — nobody who may not write a site prototype can open it — so the read-only machinery in `prototype_form` is retained and currently dead. That is worth knowing rather than tidying away: it is what would have to be corrected first if the read-only view is revived, since on its own it would hand a non-administrator write access to every site prototype that is not a built-in, Site defaults among them.

    **What is left of M7.** M7's share of the removal inventory and increment 6 (Behat), and increment 2's deferred exit criterion: one question saved through the new form on a prototype CodeRunner 5 also knows, then the verification script. Recorded below.

    **Exercised against real data.** The form was rendered for a question on the development site: 226 KB of HTML, the sections in the design's order, the picker showing *Used in this course* as a disabled heading with its prototypes indented beneath, and the chain beneath the picker reading *Site defaults › c_program*.

    **The verifier was run over the whole site, which was the wrong run, and what it measured was two days of authoring.** The verifier's premise is a freshly migrated database: question overrides written by the migration, paired with prototypes as the migration snapshotted them. The development site has not been in that state since 5 November, when M3's run reported zero differences across every question — which is the run this one duplicated. In the days since, the prototype editor and the new question form were exercised by their author, so a re-run reports that authoring and nothing else: 12,350 questions, 9,528 unchanged, 2,822 changed, every one of the 2,822 traceable to a prototype edited after the migration.

    | Fields | Questions | Prototype | Version | The author's own commit message |
    | --- | --- | --- | --- | --- |
    | `sandbox` | 2,444 | `python3_scratchpad` | v6, 10 Nov | *Changed sandbox from explicit jobesandbox to DEFAULT* |
    | `cputimelimitsecs`, `memlimitmb` | 372 | `python3` | v3, 7 Nov | *Increased time limit and memory limit to allow for more use of libraries* |
    | `memlimitmb` | 4 | `python3` | v3, 7 Nov | the same change, on questions that already pinned the CPU limit |
    | `template` | 2 | `c_function` | v4, 10 Nov | none, and the template now begins `// TESTING 1 2 3 4` |

    All four are the chain working — an edit to one prototype reaching every question beneath it, 2,444 of them in one case — measured by a tool that is not for measuring it.

    **The run is therefore not evidence about the migration, and no conclusion about the verifier should be drawn from it.** An earlier draft of this section proposed comparing each question against its prototype's v1 so that post-migration authoring would stop registering. That solves a problem the verifier does not have: it runs on a freshly migrated database, where there is no authoring to register. Withdrawn.

    **Two faults in the verifier, which the run did find, and which the right run would have hit too.** A question CodeRunner 5 cannot resolve at all — every prototype made in the prototype editor is one, so every question saved through the new form on one is — was recorded as a *changed setting*, which says the migration altered a question it never ran on. There is one resolution there, not two, and nothing to compare; it is counted and named in its own category now. The marker was also a bare string where every other difference is a before-and-after pair, so printing it threw a TypeError and took the run's output and exit status with it. Both fixed, with a test. The three questions that exposed them are the three saved through the new form on 10 November, on `python3_function`.

    **So increment 2's deferred exit criterion is one question's worth of work.** ~~Still outstanding.~~ **Met on 12 November**; see the status paragraph at the top. It needs a question saved through the new form on a prototype that CodeRunner 5 *also* knows — a built-in such as `c_program` — so that both sides can resolve it; the three form-saved questions on the site are on a prototype that exists only in the manager. Saving one and re-running the script closes it.

5. ***Make prototype from this question***, the legacy prototype-question banner, and M7's share of the removal inventory below.

    ***Make prototype from this question* is built**, as `prototype_promotion`, with the scope question — who may add a prototype to a course — in the manager beside the other scope rules. A no-submit button reveals a name box and a *Use it for this question* checkbox, ticked; saving the question creates a child of the prototype it is built on, in the question's own course, holding exactly its overrides. Twelve tests.

    **Re-pointing clears the question's own overrides, and has to.** The new prototype holds them, so keeping them as well would leave every field overridden with exactly the value it now inherits — the redundant duplicate the sixth round of review removed from the merging fields. Harmless at run time, wrong in intent: a question holding a copy stops following what it was copied from.

    **Declining to re-point is not the same question asked twice.** Either way the question resolves to what it resolved to before; what differs is what happens when the new prototype is next edited. A re-pointed question follows it, one left alone does not, so the checkbox is a real choice and not a confirmation. The test that matters asserts the first half of that: a promoted question resolves identically, field by field, and layer by layer for the fields that merge — where the layer a contribution comes from does change, and is meant to.

    **Exactly those overrides, redundant ones included.** A migrated question carries about twenty overrides of which six or seven differ from what it would inherit, so promoting one yields a prototype pinning fields it need not. Dropping them would read better and behave differently: an override equal to the parent's value still *freezes* it, so a question re-pointed at a prototype that had dropped it would begin following the grandparent for that field. M3 settled that unfreezing what the migration froze is the author's decision and not a form's, and the design's wording — "holding exactly those overrides" — says the same. The consequence is M9's to fix, not promotion's: promoted prototypes will read as noise until the built-ins and Site defaults agree with what questions actually hold.

    **The promotion happens on save, not on the press.** The button only reveals the box. Doing the work on the press would mean rebuilding the form with every promoted field freshly *inherited* — against formslib's repopulation of the controls from the submission, which is a fight — and would leave a prototype behind if the author then pressed Cancel. On save it is one request, and nothing exists if the save fails.

    **An empty name means *never mind*.** An author who reveals the box and thinks better of it has no way to hide it again, so an empty name has to make no prototype rather than an error. A name already taken is an error against the box, carrying the manager's own clash message.

    **The no-submit registration is unconditional**, which is the second round's lesson from the picker's *From another course...* step: the press arrives on a request that may take a different branch — here, one where the author has no prototype to be a child of, or no right to create one, and the button is not drawn at all — and a name missing from the no-submit list exactly when the button has been pressed makes formslib take the press for a save. The test asserts the registration in both states rather than the button's presence, because `no_submit_button_pressed()` memoises its answer in a function static for the whole request and so cannot be asked twice in one test process.

    **Support files and the question's own fields do not move.** Neither is in an overrides document to begin with: `overrides_from()` refuses instance fields and file fields, which is what makes the hand-over a straight copy rather than a filter, and a prototype holding an instance field would break every question beneath it. So a promoted prototype supplies settings and not files, and the question keeps its sample answer.

    **Checked by rendering**, on a real question of the development site: the button in the *Question type* section under the picker, and in the revealed state the name box, the checkbox ticked, and the button gone. The two helper classes' elements sit outside the control inventory's scan, which reads `edit_coderunner_form.php`'s own source; new controls are governed instead by the check that every registry field is accounted for, and these are form machinery rather than fields.
    **The legacy prototype-question banner is built**, as `legacy_prototype_notice`, with eight tests, and read on a real legacy prototype question of the development site.

    **What it replaced was worse than nothing.** Opening one showed the CodeRunner 6 form: a picker with nothing selected, and eight sections of settings resolved from an empty chain, so every field displayed the registry's default and claimed it was the question's. An author's first instinct — edit this to change the question type — met a form describing a different question.

    So the form for such a question is the banner and nothing else: what the question used to define, a link to the prototype it became, and the fact that nothing here affects any other question or any question type. The name is escaped, being author-supplied text that reaches the page as markup. A prototype the author may not edit is named without a link, by the rule the library's own list follows; a name with no prototype behind it says so, which is reachable because the conversion runs on cron. The link carries the id alone, because `edit.php` takes the course from the prototype and discards a `courseid` given beside an `id`.

    **The second paragraph points somewhere else on purpose.** The first names the prototype and links to it; the second links to the **library** and to the **CodeRunner management page**, because this question is the one thing on that route that will not last — the wording says so — and a way back that went through it would go with it. Both links appear whether or not the prototype itself can be found or opened, so an author whose first link is missing still has the route. One string, not a copy in each of the three variants.

    **And the form declines to save, which the design did not ask for.** Design section 7 says Moodle has no read-only questions, so the banner is the safeguard. That is true of the *question bank*, which goes on listing and offering the question whatever this form does. The form itself can decline, and has to: with the settings sections gone, a save would write their absence into the question's own CodeRunner 5 columns and erase the one thing the migration was careful to leave alone. The controls are frozen, which is what makes the page read as a view rather than an invitation, and validation refuses as well, because a frozen control is not submitted rather than defended. Moving the question to another category still works, as core leaves it working on a question its author may not edit.

    **Two things about that refusal, both of which were asked about.** It does not depend on *Validate on save*, which is the natural doubt because most prototype questions have it off: that setting decides whether the sample answer is run, inside a method that `validate_defined_fields()` calls on **every** submission regardless, and a non-empty return makes `get_data()` hand the question bank nothing. Asserted through a real submission rather than by calling `validation()` directly, since that is the half worth doubting. And the refusal happens *before* the parent is consulted, because core's own checks read fields a frozen form does not submit — the first of them handed a null category to `strpos()`, which the freeze had quietly introduced.

    **A prerequisite had to be fixed first, and it was a live fault.** The banner's central promise — that editing here affects nothing else — was false. `snapshot_user_prototypes()` was an upsert, and it has to stay re-runnable, so every run re-read every prototype question and wrote a new version of any prototype whose content had drifted. An author who edited a prototype in the editor had their work reverted to whatever the dead prototype question still said, with *Updated by the CodeRunner prototype installer* against it. Measured on the development site, **14 prototypes were one task run away from exactly that**, and that count excludes every name held by prototype questions in more than one course. The snapshot is create-only now: a built-in is still updated, because CodeRunner maintains it and a release ships changes to it, but a user prototype question is converted once and the prototype is the authority from then on. Recorded in the manager's own history, and it is also what makes the restore work above safe to queue the task from.

    **`prototypetype` is what makes the banner possible, which settles a reading of the design.** Design section 7 says the migration *points each prototype question at the prototype it became, so it simply becomes an unused question of that prototype*, and that clause can be read as a change to the data: clear `prototypetype`, set `prototypeid`, and the question becomes an ordinary question of that type. It cannot mean that, because the sentence immediately after it asks for the banner — and if `prototypetype` were cleared, nothing would distinguish these questions from any other CodeRunner question, so there would be no way to know which ones to show it on. The marker is the only one there is.

    So the migration leaves them exactly as they are, the restore path now does the same explicitly, and *points at* is what the form does rather than what the row records: the banner finds the prototype by the question's `coderunnertype` within the author's course scope, which is the lookup everything else uses and which decision 18 keeps stable by freezing the name. M8's clean-up script deletes the questions when an administrator is satisfied.

    Storing the reference on the legacy question would make the link exact rather than resolved, and survive a rename of the prototype. Not done: `prototypeid` on such a row would be a pointer nothing else reads — `resolve_inherited_fields()` never consults it, since the question is not a question with a prototype — and the banner already says so plainly when the name finds nothing.
6. **Behat** over override, revert and prototype-change. **In progress, 14 November.**

    **The environment had to be fixed before any run meant anything.** The GitHub workflow never installed the prototype manager, so `qtype_coderunner` could not satisfy its own dependency and every job collapsed — PHPUnit included — which is why the CI output in hand was unusable. Both plugins turn out to be pushed and current, contrary to the status note above, so the fix was one `add-plugin` line. The matrix also still named three Moodle branches older than the 5.0 that `version.php` requires; those are gone, `MOODLE_500_STABLE` is in, the PHP version on each row is now that branch's own floor, and pgsql moved to the surviving newest row. The `moodle-ci-runner` on the development machine needed `jobe_host` to be `jobe` rather than `localhost:4000`, which is what `tests/fixtures/test-sandbox-config.php` now works out for itself rather than being edited between runs.

    **Three new steps carry the whole conversion**, in `tests/behat/behat_qtype_coderunner.php` — renamed from `behat_coderunner.php` so that Moodle can find page resolvers on it, which a run confirmed does not disturb step discovery.

    - `I override the CodeRunner fields "a, b"` clears `inherit_<field>`, expanding the fieldsets first because the sections render collapsed and the singular *set the field* step does not expand them.
    - `I choose the CodeRunner prototype "python3"` strips the non-breaking-space tree indent from the picker's option labels before matching.
    - `I add a CodeRunner question on "python3" filling the form with:` replaces `I add a "CodeRunner" question filling the form with:` and its `id_coderunnertype` row, which CodeRunner 6 cannot express as one table: choosing a prototype rebuilds the form and discards whatever was already filled in.

    Page resolution for the manager's own pages lives here too, under CodeRunner's names — `"qtype_coderunner > prototype library"` and `"qtype_coderunner > prototype"`. **A feature is a robotic teacher**, who neither knows nor cares which plugin rendered the button being pressed, so no `.feature` file, step, resolver or generator belongs in the manager. The dependency direction agrees: the question type declares the manager and may call it, while the manager declares nothing and could not, that being a cycle.

    **A prototype generator**, `tests/generator/lib.php` and `behat_qtype_coderunner_generator.php`, so a feature whose subject is something else can say `the following "qtype_coderunner > prototypes" exist:` instead of building one through the editor. Five tests. Two things they caught: a site prototype is `courseid == SITEID`, not 0, and `override_set` already refuses a field name the registry does not know, so a misspelled column is an error rather than a dropped setting.

    **The author form gained accessible names, which was a real defect rather than a test inconvenience.** Every inheritable field is wrapped in a group with its *Inherit* checkbox, and formslib labels the group and marks that label `aria-hidden`, so all 35 of them were unnamed inputs — a screen reader announced nothing. `input_element()` now gives a grouped control an `aria-label` from its registry label; code fields are added standalone, keep a real label, and are asserted not to carry a duplicate. The layout was kept deliberately rather than un-grouping the inputs to get `<label for>`. One consequence: Mink's field selector matches id, name, placeholder or a label's `@for` and **never `aria-label`**, so a feature must use `id_` locators for these fields, which is what `edit.feature` and `backup_and_restore.feature` now do.

    **Removed rather than repaired**, on the rule that a test for deleted functionality simply goes: `duplicate_prototype.feature` entirely, since all four scenarios turned on prototypes being questions that could collide by name; three scenarios of `make_prototype.feature` and two of `edit_question_precheck.feature` with the Background that fed them. The evidence was that `prototypeexists` and `emptysandboxlanguage` have **no caller anywhere** in either plugin, so those scenarios asserted messages nothing can emit. Both strings belong on M8's removal inventory. The `and dismiss the alert` step went with them, having no surviving caller once `authorform.js` was deleted.

    **Where the runs have got to, 15 November.** 109 scenarios: **99 passing, 9 failing, 1 skipped**, from 28 when the conversion was half applied. Four runs that day, at 74, 86, 93 and 99 passing. A run is ~30 minutes and **the runner copies the code during setup, so an edit made after launching is not in it** — which cost one run that could not be interpreted either way. Two cheap checks are worth keeping to hand. Parsing every feature with the vendored `behat/gherkin` takes about a second and catches a malformed table before a run is paid for. And a field set without being overridden first can be found by reading the features, since there are 35 fields with an *Inherit* box and 5 that merge and have none: that static check is a lead generator, not an oracle, because a field already overridden *and saved* stays editable on the next page load and the text cannot show it.

    **Two product faults came out of the conversion**, which is what it is for, and both are committed with tests:

    - A non-numeric **memory limit was accepted silently**. Validation reads the resolved question, resolution casts an integer field, and `(int)` of anything unparseable is 0 — which for that field is the legal value meaning *no limit imposed*. So a typo saved as "unlimited memory" without a word. `cputimelimitsecs` escaped only because 0 is invalid for it.
    - The **author form set none of the data attributes a UI plugin reads** — `data-globalextra`, `data-prototypeextra`, `data-test0`. A gap-filler question whose `ui_source` is `test0` therefore had no gaps in the editor at all, and changing *Student answer* did nothing until the question was saved. `authorform.js` had done this and went with the form it drove; `amd/src/answerboxui.js` restores it, refreshing when a UI is attached exactly as `setUis()` did, and not tracking the fields as they are typed — CodeRunner 5 did not, so an author who changes test 0 still saves and continues editing first. Fixing it exposed three faults in the UI plugins themselves, all of which needed the switch exercised before they could show: see that commit.

        **And it introduced a fourth, reported from the test server on 16 November: every Ace pane on the author form lost its syntax colouring.** The language is not a UI parameter — it travels on the textarea as `data-lang`, and `InterfaceWrapper`'s constructor copies it into the params before calling `loadUi()`. `answerboxui.js` rebuilds the params from `data-params` alone, so its reload handed Ace no language; and because `init()` refreshes once on every load, a box whose UI the form had already asked for was rebuilt language-less the moment the page settled. Hence universal, and hence both the Ace UI and both of the Scratchpad's panes. The server side was never at fault: measured on a question whose `language` column is null, the chain resolves it and the right `data-lang` reaches the markup.

        **Fixed in the callee**, so no caller can drop it again: `loadUi()` reads `data-lang` itself. All five call sites were checked first — the constructor already passed it, the retry and `restart()` re-pass the same object, and changing the language of a *running* editor is a different operation that goes through the instance's own `setLanguage()`, which is what `multilanguagequestion.js` uses, so nothing passes a language in.

        **Resolved on 16 November by deleting the module, by the author's decision: the server decides which UI runs, and nothing else does.** The reading that settled it is his — two independent systems were fighting for the box. The server chooses the plugin from the resolved settings and renders it; `answerboxui.js` re-chose on *every* page load from the UI plugin menu, because one function did two jobs and the load-time pass could not do the first without also doing the second. They agree on an ordinary load, which is why it went unseen, and they disagree after the picker rebuilds the form — where the JavaScript won.

        It existed at all only to supply `data-test0`, the one attribute a UI reads that is not a setting: it is a row of `question_coderunner_tests`, and on this form a repeated element. The note above says the server has nothing to read it from, and that was wrong — the test cases are on the form, as `$question->options->testcases` and, after a reload, as submitted `testcode[0]`. So the server renders all three attributes now, exactly as `renderer.php` does on the attempt page, and the module is gone. What went with it was the immediate switch when an author changes the *Student answer* menu by hand, which the author accepted as rare — and then reinstated the next day, by the server route, for the reason recorded below.

        **Removing it exposed two more faults, both of which it had been masking.**

        - **Every inherited field answered for the old prototype after a change of type, not just `uiplugin`.** The cause is in core and the window for fixing it is one method wide. `question_edit_form::set_data()` flattens `extra_question_fields()` off `$question->options` onto the question and turns what it finds into the form's defaults — and those options were resolved when the question was *loaded*, against the prototype in the database. So core overwrites the correct defaults `settings_form` has just set from the newly chosen chain. Measured on a question moved from `python3_scratchpad` to `python3`: the default for `uiplugin` was `ace` after `definition()` and `scratchpad` after `set_data()`. Core calls `data_preprocessing()` between the flatten and the defaults, which is the only place a question type can intervene, so that is where `repoint_inherited_fields()` sits. A field the question **overrides** is left alone, because its value is the question's own and a change of prototype does not touch it.
        - **`data-params` described the old prototype, and this one predates the module by two commits.** `get_merged_ui_params()` reads the question back out of the database (`ac00deba`, CodeRunner 5), which was right while the question type menu reloaded over AJAX and the server recomputed the parameters. It became wrong at `1db503a4`, which made a change of prototype rebuild the form server-side. Switching an inheriting question to `python3_scratchpad` handed the scratchpad **no parameters at all** — no `wrapper_src`, no `output_display_mode`, no `escape` — until the question was saved. It was invisible while `answerboxui.js` was forcing the box back to the old UI anyway. Fixed by re-pointing the two things the merge reads from the chain, through `questiontype.php`'s public `chain_layers()`, so the `IF_SAME_UI` rule is not written twice.

        **And deleting it cost the immediate switch, which two features assert — so the UI menu reloads too, decided 17 November.** The author accepted on the 16th that changing the *Student answer* menu by hand would show nothing until the question was saved, on the understanding that nothing depended on it. His own CI run found that something did: `ace_scratchpad_compatibility` sets the menu and expects the scratchpad's *Run* and *Prefix with Answer* to appear, and `edit_table` sets it and expects *Table UI needs parameters*. Both had passed the day before. Given that, he chose to restore the behaviour by the route the rest of the form already takes: the menu gets a hidden no-submit button and `prototypereload.js`, which is already generic, presses it. No new JavaScript, and the server stays the only thing that decides.

        **The round trip neither saves nor validates**, which is what makes it safe on a part-written question: core returns early from `validate_defined_fields()` when a no-submit button was pressed, so `get_data()` yields null, the save branch is never reached, and no error messages appear. Demonstrated rather than assumed — a question's name, answer and first test case were edited, the button pressed, and all three came back as typed while the database still held the old name.

        **The button alone was not enough, and the second half is the interesting one.** After the reload the menu read `ace` and the server still attached `scratchpad` to the box, because `own_overrides()` is built from the overrides *stored in the database*: the author's unsaved choice is invisible to it until the question is saved. So `answer_box_ui_plugin()` prefers a submitted `uiplugin` over the resolved one. A submitted value is always a deliberate override, because `disabledIf` disables the menu while the field is inherited and a disabled menu submits nothing. Checked through three switches in a row — ace, table, scratchpad — with the box following each time and unsaved edits surviving each round trip.

        **Two menus now rebuild the form, so the waiting is written once.** A plain `I set the field "id_uiplugin" to ...` races the rebuild, which is the hazard the prototype-choosing step already documents: `wait_for_pending_js()` can return while the rebuild is in flight, and the next step then acts on a page being torn down, surfacing as *element not interactable* rather than as anything to do with the menu. So `select_and_await_rebuild()` is shared by both steps, and there is an `I choose the CodeRunner UI "..."` beside `I choose the CodeRunner prototype "..."`. The two features above use it; three lines between them.

        **No scenario could have caught it, and that is the more useful finding.** The suite's Ace steps set a field and read it back, which works exactly as well with no language as with the right one — a field given none falls back to `ace/mode/text`, which renders perfectly and colours nothing. So a step was added that asserts the editor's **mode**, which is what syntax colouring is, and `tests/behat/answer_box_follows_the_form.feature` with it. Its three scenarios are the author-form blind spot the test server's list exposed: that the answer box is coloured for the language the question *resolves* to, that the UI follows a change of question type, and that a test case field with content in it shows whatever its switch says. All three are now fixed, and the file is the regression cover for the lot.

        **And the test case switches no longer hide a field that is in use.** Reported alongside the rest: an author set an *Extra* field, turned the column off, and went on being graded by it. The switches govern the form rather than the data — `hidden_testcase_columns()` puts a hidden column's values back on save, deliberately — so a field turned off after it was filled in went on reaching the template with no way for its author to see it, let alone clear it. `testcase_columns()` now shows any of the four that holds something in any row, whatever its switch says, read from the stored test cases rather than the submission so that a column is not pulled out from under a part-made edit.

    **The fifth run, read: both fixes hold, and the suspend cost three results.** Build `1783274` reported the same headline as the fourth — 109 scenarios, **99 passing, 9 failing, 1 skipped** — but the composition moved, and the headline is not comparable. `make_prototype` (both scenarios) and `ace_scratchpad_compatibility` now **pass**, so those two fixes are confirmed.

    Against that, the host suspended at 22:09:41, seven minutes in, and resumed at 09:37:47 the next morning, which **voided three scenarios** rather than failing them. Two died on `Unable to execute request for an existing session: Timeout when executing request`, the Selenium request that was in flight when the machine slept: `backup_and_restore.feature:28`, which was passing before and is no regression, and `make_combinator_prototype.feature:73`, which died in a `@BeforeStep` hook and so never ran — it says nothing about the `id_answer` diagnosis below. The third, `scratchpad_ui.feature:333`, read as a new failure until its faildump was opened: the page is titled *Log in to the site*, because the Moodle session had expired over the eleven-hour sleep and the first load after resume redirected to login. **A run left going overnight is at the mercy of the suspend timer; the browser sessions do not survive it.** The elapsed times in that build's output (`695m`, `700m`) are almost entirely sleep — the real work was about twelve minutes.

    So the measured position is **four failures outstanding**, not nine: `attachments.feature` (2), `scratchpad_ui_params.feature:675` (1) and `test_combinator_grader.feature:57` (1), each confirmed from a genuine page in its faildump. The three void scenarios need a clean re-run before they can be counted either way. The remaining diagnoses:

    - `missing_prototype.feature` (2) is **discarded**, by the author's decision of 16 November, and the file is deleted rather than rewritten. The CodeRunner 5 scenarios turn on a question naming a type that does not exist, which the new architecture does not let an author reach, and the three CodeRunner 6 cases that replace it — a prototype deleted, one out of scope for the course, a chain that cannot resolve — are not acceptance-test material: they are states of the data, reached by deleting rows rather than by anything a teacher does in a browser. `prototype_health_test.php` already covers the detection of all three, in fifteen tests.

        **What goes with it is the only coverage of the two user-facing messages.** Nothing in the suite now asserts `missingprototype`, shown on the edit form, or `missingprototypewhenrunning`, shown when a broken question is attempted; and broken questions are not hypothetical, since the live site's migration left 405 of them. A walkthrough test that renders one is the right home for that, and is listed with the new work below rather than here.
    - `test_combinator_grader.feature` and `make_combinator_prototype.feature` (1 each) fail at the same step, `I set the field "id_answer"`, because the composite add-question step presses *Save changes* and there is no form left to type into. Both then expect to see a failed validation, press `<<` to adopt the actual output, and submit again. **Before rewriting them, establish what the CodeRunner 5 flow depended on**: whether that first save was expected to *fail* validation and leave the form standing, which is the only reading under which the original steps make sense. If it was, a step that fills the form without submitting is the fix, and it serves both.
    - `attachments.feature` (2) **was reporting a real fault, found 17 November: every attachment question written under CodeRunner 6 rejected every attachment.** `maxfilesize` resolved to **0**, and `question.php` refuses any file larger than it — while `renderer.php` passes the same number to the file picker as a Moodle `maxbytes`, where 0 means *the site limit*, so the student is invited to attach the file and then told it is oversized.

        The value was never an author's: CodeRunner 5 offered a menu of six sizes from `attachment_filesize_max()`, 1 kB to 100 MB, and **its form defaulted to 10240**, so every question it saved carried a real limit even when the author never touched the field. 0 is not one of the six. CodeRunner 6 made the field a plain integer defaulting to 0, which is the column default and nothing more. It is a `field_type::CHOICE` now, with the same six sizes and the same 10240 default.

        **No existing question was affected, which is why it went unnoticed.** Measured on the development site: of the 24 questions with attachments enabled, 21 pin their own `maxfilesize` as an override — precisely because CodeRunner 5 always stored a real value and the chain said 0, so the two differed and the migration pinned it — and the other 3 are unconverted. None inherits. Only questions *written under CodeRunner 6* were broken.

        **The 0 lived in `Site defaults`, not in the built-ins.** All 19 built-ins carried `<maxfilesize>0</maxfilesize>`, but `prune_redundant()` dropped it as redundant against the root, which pinned the same 0. So the root is the fix, and `ensure_site_defaults()` needs no change: it builds its values from the registry defaults, so a fresh install now gets 10240. The built-ins' zeros still had to come out of `db/builtin_PROTOTYPES.xml`, because once the root stops saying 0 they would no longer be redundant and would start pinning it themselves.

        **A removal in that file is invisible to the installer**, which is worth knowing for the next release that wants to un-set something: `install_builtins()` reported all 19 *unchanged* after the elements were deleted, because it compares the keys the XML has and an absent key leaves the stored override alone. The development site's root was therefore repaired by saving a new version of it, which is what an administrator would do in the editor. By the author's decision no upgrade step was written for it: the only CodeRunner 6 sites are the development and test servers.

        **The feature's own final assertion was masking this.** The Background ended `Then I should see "Question bank"`, which the *edit* page satisfies, because those words are in its navbar. So the Background passed while the save was still failing, and the first honest failure came a scenario later as a missing table row. It asserts the row now.

        **And a registry invariant now holds the class of fault**, rather than this one instance: every `field_type::CHOICE` field must default to one of the values it offers. A default outside the menu cannot be chosen and cannot be restored once changed.
    - `scratchpad_ui_params.feature` (1), *Create a wrapper with student code in single double-quote strings*, asserts `hi123` and does not see it. Not yet diagnosed, and **now worth leaving until a clean Behat run**: the scenario sets `id_uiplugin` in a field table, which since 17 November rebuilds the form, so a race may be sitting on top of whatever its original fault is.

    - **The UI menu's reload reaches 52 steps across eight features**, which is the outstanding risk from it. `scratchpad_ui_params` has 26 of them, `scratchpad_ui` 17, `set_uiplugin` 3, `check_python_template_params` 2, and `make_prototype`, `make_combinator_prototype`, `html_ui` and `answer_different_from_last_checked` one each. The two the author's run caught were converted to `I choose the CodeRunner UI`, which waits; most of the rest are inside multi-field `I set the following fields to these values` tables and cannot use that step at all. Some will be fine, because the Ace steps already spin for a rebuilt editor, and `gapfiller_ui` has already been seen failing at exactly such a table. Which of the rest race is not knowable statically, so the next run decides it rather than a blind rewrite of all 52.

    - **A Behat step may not name `qtype_coderunner_edit_form`.** The class is not autoloaded, and a step that referred to it died with *Class "qtype_coderunner_edit_form" not found* — the third appearance in one day of the trap that also stops `question_form_test.php` and `graphui_save_test.php` being run on their own, both of which now require the form and its base class explicitly. The UI menu's field name therefore lives on `qtype_coderunner\v6\settings_form`, which is autoloaded and is what renders the menu on both forms.

    - **`attachments.feature` is fixed, and so is the combinator pair.** The first by the `maxfilesize` work recorded under M7's increment 6 above; the second by putting the sample answer into the add-question table, since the save is deliberately meant to fail validation and needs an answer present to validate. One cause, two scenarios: `test_combinator_grader` and `make_combinator_prototype`.

    Two journeys are still missing on the same reading that produced `make_prototype`'s second scenario: that a CodeRunner 5 question behaves exactly as before, and that an author is told what a prototype change will break before making it. Both are in the plan below.

    **What is covered nowhere at all: the prototype manager.** The conversion above is of the CodeRunner 5 suite, so it reaches only what CodeRunner 5 had. `local_coderunner_manager` has twelve PHPUnit test files and **no feature file**, and none of its four pages — the library, the editor, the question list and the usage report — has ever been opened by a browser test. The plan agreed with the author on 16 November, in the order its value falls:

    The rule it is ordered by: a browser test earns its place where the behaviour **crosses pages, JavaScript or a student attempt**. Where a repository rule is already pinned by PHPUnit, a feature file mostly re-asserts it, so the point is the journey and not the rule. And a Background sets up by **doing what an author would do** — clicking through the editor twice to make a second version, rather than reaching for a generator shortcut — because what the test is for is the author's path. The generator stays for what is merely scenery: `the following "qtype_coderunner > prototypes" exist` takes a `parent`, so a chain costs two table rows.

    1. **`prototype_versions.feature`** — *I must be able to change a prototype without disturbing live questions.* Save as draft, and a question still grades on the published version; publish, and the same question takes up the change; discard, and the published version is untouched; the waiting-draft banner names how many questions publishing would change, which is the *told what a change will break* journey above; a diff between two versions; a restore recorded as a new version. `draft_test.php` pins the repository, but *invisible until published* is a claim about two pages and an attempt.
    2. **`prototype_inheritance.feature`** — create a child through the manager's own action, override one field, and a question on the child inherits the rest; edit the parent and the child's question changes; the *Resolved* view names the layer each value came from. `make_prototype`'s second scenario comes at this from the question form; this comes from the manager and walks two levels.
    3. ~~**`prototype_dependants.feature`**~~ — **not to be written: `prototype_usage_report.feature` covers it.** Its three live claims are each asserted there already -- following a prototype from the library to its question list and on into one course's questions, the `usagenodependants` message for a prototype nothing uses, and child prototypes appearing in the report beside questions. The fourth, "the questions of that type with the fields each overrides", describes a column `questions.php` does not have: the list names the question, its bank, and whether it depends directly or through a child. So there is nothing left for a separate feature to test. Not the per-course visibility rule either, which `usage_report_test.php` already pins in seven tests including the lumped rest.
    4. **`prototype_library.feature`** — sanity checks on the library page itself: a newly created prototype appears in the right place, indented under its parent, with the right course, version number, question count and summary. Cheap, and it is the page an author meets first.
    5. **`prototype_promotion.feature`** — *Make prototype from this question*, built as `prototype_promotion`, and *use a prototype from another course*, the picker's two-step no-submit path. Both are M7 increment 5 work with unit tests and no browser coverage, and the second is the one place the picker runs a capability check against a course the author is not in.

    Then, in falling order and all of them author-facing gates reachable only by clicking: **`prototype_builtin_split.feature`** (editing a built-in splits it, the stock copy keeps the uuid so later releases still update it, and the edited one becomes its child — the mechanism that keeps releases upgradable, and reachable only by editing); **`prototype_naming.feature`** (`nameinuseatsite`, `nameinuseincourse`, `nameinuse`, and two courses may share a name); **`prototype_deletion.feature`** — **written, 16 November**, with the deletion UI it needed (see M6's addendum): the delete and the cancel journeys, the refusal when children derive from it, and the refusal when a question depends on it, which is the guard that stops a question being orphaned. The decision rule itself stays in `prototype_repository_test.php`; the feature covers the journey; and **`prototype_support_files.feature`** (a file reaches a question on the prototype, a new version that leaves it alone still serves it, and `supportfilesinheritednote` shows on a child).

    **Not to be written yet**, because the code is not there and the files would sit red: bulk-test-before-publish, the push to attempts in progress, and anything resting on attempt version pinning — M6 says the push is not built and decision 11 does not pin attempts.

    **And one gap that is not Behat's.** Discarding `missing_prototype.feature` left nothing asserting `missingprototype` or `missingprototypewhenrunning`, the two messages a broken question shows. That belongs in a walkthrough test, which renders a question without a browser, rather than in an acceptance test — 405 questions on the development site are in exactly that state.

    **Held back, by the author's decision on 22 November 2026.** It is not to be
    written yet: a broken question is not a state CodeRunner 6 produces in normal
    use, so an acceptance test for one would assert against a situation the design
    is meant to prevent. Wanted later if issues arise, not mainstreamed now.

    The premise is the design's, and the design holds it. Under *Export and import*,
    a prototype that cannot be matched by identifier or by name, and for which the
    file carries no definition, means that "the import reports the missing prototype
    as an error", and with Moodle's default *Stop on error* the import stops before
    anything is saved, so no broken questions are created. The `uuid` column that makes
    identifier matching possible already exists, with built-ins given deterministic
    uuids from a fixed namespace, so this is implementation against a settled design
    rather than an open question.

    What is **not** yet implemented is that path: `set_prototype_reference()` knows
    only the legacy shape, importing a question with a null `prototypeid` and queuing
    the prototype sweep. That is right for legacy XML, and its docblock says why
    refusing there is not viable — a course's CodeRunner 5 XML carries prototype
    questions and the questions built on them in no dependable order, so the
    dependant cannot be rejected on arrival. The V6-format refusal is M5's.

    So until M5 lands, a question imported from a legacy file whose prototype never
    appears does stay broken. That is a migration-shaped situation, which is what the
    decision above assumes, so it does not argue for the test.

    **The six features that needed a restart rather than a repair**, by the author's decision on 14 November, were each to be written from the goal its own narrative states rather than from its CodeRunner 5 steps. `make_prototype` is the pattern: *I must be able to create new question types*, with scenarios that the prototype can be used and then subsequently edited. That second scenario is a journey **nothing in the suite has ever tested** — no feature file so much as mentions inheritance, and every prototype-touching feature has the shape *make a prototype, make a question on it, attempt it*, never *change a prototype, watch an existing question change*. It is the whole point of the chain.

    Of the six: `make_prototype` and `make_combinator_prototype` have been **rewritten** around the prototype editor, `twigprefix` and `test_combinator_grader` now take their prototype from the **generator**, and one of `scratchpad_ui_params`'s twenty-six scenarios needed only its two CodeRunner 5 rows dropped, since `prototypeextra` is an ordinary inheritable field now and the scenario already overrides it. `missing_prototype` has been discarded rather than rewritten, for the reasons recorded above.

**One correction to the notes, found in building the inventory.** The notes say template debugging "is a per-session author option, not a stored setting, so it probably stays outside the registry". It is neither per-session nor outside the registry: the control labelled *Template debugging* is `showsource`, a column of `question_coderunner_options` and an instance field of the registry since M1. Nothing has to be done about it, which is the useful half of the finding; the notes are corrected so that nobody builds the per-session option it describes.

**`badquestionload` is dead in CodeRunner 5.** The form adds it as a hidden field and sets its type, nothing on the server ever gives it a value, and the only JavaScript that touches it hides it (`amd/src/authorform.js:593`). So the message it was to carry has never been shown to anyone, and it is recorded as a removal rather than as something to reproduce.

### M8. Site defaults and tidying

The `before_course_deleted` handler; the cleanup script for legacy prototype questions; the prune script for prototype history. Documentation.

**Where this stands as at 30 November. Both scripts are built; what is left of M8 is the
documentation.** The course-deletion handler was built on 28 November -- as a `course_deleted`
event observer rather than the `before_course_deleted` hook, for the reason in section 1.5 -- and
the removal inventory below is done apart from two rows that belong to phase 4.

**The prune script** is `local/coderunner_manager/prunehistory.php`, with `prunable_versions()`,
`prune_history()` and `prune_all_histories()` on the repository. It lives in the manager because
the history it trims is the manager's table, and is reached from the question type's management
page, which is where an administrator looks for maintenance.

*What is still in use turned out to be a two-item list*, which is what makes the script simple:
the current version and the draft. Decision 11 defers pinning attempts to prototype versions past
6.0, so nothing else refers to a version row -- **checked rather than assumed**, since the whole
safety of pruning rests on it: nothing in either plugin reads or writes the `_prototypeversions`
variable pinning would have used. The design's phrase "plus any that are still in use" therefore
costs two lookups rather than a scan of `question_attempt_step_data`, which the table at the end
of decision 11 already predicted.

*Version numbers are not renumbered* and the gaps are left showing: they are what a commit message
refers to and what an author will have written down. One consequence worth knowing is that the
history describes each version against the one before it, so after a prune a survivor is described
against its surviving predecessor -- a larger change than it was, and the only one the history can
still account for.

*The site-wide loop is in the repository rather than in the page*, which is a testing decision
with a general lesson: a page whose destructive half can only be exercised by trimming every real
history on an installation is a page that goes untested. `prune_all_histories()` is unit-tested;
the page is a thin shell over it. Verified against the development site read-only -- with 10 kept
it offered nothing, with 3 it offered 23 versions across 7 prototypes -- and deliberately *not*
confirmed there, because that would have thrown away real history.

**The cleanup script** is `question/type/coderunner/scripts/cleanuplegacyprototypes.php`, with the
analysis in `classes/v6/legacy_prototype_cleanup.php`. It is the last caller of
`prototype_contexts()`, and it uses it exactly as the old resolver did -- the contexts a question
would search for its prototype by name are the places where deleting a prototype question could
hurt it.

*A prototype question may go only if both halves say so.* **Converted**: the manager must hold a
prototype of that name at the question's scope, where scope is `prototype_installer::scope_of()`'s
rule, the course of the bank's context or the site for the front page's. **Not still needed**: no
question with a null `prototypeid` may reach it by name, counted by expanding
`prototype_contexts()` for each such question. Both are counted rather than merely tested, because
an administrator deciding whether to run it wants to see why a row is held back.

*Measured against the development site*, which is what gives the rules their shape: 120 prototype
questions across 510 versions, of which 116 were deletable and **four held back as not converted**
-- `TwaddleToo` and `twaddle_too`, with no prototype of that name in the manager at all. That is
the ordinary case rather than an edge one: the snapshot runs on upgrade and is create-only, so a
prototype question written since the last upgrade has not been converted yet, and deleting it
would lose the only copy of its definition. The page says so and names the remedy.

*Deletion goes through `question_delete_question()`*, which refuses to delete a question an
activity still uses and hides that version instead. A prototype question is never attempted, so
that should not arise -- but one dragged into a quiz by mistake is exactly what a real site has,
and the outcome is then reported as hidden rather than counted as a deletion.

**The removal inventory.** The CodeRunner 5 prototype machinery comes out in pieces, as each piece's last caller goes, which risks a remnant surviving because no single milestone owns it. So it is listed here, and M8 is not done while anything on the list is still present.

**Done, 12 November: the dead author-form JavaScript.** `amd/src/authorform.js` and its built copies, and `ajax.php`, which was reached from nothing else. 850 lines, and with them eight language strings that belonged to machinery design section 7 removes: the *Customise* confirmations, the question-type menu's AJAX reload, and the prototype load failures. **Seven strings were deliberately kept** — `uiparamname`, `uiparamdesc`, `uiparamdefault`, `showdetails`, `hidedetails`, `nouiparameters`, `unknownuiplugin` — because they are the column spec for the UI-parameter description table, which the new form does not render and which belongs with the rest of the JavaScript work in increment 6. **No longer orphaned, as of 22 November 2026**, except one. `settings_form::ui_parameter_documentation()` renders the table beside `uiparameters`, so all of them have a caller again apart from `hidedetails`: the table is collapsed with a `details` element, which labels itself once and lets the browser do the toggling, so there is no second label to swap in. `hidedetails` joins the removal inventory below. The eighth string of the set, `uiparametertablehead`, also survived and is the sentence above the table. `badquestionload` needed nothing: the new form never adds it, and the control inventory already records it as removed.

**Done, 13 November: `get_all_prototypes()`, with `scripts/prototypeusage.php`, its management card and four language strings.** See the status section for what the course-wide usage view cost and where it would go if it is wanted back.

**And the no-chain fallbacks moved rather than went.** Production no longer reaches them — every loaded question has a chain, by `record_own_chain_only()`, and the form resolves through `resolve_settings_in_place()` — but `tests/helper.php` still builds CodeRunner 5-shaped questions from the prototype questions `update_question_types()` installs, and converting it needs the manager to hold those prototypes. That is the same change as that row of the table, so the two are listed together.

**What is left of M7's share needs decisions, not deletions**, which is why it was separated. `get_prototype()` still has three callers after `ajax.php`: the prototype-name uniqueness check in `clean_question_form()`, still reachable through import and question duplication, so something must decide whether anything replaces it; `export_to_xml()`, which is **M5's**; and the no-chain fallback in `question.php`. `$options->customise` is set in `resolve_inherited_fields()`, read in `clean_question_form()` and declared on the question object, so it unpicks rather than deletes. And `clean_question_form()` itself is still called from `save_question()` and from form validation, so its CodeRunner 5 field-nulling cannot go with the form.

**A correction to this milestone's own claim.** It says the no-chain fallbacks in `question.php` "are now unreachable" because the form resolves through `resolve_settings_in_place()`. Too strong: that does set `chainlayers`, but `resolve_inherited_fields()` returns early with `chainlayers` left null when `prototypeid` is empty, which is every legacy prototype question and every broken question. The comment at `question.php`'s `evaluate_question_for_display()` is correspondingly half-stale. The fallbacks still go, but something has to answer for those two cases first.

**And that correction is itself spent, as of 13 November** -- noticed on 28 November, while reading this list for what to do next, which is the whole reason it is worth saying. `resolve_inherited_fields()` no longer returns early: it calls `record_own_chain_only($options)` for an empty `prototypeid`, which is what the *no question is loaded without a chain* entry in the status section was. So both cases this paragraph said something had to answer for are answered, and **nothing but `tests/helper.php` reaches the fallbacks**. The table's row already says so; this paragraph made the job look larger than it is.

**`update_question_types()` is cheaper to remove than it looks.** Its call in `xmldb_qtype_coderunner_upgrade()` is a single unguarded line at the end, outside every savepoint block, so it runs on every upgrade and there is no historical step to preserve.

**Counted again on 28 November, because "its only call" was wrong, and the extra callers are the ones that decide the job's shape.** There are five, not one. `db/upgrade.php:500` as described; **`db/install.php`**, so a *fresh* site gets its built-ins from here as well -- removing it makes the manager's installer the only source on a new install as well as an upgraded one, which is the intent but is a second code path to check; `classes/task/qtype_coderunner_setup_question_prototypes.php`, which calls `update_question_types_internal()`; and **`tests/test.php` and `tests/walkthrough_testbase.php`**, each of which calls `update_question_types_with_qbank()` or `update_question_types_legacy()` directly in `setUp()`, behind a `static $prototypesinstalled` flag. So the test-side conversion is three files rather than `tests/helper.php` alone, and those two base classes are what every walkthrough and sandbox test inherits. Removing it takes `db/upgradelib.php` (473 lines) and the `qtype_coderunner_setup_question_prototypes` task (39) with it — about 510 lines, and it leaves the manager's own installer as the only source of built-ins, which M2 already made it.

**`db/builtin_PROTOTYPES.xml` is not part of that, and this entry said it was.** The manager's installer *reads that very file* — `prototype_installer::read_builtin_definitions()`, `$CFG->dirroot . '/question/type/coderunner/db/builtin_PROTOTYPES.xml'` — so it is the definition of the built-ins rather than a leftover of the importer, and deleting it would break the only remaining way they are created. The 1,556 lines stay and the earlier figure of "about 2,100" was wrong by three times. What *does* become free is its **format**: nothing will need it to be a Moodle XML question export once `update_question_types()` has gone, which is the point M9 makes about open question 24. It is the largest behavioural change on the list and wants an install-and-upgrade check, which is why it was not bundled with the deletions above.

**Done, 28 November: `update_question_types()` is gone, and the test helpers build their
questions on prototypes in the manager.** The two halves were one job, as this list said: the
helpers were the last thing that needed the CodeRunner 5 prototype *questions*, and nothing else
created them. What came out is `db/upgradelib.php` (473 lines), the
`qtype_coderunner_setup_question_prototypes` task (39), both call sites, and a stray
`require_once` of `upgradelib.php` in `scripts/deleteoldquestionversions.php` that used nothing
from it. `db/builtin_PROTOTYPES.xml` stays, for the reason recorded above.

**How a helper question resolves now.** `tests/helper.php::get_options()` used to find the
prototype question of the right `coderunnertype` and copy its inherited fields across with
`set_inherited_fields()`. It now points the question at the manager prototype of that name, builds
an overrides document with `legacy_converter::question_overrides()`, and calls
`resolve_settings_in_place()` -- the authoring form's own way in, and the same resolution
`get_question_options()` does. The converter is exactly the right tool: a question as the factory
builds it *is* a CodeRunner 5 row, where a null or empty column means "inherit", so turning one
into a chain reference and a document is the migration's job rather than a new rule. The two test
base classes install the built-ins with `prototype_installer::install_builtins()` in place of
`update_question_types_with_qbank()`.

**Four things the conversion turned up, each of which cost a run to find.**

- **`(array) $question` yields none of a question's settings.** `qtype_coderunner_question` keeps
  them in a *private* array reached through `__get()`, so the cast returns the mangled container
  and nothing else. The converter then saw every column as absent and pinned every pinned field to
  null -- loudly for the NOT NULL columns and silently for the rest, which is the worse half. The
  columns are built field by field from `extra_question_fields()` instead.
- **The factory omitted three NOT NULL columns**: `answerboxlines`, `answerboxcolumns` and
  `validateonsave`. They cost nothing while a prototype question supplied the values, because the
  fields CodeRunner 5 read directly were never resolved at all. A question that resolves through a
  chain pins them, and pinning a column the table forbids to be null fails on the first save. They
  are set to the registry defaults, which is what a question saved through the form carries.
- **The helper's questions were finding their context through the prototype question.**
  `get_options()` set `questionid` to the prototype *question's* id, so anything asking this
  question for its context -- `get_correct_answer()`, the support-file lookup -- was given the
  prototype's. With no prototype question there is no id to borrow, and the whole walkthrough
  family failed on a `question_categories` join. The factory now sets `contextid`, which is what a
  real question has.
- **`$prototypesinstalled` was never set to true.** The static flag that guarded the install in
  both base classes read as an optimisation and was not one -- `resetAfterTest` rolls the database
  back, so there is nothing for it to remember. Removed rather than fixed.

**`update_question_types()` was also what created the system question bank**, through
`moodle5_top_category()`, and that was load-bearing for something else entirely:
`prototype_contexts()` only ever *read* the bank and raised *no system-level question bank found*
when there was none. So removing the installer broke the **prototype health report** on any site
that had never had such a bank -- which is every site in a test run. A missing bank is now one
fewer context to search rather than an error, which is what it means: a site with no system bank
has no site-wide prototype questions. The throw was defensible only while this plugin guaranteed
the bank existed.

**M7's reserved decision, forced and taken: the prototype-name uniqueness check asks the
manager.** `clean_question_form()` suffixes a new prototype question whose `coderunnertype` is
already taken, and it asked `get_prototype()` -- the CodeRunner 5 lookup. Nothing creates
prototype questions any more, so that lookup could only answer "free", and on the way it could
raise the coding exception above. It now asks `resolve_prototype_id()`, so the name is checked
against the prototypes, which is where a type name's uniqueness is enforced. What the suffix still
buys is the installer's conversion: a prototype question arriving by import becomes a prototype
when the installer next runs, and one whose name is taken would be suffixed then instead. Doing it
at save time keeps the name the author sees and the name the prototype ends up with the same.

**The fallbacks are gone**, four of them plus what they were for:
`evaluate_question_for_display()`'s chain check, `parameter_layers()`'s two-layer reconstruction,
`get_files()`'s prototype-object branch, `evaluate_merged_ui_parameters()`'s,
`qtype_coderunner_question::get_prototype()` and the `$prototype` property itself. With nothing
left reading it, the three `$question->prototype = null` assignments in `questiontype.php` went
too, and `resolve_inherited_fields()` lost the `$question` argument it kept only to make them --
so there is now one parameter and one object. The `/prototype` identity-hash exclusion and the
restorer's `unset($questiondata->prototype)` went with them: with the property never set, both
were excluding something no side of the comparison has.

**One row of this table was wrong, and the code stays.**
`blank_inherited_fields_from_prototype_question()` was listed as going with this change, on the
grounds that a helper question was the only thing that reached it. The condition it actually
serves is *a question whose `overrides` column is null*, and on a real site that means one the
migration task has not swept yet -- the window between an upgrade finishing and cron running the
task, which the migrator's own `overrides IS NULL` selection exists for. The prototype questions
it compares against are still in the bank throughout that window, because the upgrade does not
delete them. So it is still the right answer for the only question that reaches it, and it goes in
phase 4 with the legacy columns instead. What did change is that it can no longer fail, the throw
above having gone.

**Three test files needed more than the base classes.** `prototype_test.php`'s fixture is a
manager prototype now, made through the plugin's own generator with `python3` as its parent, and
its support file written to the prototype *version*'s file area rather than to
`qtype_coderunner/datafile`; `test_export()`'s expected XML gains the CodeRunner 6 chain, with the
prototype's generated uuid replaced by a token and its *parent's* left alone, a built-in's being
derived from its canonical name. `graphui_save_test.php` created its own prototype named `python3`,
which is a name clash now that the base class installs the built-ins, so it uses the built-in.
And `prototype_health_test.php` assumed an **empty** manager -- its own docblock said every test
in it relied on that -- which the base class's install destroys, since the built-ins' root is Site
defaults and that is what `prototype_health::mode()` reads. Its nine legacy-mode tests now empty
the manager explicitly, after their fixtures are built and before the report is asked, which is
the one order that gives both. Three of them were failing; the other six were passing in manager
mode for reasons that had nothing to do with what they assert, which is the vacuous pass this
class has its own test to guard against.

**And an upgrade step, because a queued task outlives its class.** The adhoc task was queued on
every upgrade that cron had not yet cleared -- nineteen of them on a development site, the oldest
seven months old -- and a queued copy whose class no longer exists fails on each cron run. The
step deletes any that are still there.

**The one consequence that does not show in the diff: a resolved question's collected fields are a
snapshot.** `chainlayers` records what each layer contributes to the template parameters, the UI
parameters and the UI plugin, and `parameter_layers()` now reads only that -- so a test that
assigns `templateparams` *after* making its question is silently ignored, where before the fallback
read the field live. Both randomisation walkthroughs failed on it, which is the good case: they
assert on the expanded output. `qtype_coderunner_test_helper::reresolve()` rebuilds the document
and the chain from the question's current columns, which is what the authoring form does through
`resolve_settings_in_place()` when a field changes. Nothing else is affected: every setting that is
not collected is still read live, so assigning to it after the fact works as it did. Worth knowing
before writing another test that mutates a question in place.

**The suite is not measurably slower, and an earlier version of this paragraph said it was three
times slower.** That claim was never measured: it was inferred from watching the progress dots
during the conversion, when the base classes were installing the CodeRunner 5 prototype *questions*
**and** the manager's built-ins, which is a state that existed only mid-change. Timed properly, on
this machine:

| Run | Tests | Time |
| --- | --- | --- |
| Before the conversion | 462 | 5:22 |
| After, first green run | 462 | 5:08 |
| After, with the pylint tests gone | 459 | 6:16 |

The spread between runs is larger than any difference the conversion made, which is unsurprising:
much of the suite waits on Jobe over the network. `install_builtins()` in each `setUp()` is nineteen
prototypes and about forty rows, and it does not show.

For scale, since both halves have to run for a full test: the manager's suite is **0:40**, so
PHPUnit is under seven minutes all told, and Behat is the expensive half -- the CI runner's build
`749129` took **27 minutes** of wall clock over three parallel processes, about 51 minutes of work,
for 116 scenarios.

The wrong figure mattered, because it was the premise of a proposal to install the built-ins from
`local_coderunner_manager`'s `db/install.php` so that they would land in the base dataset. That
proposal was dropped on its own merits -- see below -- but it should never have been raised, because
the cost it was trading against did not exist. Measure before trading a live-site risk against a
development inconvenience.

**And the proposal was unsafe as well as unnecessary**, which is worth recording so that it is not
raised a third time. Putting `install_builtins()` in `db/install.php` runs it *after* the version
savepoint (section 3.6), so a failure there is never retried -- and the mitigation offered for that,
"the queued task is the retry", does not hold: a failed install step leaves the upgrade pending, and
`\core\cron::run_main_process()` exits immediately while `moodle_needs_upgrading()`
(`lib/classes/cron.php:70`), so cron cannot run the task. The site would be left with the plugin
recorded at its version, no prototypes, a pending upgrade and no cron at all. Two smaller reasons
point the same way: `purge_all_caches()` runs at the *end* of `upgrade_plugins()`, and
`install_builtins()` **stores** text it reads through `get_string()` -- each built-in's
documentation, and Site defaults' name and summary from a language file whose plugin is installing
in that very run -- written once and never revisited; and M4a's exercised upgrade reports the
built-ins as part of one cron operation, which would start reporting "0 created" on every upgraded
site.

| To remove | Last caller goes in |
| --- | --- |
| `qtype_coderunner::get_prototype()` | ~~the form and `ajax.php` in M7~~, ~~`export_to_xml()` in M5~~ — both done; what is left is `blank_inherited_fields_from_prototype_question()`, which serves an unswept question and goes in phase 4 with the legacy columns, and the verifier, also phase 4 |
| ~~`qtype_coderunner::get_all_prototypes()`~~ | **done, 13 November**: the form's type menu went with the form, and `scripts/prototypeusage.php` with it |
| `qtype_coderunner::prototype_contexts()` | **not** with `get_prototype()`: the health report's prototype-question checks run in both modes and need it, so its last caller is M8's cleanup script. The earlier reason — "the health report, which is 5.x code" — lapsed when the author decided against backporting on 12 November |
| `qtype_coderunner::set_inherited_fields()` | already off the run-time path; **the test helpers stopped calling it on 28 November**, so the form in M7 and the verifier in phase 4 are what is left |
| ~~`qtype_coderunner_question::get_prototype()` and `$this->prototype`~~ | **done, 28 November**, with the four no-chain fallbacks, the three `$question->prototype = null` assignments and `resolve_inherited_fields()`'s second argument |
| `$options->customise` | computed only for the CodeRunner 5 form's panel; M7 |
| ~~`/prototype` identity-hash exclusion, and the restorer's `unset($questiondata->prototype)`~~ | **done, 28 November**: with the property never set, neither side of the comparison has the field |
| ~~`update_question_types()` and `qtype_coderunner_setup_question_prototypes`~~ | **done, 28 November**, with the test helpers converted in the same change, as this row said |
| `legacy_converter`, `migration_verifier`, the legacy columns of `field_registry::legacy_columns()` | phase 4, with the migration itself |

### M9. Revisit the built-in prototypes

Numbered M9 because that is the next free number; the suggestion called it M10.

The built-ins have not been meaningfully revised in about a decade, and CodeRunner 6 changes what they ought to be. Three things to do, of which only the first is small.

**They have no one-line summaries.** All 19 carry documentation, inherited from the question text of the prototype questions they were converted from, and **not one has a summary**. The summary is what the picker shows beside a prototype and what the library lists in its last column, so without it both are bare names and an author choosing between `python3_scratchpad` and `python3_scratchpad_w_files` has nothing to go on. Writing nineteen sentences is a morning's work, and it is content only the maintainer can write.

**The set itself wants rethinking, and will grow.** Much of what template parameters do today should become separate prototypes: writing a function and writing a program as two question types rather than one type with an `isfunction` parameter, matplotlib variants of their own, and so on. That is what cheap child prototypes are for, and it is why the picker was specified around *Used in this course* rather than around a list short enough to read (design section 7). Expect the library to end up two or three times its present size.

**Parameter definitions become worth having at the same time.** Design section 6 defers them to 6.x: a prototype declaring its template parameters by name, type and default, so the question form can offer labelled controls instead of a JSON box. A pass over the built-ins is the natural moment, because deciding which parameters survive the split into separate prototypes is the same exercise as deciding which deserve a declared definition.

This also settles open question 24, the format built-ins are defined in: a pass that rewrites them has to decide what it is rewriting them into, and by then M7 will have removed the CodeRunner 5 importer that is the only reason `db/builtin_PROTOTYPES.xml` is a question export.

**Not a blocker for 6.0, and deferred past it.** Every built-in works; they are simply
undescribed and shaped by a model that no longer applies.

**Decided on 30 November: the built-ins are not revised for the first 6.0 release.** The author
wants to watch how he and others actually use prototype inheritance before reshaping the set
around it -- which is the right way round, since the case for splitting a template-parameter
variant into its own prototype is a claim about how authors will choose between them, and nobody
has yet chosen between any. So the summaries were tweaked and left at that, and the other two
parts of this milestone wait for evidence.

That leaves open question 24 -- the format the built-ins are defined in -- already half answered:
`db/builtin_PROTOTYPES.xml` was rewritten as a prototype export on 29 November and installs
identically (see piece 6 of the library strand). The warning against changing that format twice
therefore applies to whatever pass eventually does the reshaping, not to this release.

### M10. Help text and documentation, after 6.0

Two jobs left over from the help-string pass of 1--4 December, both deferred deliberately and
neither a blocker for 6.0. The pass itself is done: every control the form draws now has its own
help string rather than borrowing the help of the CodeRunner 5 group it used to sit in, and the
group strings -- `markinggroup`, `gradingcontrols`, `sandboxcontrols`, `languages`,
`allowedfilenames`, `answerbox_group`, `uiparametergroup` and their `_help` partners -- are gone.

**The inherited help text is verbose, and wants cutting back.** The Grading section's strings were
rewritten in the pass; most of the rest were merely split off their old group and trimmed to the one
control they now sit beside, which leaves CodeRunner 5's length and register intact. The clearest
case is `templateparamslang_help`, which is the one string deliberately left shared: it is the help
of the *Preprocessor* menu **and** of *Evaluate per student*, because Moodle allows one help button
per form group and `templateparamsevalpertry` is a `perlayerwith` component of `templateparams`
rather than a field the form draws on its own. A per-control string for it exists nowhere, and
writing one would change nothing on screen; the text to trim is the shared one, which is eight
paragraphs where three would do. `resultcolumns_help` and `hoisttemplateparams_help` are the next
two.

**The help links resolve to a version of the documentation -- mike, built on 4 December, with one
step left that only `master` can take.** CodeRunner 5 and 6 will both be in use for at least a
couple of years, so the documentation is published as two versions, each line deploying its own:
`master` serves `/5.x/` and `Version6` serves `/6.x/`, with a version selector between them. The
series rather than the release is the version name, so that a link in a help string survives a
point release. The four documentation links in `lang/en/qtype_coderunner.php` now point at
`/6.x/`, which retires the stopgap in `student_answer_ui_help` that pointed at `docs/index.md`
on the `Version6` branch of GitHub.

Three things settled it, all the author's on 4 December. The look of the published site may
change, so the theme moves from `readthedocs` to `material`, which is what the workflow had been
installing all along and what mike's version selector is built for. There is no separate
`docs/v6/index.md` to reconcile: `docs/index.md` is already the 6.0 documentation on this branch
and the 5.x documentation on `master`, so the per-branch split the author wanted already held, and
the five documentation commits of 2 December are what made it so. And `docs/v6` keeps its contents
but stops contributing: `mkdocs.yml` gains `exclude_docs: v6/`, because with no `nav:` mkdocs
builds every file under `docs/` and generates the navigation from the file tree, so the design
document, the implementation notes, this file and the mockups were all public pages with the home
page's *Next* button pointing at this one. Verified by building: they are gone from the site and
the three anchors the help strings need are present.

**`Version6` is deliberately not yet a trigger of the workflow, and this is the step left.** Mike
owns the whole layout of `gh-pages`, and the published site is still the flat unversioned build, so
the first mike deploy has to be the one that establishes 5.x as the default version -- and only
`master` can make it, because mike publishes the checkout it runs in. A deploy from `Version6`
first would replace the live CodeRunner 5 site with a `/6.x/` directory and no default. So: give
`master` the same `docs.yml` and `mkdocs.yml` and push it, which puts `/5.x/` up and points the
root at it; check `coderunner.org.nz` still serves the 5.x documentation; then add `Version6` to
the branches in `docs.yml`. **`coderunner.org.nz` is a demo site rather than the documentation
host**, which is `trampgeek.github.io/moodle-qtype_coderunner/` -- but it carries the link most
people follow to reach the documentation at all, so what that link lands on after the root is
redirected is the check that matters, and it is a check on the demo site's link rather than on
anything mike publishes. Note it is a University of Canterbury server and is down over the
Christmas--New Year break, so the check waits until it is back. The ordering is recorded in the workflow's own comments as well, since
that is where someone will be standing when it matters.

**One thing to check when the root is first redirected.** The CodeRunner 5 plugin in the wild has
help strings linking to the bare site root with a fragment, as `.../moodle-qtype_coderunner/#grading-with-templates`.
Mike puts a redirect at the root, and whether it carries the fragment through to `/5.x/` decides
whether those links still land on their heading or merely on the top of the page. Worth loading
one after the 5.x deploy.

**Done, 28 December 2026, and the fragment survives.** `master` took the two files and the deploy
ran green; `/5.x/` is up on mkdocs-material 9.8.3 serving 5.10.6, `versions.json` lists `5.x`, and
the root is mike's redirect. That redirect is
`window.location.replace("5.x/" + window.location.search + window.location.hash)`, so a fragment
*is* carried through and the in-the-wild links land on their heading — but only with JavaScript:
the `<noscript>` fallback is a bare `<meta http-equiv="refresh" content="1; url=5.x/">` that drops
it. `Version6` was then added to the workflow's branches.

**Two things the plan did not anticipate.** The Google Search Console verification file, which
lives in `docs/` and so was published at the site root, **survived** the deploy: mike writes only
its version directory, `versions.json` and the root `index.html`, and leaves other root files
alone. That was expected to break and did not, so nothing had to be re-added — but the file is now
at the root by inheritance rather than because anything puts it there, and a future `mkdocs
gh-deploy --force` or `mike delete --all` would remove it. The same inheritance leaves the whole
previous flat build orphaned at the root: `css/`, `js/`, `img/`, `images/`, `search/`, `404.html`,
`search.html`, `stylesheets/` and a now-stale `sitemap.xml` that still lists the old unversioned
URLs. Harmless to readers, since the root redirects, but worth pruning — and the stale
`sitemap.xml` is the one piece that could actively mislead Search Console.

**`master` also carried a committed `site/` directory**, 35 files of generated mkdocs output that
`Version6` had removed and gitignored months before; the same commit untracked it and added
`/site` to `master`'s `.gitignore`.

### M8a. The dead code the removals left behind

**Found by a reported fault, swept for by tokenising both plugins, 14 December 2026.**
`scripts/deleteoldquestionversions.php` threw *Call to undefined function
qtype_coderunner\get_prototype_contextid()* on its index page. That function was one of fourteen
in `db/upgradelib.php`, deleted on 28 November with `update_question_types()`; the commit removed
one line from this script and missed the call. Nothing had noticed, because no test opens any of
the plugin's twelve top-level scripts -- which is the same unbalanced risk the manager's own
`CLAUDE.md` records for its eleven pages.

**The sweep that followed found nothing else of the kind, which is worth as much as the fix.**
A one-off checker tokenised all 521 PHP files of both plugins with `token_get_all()` -- tokenised
rather than grepped, so that a *call* is distinguished from a method call, a declaration, a class
name and a mention inside a comment or a string -- and resolved every function call and every
static call against a bootstrapped Moodle. The only surviving function calls it could not resolve
were core functions whose defining file is loaded on demand (`cli_writeln`, `xmlize`,
`quiz_add_quiz_question` and the like), and each caller was checked to load it. No static call
anywhere refers to a method its class does not have.

**What the repair should be, where a CodeRunner 5 concept is what went missing.** The deleted
helper found the bank holding the CR5 prototype *questions* by knowing where such banks live --
the system context before Moodle 4.6, the front page's bank after it. Its replacement asks the
data instead: which contexts hold questions with `prototypetype <> 0`. That is shorter, needs no
knowledge of the structure, and finds every such bank rather than one. The block exists at all
because the ordinary listing counts questions with `prototypetype = 0`, so a bank of nothing but
prototype questions appears nowhere in it -- 13 such banks on the development site.

**The step added in the same breath earned itself back on its first run.** The question type's
workflow now runs the manager's PHPUnit suite, because nothing else did -- the manager has no
workflow of its own and `moodle-plugin-ci phpunit` runs only the plugin under test. Its first run,
on 14 December, failed the 5.0 and 5.1 rows on a three-week-old test that had never been executed
on either: see section 3.8a's second half. The testing philosophy is unchanged and is the author's
of 12 December -- the tests belong in the manager, CodeRunner owns the running of them -- but
"belongs in the manager" had quietly meant "runs on one developer's machine only".

**And the pre-qbank branches went with it**, by the author's ruling of 14 December: there is no
point carrying code for Moodle versions that lack a question bank module, since `mod_qbank` is in
5.0 and `version.php` requires 5.0. `qtype_coderunner_util::using_mod_qbank()` was therefore
always true, which made eight `$oldskool` branches unreachable -- in five scripts, `bulk_tester`,
`questiontype::prototype_contexts()` and `prototype_health` -- and with them
`display_course_contexts()`, `using_mod_qbank()` itself and two language strings. Each affected
page was then rendered against the development site, because none of them has a test.

## 5. Where each piece should live

| Piece | Plugin | Why |
| --- | --- | --- |
| Field registry | qtype | the fields are the columns of `question_coderunner_options` and the controls of the question form |
| Resolver and provenance | qtype | the run-time path, and the fields it resolves are the qtype's own columns |
| Legacy reader, name lookup, converter | qtype | reads the qtype's table and replicates its historical quirks (section 3.1); migration and legacy import/restore only, never the run-time path |
| Verification CLI script | qtype | reads the qtype's own old columns and new columns to compare them |
| Shared registry-driven form component | qtype | keeps the question form's dependencies local |
| Question form and picker rendering | qtype | |
| `prototypeid` and `overrides` columns | qtype | columns of the qtype's own table |
| Resolved-settings cache (deferred, decision 15) | qtype | behind the resolver on the question-load path, if measurement ever justifies it |
| `_prototypeversions` qt_var and pinning, if adopted | qtype | question-attempt state |
| `recode_response()` for `_prototypeversions`, if adopted | qtype | core calls only the qtype restorer there (section 1.4) |
| Prototype tables and version history | manager | the course-level backup point is the whole reason it exists |
| Prototype storage API, name uniqueness, cycle and depth guards | manager | |
| Prototype support files | manager | the file component must match the plugin owning the item id |
| Prototype backup and restore, both attachment points, linking | manager | |
| Prototype snapshot and the question write pass | manager install step | runs after the qtype has added its columns |
| Library, editor, history and diff, draft and publish, usage report | manager | |
| Cross-course prototype query and scope logic | manager API, called by the qtype form | |
| Site defaults prototype, built-in prototype installation | manager | they are prototypes |
| `before_course_deleted` handler | manager | |
| Prototype health report | qtype, in the 5.x line (M0) | needs only today's name lookup |
| Legacy prototype-question import | qtype's `import_from_xml()`, calling the manager's API | the qtype owns the file format |

This differs from design section 6, which puts the shared editor component in the manager. The argument for inverting it is decision 1: the question type defines the schema of the questions it runs, so the registry, resolver and converter belong to it, and the form component follows them rather than being split off alone.

**Dependency direction.** `qtype_coderunner` declares `$plugin->dependencies = ['local_coderunner_manager' => ANY_VERSION]`. One direction only; declaring it both ways would be a cycle. This makes Moodle refuse to begin the upgrade, with a named failure on the plugin-check page, if an administrator pulls the question type without the manager (section 3.7). That is the enforcement mechanism, in place of upgrade notes that nobody reads.

What it does **not** do is make the manager install or upgrade first. Dependencies gate whether the upgrade may start; the fixed plugin-type order decides what runs when (section 3.4). The split at the head of section 4 therefore stands, and is what schema ownership would require in any case.

## 6. Decisions

Taken:

1. **Registry, resolver and shared form component in the question type.** Settled, but none of the three arguments in the first draft is the real one. "Questions must resolve without the manager" is void: the question type declares the manager as a dependency, so it cannot even install without it. "M1 ships in 5.x" is void under decision 4. A third argument, that the upgrade gate had to run inside the question type's step, is void too: section 3.9 removed the gate. What stands on its own is that the question type defines the schema of the questions it runs — the registry describes the columns of `question_coderunner_options` and the controls of its own edit form.

   **Corollary, decided with it: one resolution path, not two.** No legacy resolver is shipped alongside the new one. See M4.
2. **Comparison strictness: normalise per registry field type**, matching today's loose comparison, with type-only differences reported as a separate count so the scale of the effect is visible.

   The normalisation must be **type-aware**, and the rule has three cases rather than two. A sampled comparison of real questions against the M2 snapshot found each of them:

   | Type | Is null the same as empty? | Why |
   | --- | --- | --- |
   | `BOOLEAN` | yes, null ≡ 0 | `allowmultiplestdins` is read only in a boolean `\|\|` (`classes/jobrunner.php:134`) |
   | `CHAR`, `TEXT`, `JSON` | yes, null ≡ `''` | `acelang` is read through `empty()` (`renderer.php:129`) and `resultcolumns` through a truthiness test (`question.php:1043`); CodeRunner 5's own `set_inherited_fields()` likewise treats `''` as not set |
   | `INTEGER` | **no** | `get_sandbox_params()` tests `isset($this->cputimelimitsecs)` (`question.php:1303`), so null is "no limit" and 0 is "a limit of zero" |

   Getting any of the three wrong is a real error in one direction or the other: a blanket string comparison invents differences for booleans and strings, and a blanket null-to-zero rule hides a real one for integers. The rule lives in `field::normalise_for_comparison()` so that there is one implementation rather than one per comparison. With it, 900 of 900 sampled questions resolved identically through the snapshot and through `get_prototype()`.
3. **Support files are not compared per question**; the merge-by-filename rule is covered by unit tests only. The comparison's scope and limits are spelled out under M1.
4. **Nothing but the health report (M0) ships in the 5.x line.** The comparison script ships with 6.0 and can still be run before the upgrade is triggered, because a plugin CLI script runs against an un-upgraded database (section 3.8). That keeps the pre-upgrade check without carrying a frozen copy of an evolving registry on the stable branch.
5. **The plugin is `local_coderunner_manager`** — general enough for the bulk tester, question browser, attempt downloads, analytics and cache purge to move into it later, as design section 5 anticipates. The name is valid and imposes no table-naming constraints (section 3.8).
6. **Keep `qtype/coderunner:management`**; do not add a manager capability in 6.0. A local plugin can check a capability declared by another component without restriction, and the dependency declaration prevents the question type being uninstalled from under it, so the coupling concern raised in the first draft does not hold. Adding `local_coderunner_manager:manage` later is a backward-compatible addition. One detail: the capability is declared at `CONTEXT_COURSE` (`db/access.php:43-51`), which governs where it can be overridden, not where it can be tested; site prototypes should be gated on a system-context check or `is_siteadmin()`, as design section 8 intends.
8. **The migration runs from an adhoc task**, not from any upgrade or install step, and is not gated. The question type's upgrade step adds its two columns; the manager's install step creates its tables and queues the task; the task guards on `mod_qbank`'s category transfer; verification is a separate CLI run afterwards. Section 3.9 is why: the question banks the migration must search do not exist when the question type upgrades, and no SQL recovers data that has not been created yet. The earlier plan to gate the upgrade on a full comparison is abandoned — it could not run where it needed to, and as a post-migration check the same comparison is stronger anyway. No upgrade notes are relied on for the two-plugin requirement; the dependency declaration is that mechanism.

   **Accepted consequence:** between the upgrade finishing and cron running the task, questions do not resolve. The window is cron latency, not migration size, so it is the same on a small site as a large one. This is already how CodeRunner behaves — the built-in prototypes have not existed until the post-upgrade task ran since 4.6 — so the instruction "run cron before using the site" is not new.

9. **`twigall` is inherited**, not instance-only. `uiparameters` is itself twigable, and under CodeRunner 6 it is collected from every layer, so each layer's contribution must be Twig expanded before it can be parsed as JSON and merged. That needs a `twigall` value available while the chain is being resolved, not only at the question. The decision is also a strict improvement rather than a change: today `twig_all()` expands only the question's own `uiparameters` and never the prototype's (`question/type/coderunner/question.php:542`), and `qtype_coderunner_ui_parameters::merge_json()` silently skips anything that is not valid JSON, so a prototype with Twig in its UI parameters currently contributes nothing at all, silently. That silent skip is a candidate for the same fail-noisily treatment as decision 10.

10. **The legacy path that lets a template parameter act as a UI parameter is removed**, and a question relying on it fails noisily rather than silently losing the parameter. The M0 health report lists affected questions; on the development site that is one question, `directed_graph` setting `isfsm` and `isdirected`.

11. **Attempts are not pinned to prototype versions in 6.0.** Editing a prototype therefore reaches attempts in progress and finished attempts, which is exactly today's behaviour, so nobody can report a regression. Pinning can be added in a later release without a backfill: the rule for an attempt with no recorded versions changes from "treat as version 1" to "resolve against the current versions", so 6.0-era attempts keep behaving as they did and only new attempts pin. The one cost is that 6.0 backups carry each prototype's current version rather than its whole history, so a later release must extend the backup format and handle restoring a 6.0 backup that lacks it — one versioned format change, and the format is already versioned through `backup_release_compare()`. This removes from 6.0: the `_prototypeversions` qt_var and the regrade detection it rests on (section 2), the `recode_response()` rewriting in M5, the push-to-attempts-in-progress feature in M6, and the prune script's scan of attempt step data in M8.

12. **The manager is `local_coderunner_manager`**, in both its component name and its table prefix, so the two agree. The name is long but new users will mostly meet it only as a dependency of the question type. One-way dependency only: the question type declares the manager, the manager declares nothing. The manager installed alone is inert, since nothing can call it, so a mutual declaration would buy nothing. Note that the declaration does not make the manager install first — it installs last (section 3.4), which is why the built-in prototypes are installed by the manager's adhoc task rather than by either install step.

13. **Privacy follows core's question provider.** The two userid columns on each table are declared as metadata and exported, and on user deletion they are anonymised to 0 rather than the prototypes being deleted. Core does exactly this for questions (`question/classes/privacy/provider.php:515`): a question outlives its author, and so does a prototype, which other courses may depend on.

14. **Where an administrator configures what.** A field in the registry is configured in the Site defaults prototype, through the prototype manager. Everything else stays on the question type's admin settings page. The boundary is exact rather than a matter of taste: of the fifteen settings in `settings.php`, fourteen are infrastructure — Jobe hosts and API keys, the grade cache, the sandbox enable flags, the web service limits — and none of them is a question field.

    The one exception is `qtype_coderunner/default_penalty_regime`, which today supplies a question field. It has exactly one functional use, at `edit_coderunner_form.php:551`, where it seeds the penalty regime of a new question. Design section 10 already says such defaults "move into the Site defaults prototype", and leaving both in place would be worse than either alone: an administrator editing the setting would not change Site defaults, so the two would disagree silently, with which one wins depending on which code path created the question.

    Resolved by removing the setting and resolving the new-question default from Site defaults instead, falling back to the registry default if the install task has not yet run. Keeping the two in step with a `set_updatedcallback` was considered and rejected: it synchronises only from the setting to Site defaults, so editing Site defaults would leave the settings page displaying a stale value, which is worse than no synchronisation because it looks consistent.

15. **The resolved-settings cache is deferred until it can be measured.** The notes' *Resolved settings cache* assumes a Moodle application cache keyed by the chain of version ids. 6.0 ships without one.

    `questiondata` is `MODE_APPLICATION` with a datasource (`lib/db/caches.php:85-91`), so it is shared across requests and users rather than being per-request. Resolution therefore happens once per question per cache lifetime, not once per attempt: an exam with 500 students on 30 questions resolves about 30 times. A three-to-five layer chain walk over two small indexed tables, thirty times, is not measurable against the cost of initialising 500 students' attempts, which is where the database pressure at exam start actually comes from.

    The one part of resolution that can go stale is the prototype-to-current-version map, and the manager purges that alongside the `questiondata` purge it must do anyway when a prototype is saved. So deferring the cache removes an invalidation path rather than creating one. Prototype saves are rare — days with none, and at most one every ten minutes while a prototype is being developed — so the existing purge-the-children mechanism is adequate and is kept, including the bulk-purge threshold added for the 400,000-question site.

    **The purge this depends on was not written until 23 November 2026, and its absence was a release-blocking fault.** Decision 15 is only sound while *something* clears `questiondata` when a prototype changes; CodeRunner 5's `notify_prototype_children_if_any()` survived into 6 but matches children by `coderunnertype` name, which is exactly the tie 6 replaces, so no CodeRunner 6 question was ever reached by it. The manager changed prototypes and told nobody.

    What that looked like: an Ubuntu upgrade took Python to 3.14, which dropped an `ast` operation `__pystylechecker.py` used, so every `python3_scratchpad` question failed. The support file was corrected in the prototype and every question went on failing — because `supportfileareas` is cached as a *version id*, so the questions kept reading the old version's files. Each question only recovered when it was opened and saved with no change, that save being what purged its own entry. 400 questions, one at a time.

    The purge now lives in `qtype_coderunner\v6\question_cache`, one implementation shared by all three callers: `prototype_repository::notify_dependent_questions()` for a prototype change, `question_migrator::migrate()` for the restore sweep, which writes `prototypeid` in a bulk `UPDATE` that core cannot see, and the CodeRunner 5 path, which keeps its name-matched selection. The threshold rule and the `CACHE_DISABLE_ALL` guard are stated once there.

    Which operations purge is decided by whether they change what a question resolves to, not by whether they write a row: `save_new_version`, `publish_draft`, `restore_version`, `split_builtin` and `rename` do — `rename` because the name is the layer label the resolved chain records. `save_draft` and `discard_draft` deliberately do not, a draft being nothing any question resolves against, which is why `save_version_inside_transaction()` exists; `delete` does not, because it refuses while anything depends on the prototype.

    Nothing is foreclosed: the cache would sit behind the resolver and needs no data migration, so it can be added whenever a measurement asks for it. Decision 7's retained analysis predates this and refers to the cache as a given.

16. **No prototype or version table access on the per-attempt path.** This is the condition that makes decision 15 safe, and it is a requirement on M4 rather than an optimisation.

    `apply_attempt_state()` runs every time an attempt is loaded for rendering or grading, and calls `evaluate_question_for_display()` and so `get_prototype()` (`question/type/coderunner/question.php:279-281`). In CodeRunner 5 that reaches the uncached five-table join with a correlated `MAX(version)` subquery at `questiontype.php:576`. Measured warm on the development site for `python3_scratchpad`, which has 8,304 children, across all contexts: 5.5 ms. At exam start that is 500 executions per question, in the window where the database is already under the most pressure.

    So `get_question_options()` must produce not only the resolved single-value fields but everything the collected fields need — each layer's template parameters with that layer's language and per-try flag, each layer's UI parameters, and the support-file chain — and put them in `$options`, where `questiondata` holds them. The per-attempt path then does no prototype database access at all, and 6.0 is cheaper than 5.x on the one path that runs once per student per page.

    Getting this wrong inverts it: resolving on the per-attempt path would replace one join with three to five queries, 500 times, making exam start worse and then needing a cache to hide it.

    Enforced by a test that counts database reads across `apply_attempt_state()` and asserts that none touches `local_coderunner_manager_prototypes` or `local_coderunner_manager_versions`, rather than by review, so that a lookup added later fails loudly.

    **Consequence for what goes in `$options`.** It is serialised into the `questiondata` store, so the per-layer data is stored as plain arrays and the `question_settings` object is rebuilt from them per attempt, without database access. A serialised object whose class shape changes across a plugin upgrade is a failure mode worth not having.

17. **`prototypeid` and `overrides` go into `extra_question_fields()`.** They are absent today; M3 added the columns only. `get_question_options()` now has to read both, and `parent::get_question_options()` loads exactly the columns that method names, so they belong in the list by the same ownership argument as decision 1. There is no counter-argument worth the name: the alternative is custom load-and-save code in the question type, written only to be deleted. An earlier draft of this document put the choice as an open question, which overstated it.

    What the choice does carry is two consequences, both of which are real work.

    **The identity hash.** `/options/prototypeid` joins `define_excluded_identity_hash_fields()` beside the existing `/options/testcases/questionid`; both are local ids that differ between sites and would otherwise make an identical question fail to match. `overrides` is content rather than an id, so it stays in the hash.

    **Superseded in part, and corrected: `overrides` is excluded from the hash too, until phase 4.** Keeping it in was wrong, and measurably so — it stopped a pre-6.0 backup matching anything on a 6.0 site, which would have duplicated every question restored. Done ahead of M5, which owns the rest of the hash work; the evidence, the one case it gives up and what the hash exists to prevent are all recorded there.

    **Restore must not carry the raw id.** Adding a field to `extra_question_fields()` also adds it to the backup, because the backup element list is built from that method (`backup_qtype_coderunner_plugin.class.php:49-55`). That is a trap in M4 rather than a benefit, because **Moodle's id remapping is explicit, not automatic.** A reference is declared on the backup side with `backup_nested_element::annotate_ids()` and resolved on the restore side with `get_mappingid()`, which reads `backup_ids_temp` by restore id and item name (`restore_structure_step::get_mapping()`, `backup/util/plan/restore_structure_step.class.php:218`). Nothing inspects column names or types. CodeRunner's own restorer shows it plainly: `process_coderunner_options()` inserts `$data` from the XML wholesale and remaps exactly one field, `questionid`, through `get_new_parentid('question')` (`restore_qtype_coderunner_plugin.class.php:113,142`).

    An unmapped `prototypeid` would therefore survive a same-site course copy or quiz duplication *by accident*, and on a cross-site restore would point at whatever prototype happens to hold that id on the target site: wrong, but plausible-looking, where a null is visibly broken. The accidental same-site success is what makes it dangerous, since that is the case a developer tests first.

    M4 could not do the real mapping even if it tried: the mapping entry a question would look up is created by the manager's restore step, which is M5, and until that exists `get_mappingid()` returns false for every question. So M4's restorer nulls `prototypeid` as a deliberate one-line stub, and M5 replaces it with real linking. A restored question is then broken and says so, which is what the design already specifies for an unresolvable question.

    Because `get_mapping()` is keyed only by restore id and item name, a mapping set by one plugin's restore step is readable by another's, which is what makes the M5 plan — the manager's step maps the prototypes, the question type links in `after_restore_question()` (section 1.3) — work at all.

**Three identifiers, one authority.** A prototype is named three ways in 6.0, which looks like redundancy and is not: each is authoritative over a different scope, and exactly one of them is read at run time.

| | Where it lives | Scope | Read by |
| --- | --- | --- | --- |
| `prototypeid` | `question_coderunner_options` | this site only | resolution, at run time — the only identifier on that path (decision 1's corollary) |
| `uuid` | `local_coderunner_manager_prototypes` | the prototype's lineage, anywhere it has been copied | restore and import matching, at boundaries only |
| `coderunnertype` | `question_coderunner_options` | a human-readable name, frozen at migration or save | the verification script's "before" side, the broken-question message, the restore name fallback, and a re-run of the migration |

This is the same three-way split core uses for questions themselves — `id` local, `stamp` portable and used for cross-site restore matching (`backup/util/dbops/restore_dbops.class.php:620,624`), `name` human — so it is the established pattern rather than a CodeRunner invention. Phase 4 drops `coderunnertype` and leaves the usual two.

**`coderunnertype` can be a frozen record or a live label, not both.** Frozen, it is a dependable migration input and verifier baseline, and its name may be out of date after a prototype is renamed. Live, it is a useful denormalised type label and M6's rename has to update every child question, which reintroduces the bulk-update problem that renaming a prototype causes in CodeRunner 5. 6.0 takes frozen, for the verifier. If the label is wanted for its own sake beyond phase 4, that is the point to switch it to live and accept the rename cost.

18. **`coderunnertype` is not replaced by `prototypeid` in 6.0.** The two look redundant — `coderunnertype` is the prototype's identifier in CodeRunner 5, and `field_registry::legacy_columns()` already records that it is superseded — but it retires in phase 4 with the other legacy columns, not now. Three reasons, strongest first.

    **`prototypeid` is not a portable identity and `coderunnertype` is.** The hard restore case is not the course backup that contains the prototype; it is the quiz backup from course A restored into course B on another site, where the prototype lives in course A's bank or at site level and was never in the backup at all. There is no mapping to look up, so the question can only be linked by a durable identifier. Replacing a portable identifier with a non-portable one would be a step backwards.

    `coderunnertype` carries the prototype's **name**, which is the only thing the question has to go on when its chain cannot be resolved at all — which is exactly when no chain is available to read a name from. CodeRunner 5 already works this way: `missingprototypewhenrunning` is given `['crtype' => $question->coderunnertype]` (`classes/jobrunner.php:88`). So no new name element is needed in 6.0; one becomes necessary only in phase 4, when `coderunnertype` goes.

    A name is not a sufficient identity on its own, which is why M5 adds the prototype's **uuid** to the backup alongside it. Prototype names are unique only per `(courseid, name)` plus the site set, so two courses may each have a `python3_mine`, and a name lookup scoped to the target course and site can legitimately match a *different* prototype of the same name — the CodeRunner 5 ambiguity that CodeRunner 6 exists to remove, reintroduced at the restore boundary. The uuid identifies the same lineage wherever it has been copied, which is what `find_by_uuid()` is for. Restore therefore tries the id, then the uuid, then the name with CodeRunner 5's semantics, then reports the question broken.

    **`coderunnertype` is a frozen snapshot, not a live name.** Nothing updates it when a prototype is renamed in the manager, and decision 18's third reason wants it frozen, since it is the verification script's "before" side. So it is a reliable migration input and an unreliable current name, and the uuid in the backup is computed fresh at backup time rather than being derived from it.

    **Backward portability across the version boundary, and it costs nothing.** `insert_record()` silently drops keys that are not columns of the table (`lib/dml/mysqli_native_moodle_database.php:1487-1489`). So a 6.0 backup restored into a 5.x site has `prototypeid` and `overrides` dropped on the way in and still carries `coderunnertype`, so 5.x's name lookup finds the prototype and the question works. Stop writing `coderunnertype` and that restore yields a question with no prototype identity at all. Restoring a newer backup into an older site is not officially supported, but CodeRunner courses do move between sites running different versions.

    **It is what makes the migration re-runnable.** Decision 8's accepted consequence and design section 10 both rest on correcting the converter and re-running from retained data. `coderunnertype` is the input to the name lookup, and it is the "before" side of the verification script. Stop writing it and both are gone.

    They are also not strictly redundant, because they can disagree, and the disagreement is load-bearing: a question with a null `prototypeid` and a `coderunnertype` of `python3` is a migration failure, and that is exactly what the verifier and the health report read. Collapsing them into one field would remove the ability to detect it.

19. **The authoring UIs come before backup and restore, and an upgrade milestone comes before both.** The original order put M5 before M6 and M7 on the principle of finishing the data layer first. Nothing in M6 or M7 depends on M5: the editor needs M1 and M2, the question form needs M1, M2 and M4's resolution, and neither reads anything M5 produces. The order was tidiness, not a constraint.

    What the order has to serve instead is the first useful milestone for the person building the thing: being able to author and run CodeRunner 6 questions in a real course. That needs M4, a working upgrade, and the two UIs — and not backup. So: finish M4, then **M4a** the upgrade end to end, then M7, then M6, then M5.

    This reorders work and reduces nothing. M5 must still land before 6.0 ships, because until it does a course backup carries no prototypes at all, and restoring such a backup into a site that does not already have them by name leaves questions visibly broken.

    The risk accepted in the meantime is bounded and visible rather than silent: between now and M5, a restore or duplication resolves a question's prototype by name, which succeeds whenever the target scope has one of that name and otherwise leaves the question reporting itself broken.

20. **Template parameters are cached in one combined qt_var pair, not one pair per layer.** `question_attempt_step_data.name` is `char(32)`, and CodeRunner 5's own `_prototype__template_params_json` is exactly 32 characters, so there is no room for a per-layer suffix; keying by version id would fit only while ids stay short. One signature over every layer's raw parameters and language, plus the chain's layer labels, detects any change that can alter the merged result, including a layer inserted that contributes nothing itself.

    The cost is that a change anywhere re-evaluates every layer rather than only the changed one. That is negligible for Twig, and for a layer using a Jobe language it is one run, only when something actually changed. It also upgrades itself: an in-flight attempt's old keys simply miss, and the next page load re-evaluates and stores under the new one.

21. **The forms are built from standard Moodle form elements and Boost styling, and departures are argued for in writing.** This had not been recorded anywhere, in any of the three documents, which is how the prototype picker nearly acquired a custom combobox before anyone asked whether it needed one.

    In practice: controls are `MoodleQuickForm` elements added through `moodleform`, not hand-written `<input>` markup; markup comes from Mustache templates rendered through the renderer, not from strings concatenated in PHP; styling uses Boost's existing classes in preference to new CSS; behaviour goes in AMD modules built with grunt; and all text goes through `get_string()`. Where a standard element will not do, the milestone says so and says why, rather than reaching for custom code as the default.

    The reason is not uniformity for its own sake. A standard element arrives with keyboard handling, ARIA attributes, screen-reader labelling, right-to-left support, theme compatibility and translation already done and already maintained. Rebuilding any of that is work that has to be redone on every Moodle release, and CodeRunner has had accessibility fixes contributed for exactly these reasons.

    **The known exception, so that it is argued once rather than rediscovered.** There is no core element for "a field that is either inherited or overridden, with a control to revert it". That affordance has to be built. It is built as a *thin wrapper* around standard elements — the input for each field stays whatever `MoodleQuickForm` offers for its registry type, and the wrapper adds the provenance label, the revert control and the inherited styling around it. What is not acceptable is reimplementing the inputs themselves in order to decorate them.

    **Reverting a field to inherited drops the override immediately**, rather than keeping the value in case the author changes their mind. An overrides document that carries values which are not in effect is a second, invisible state, and the saving is only retyping; an author who wants to keep a value before reverting can copy it, and undo is undo.

22. **The manager uses the question type's Ace editor, and that coupling cannot be declared.** Template code, template parameters and the other JSON fields are unreadable in a plain textarea, and the question type already ships Ace together with the machinery to attach it. The manager uses both: `qtype_coderunner_util::load_ace()`, which registers the scripts once per page, and the `qtype_coderunner/userinterfacewrapper` AMD module's `newUiWrapper`. Moodle's AMD loader is global, so a module of one plugin loads on another's page with nothing special done.

    **The coupling runs the wrong way and cannot be written down.** Decision 12 has the question type declaring the manager and the manager declaring nothing, so that the manager installed alone is inert. Calling into the question type makes that false at run time, and the manager cannot declare the dependency back, because Moodle refuses a cycle in plugin dependencies. The coupling is therefore real, deliberate and invisible to the plugin system, which is why it is recorded here: `load_ace()` and `newUiWrapper` are API the question type does not get to break quietly, and the manager breaks if either moves.

    It is safe in practice only because the question type declares the manager, so the two are always installed together, and the manager's pages are reached from CodeRunner's own management page. It would not be safe for a plugin that could be installed on its own.

    **Two details worth keeping.** The route is `userinterfacewrapper`, not `textareas::setupAllTAs`: the latter selects `div.edit_code textarea`, while the question form puts the class on the textarea itself, so it is not what gives the author form its editor. And template parameters and UI parameters are attached with an *empty* language, as `authorform.js` does, because they may contain Twig and a JSON mode would report errors that are not there.

23. **An administrator customises a built-in by editing it, which splits it.** Built-ins are rewritten by `install_builtins()` on every upgrade, so an edit to one would be discarded. Rather than refusing the edit, the first save splits the prototype:

    1. A new prototype is created holding the stock content, flagged `builtin`, named `<name> (stock)`.
    2. The edited prototype **keeps its id**, loses its `builtin` flag, becomes a child of the stock one, and retains only the administrator's overrides.

    Every question still refers to the same id, so nothing is re-pointed and no migration runs. Later releases rewrite the stock prototype and the overrides continue to apply on top. The split is lazy: a site that customises nothing never grows a row.

    CodeRunner 5's equivalent is to clone the prototype question and rename it, dropping the `BUILT_IN_PROTOTYPE_` prefix, which requires every question wanting the customisation to be moved to the clone. The split needs no such move, because inheritance is what the new model is for.

    **Built-ins are matched by a uuid derived from their name, not by the name itself.** After a split the administrator's prototype holds the name, so an installer matching by name would find it and overwrite the customisation. The stock prototype must be findable whatever it is called.

    The uuid is **computed**, not stored in a file: a version 5 (name-based, SHA-1) UUID over a fixed namespace and the built-in's canonical name. `python3` therefore has the same uuid on every CodeRunner site, forever, and `db/builtin_PROTOTYPES.xml` needs no new element — which matters, because that file is still read by the CodeRunner 5 question importer, and a foreign element in a Moodle XML export is asking for trouble. Moodle's `core\uuid` generates version 4 only, so the algorithm is implemented in the manager.

    This also earns something for M5: the `uuid` column exists so that "copies of the same prototype elsewhere can be recognised", and a deterministic built-in uuid means a cross-site restore recognises built-ins automatically, with no mapping.

    **Falling behind upstream is accepted.** When a release changes a field an administrator has overridden, their value silently wins and they are not told the stock value moved. Built-in changes are rare enough — the development site's own built-ins have not been meaningfully revised in about a decade — that a notification mechanism is not worth building. The better answer is to discourage editing built-ins at all in favour of a site prototype built on one, which needs the reparenting tool below.

26. **The new question form writes the CodeRunner 5 columns from its overrides.** M7 reverses the direction of `set_prototype_reference()`: the form produces `prototypeid` and `overrides` directly, so the legacy columns stop being their source. They cannot simply be left to go stale, because three things still read them, and each would fail quietly rather than loudly.

    - **Moodle XML export** nulls each inherited field by comparing the question's value against its prototype's (`questiontype.php:1200`), so a stale column exports a value the question does not have.
    - **Course and quiz backup** takes the options element straight from the table through `extra_question_fields()`, so a stale column travels into every backup — and, by decision 18's backward-portability argument, into any 5.x site restoring it.
    - **The verification script** compares the retained old columns against the new resolution. Every question saved through the new form would report as differing, which is the opposite of what the check is for: a real fault would be lost among them.

    So M7 adds the inverse of the converter — overrides plus prototype to legacy columns, under CodeRunner 5's own convention that a null column means inherited — while the question's instance fields keep their columns as they always did. `coderunnertype` is written with the prototype's name, frozen at save, which is what decision 18 already requires of it.

    This is code written in order to be deleted: phase 4 drops the legacy columns and the inverse converter goes with them, beside `legacy_converter` itself. The alternative, letting the columns drift, is cheaper only until the first author exports a customised question.

Open:

24. **A better format for defining built-in prototypes.** `db/builtin_PROTOTYPES.xml` is a Moodle XML *question* export, because built-ins used to be questions. In 6.0 they are not, and the file is read twice for different purposes: by the CodeRunner 5 importer to create the legacy prototype questions, and by the manager to create the real prototypes. Once M7 removes the first, the format should be something that describes a prototype rather than a question, possibly maintained through the manager itself. Not urgent, and not worth doing while both readers exist.

25. **A reparenting tool, to move every question from one prototype to another.** The advice to build a site prototype on a built-in rather than editing the built-in is only practical if questions can be moved onto it afterwards. The operation is a single `UPDATE` over `question_coderunner_options` plus a cache purge, but it needs a UI that shows what will move and a check that the target resolves compatibly. It would also give administrators a way out of a built-in they have already customised.

    **Built on 10 December, and widened in the building: see decision 39.** The author asked for a
    subset as well as the whole set, which the usage report's two levels supply, and the compatibility
    check turned out to have to be a warning rather than the gate this wording implies.

27. **Question banks bloated by the duplication bug, and what CodeRunner should do about them.** The 410,000-question site of the implementation notes reports 560,000, and its teacher confirms the cause: the quiz-duplication change that required question types to supply an identity hash. Until CodeRunner supplied one, duplicating a quiz copied the whole question bank, and several sites' banks grew exponentially before the fix. The notes' planning target is therefore an artefact and not a question bank anybody wrote.

    **Not urgent, and not blocking 6.0.** At the measured 0.26 ms a row the migration converts 560,000 rows in about two and a half minutes, so the upgrade copes. The first question to settle is not what tool to build but **which axis the bloat is on**: how many of those rows are distinct questions and how many are superseded versions of them. One query answers it, and the answer decides everything else.

    ```sql
    SELECT COUNT(*) AS rows_all_versions,
           COUNT(DISTINCT qbe.id) AS distinct_questions
      FROM {question_coderunner_options} o
      JOIN {question_versions} qv ON qv.questionid = o.questionid
      JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid;
    ```

    The development site runs 2.52 versions per question — 13,213 rows over 5,249 distinct questions. If the affected site is similar, most of its rows are versions rather than duplicates, and **`scripts/deleteoldquestionversions.php` already does that job**: per context, keeping only the latest version of each question, with a dry run first. Nothing new is needed for that case.

    **What is missing is the other case**, and it is worth writing down before anybody starts.

    `scripts/findduplicates.php` already reports questions whose *question text* is exactly duplicated. Two things separate that from what a cleanup needs. First, the definition: a tool that collapses duplicates should use core's own `generate_question_identity_hash()`, so that the questions it merges are exactly the ones restore would have matched. That makes the tool and the bug share one definition of sameness, and keeps them from drifting apart. Second, finding them is the easy half. The limiting factor is what points at them: `questions_in_use()` gates on attempts through `question_engine`, on slot references through `question_reference_manager`, and on plugin callbacks. So the shape is to group by hash within a bank, choose a survivor, re-point `question_references` at it, and delete only the entries `questions_in_use()` clears, through core's `delete_question_bank_entry()`. Duplicates carrying attempts stay, as the historical records they are. How much that reclaims is a measurement rather than an assumption, though a bank bloated by duplication rather than by use should be mostly free of attempts.

    **Backup and restore cannot be the vehicle**, which the affected site's experience already shows: a course with a bank that large fails to back up. Restore's matching step is itself part of why — it calls `get_question_options()` once per question in the matched category. Any cleanup has to work in place.

    **The cheapest useful thing is a watchdog, not a cure.** This reached 560,000 because nobody saw it start. The duplicate report run by cron against a threshold — this bank gained *n* identical questions this week — would have caught it in the first month, and is worth having whether or not the collapsing tool is ever written.

28. **A prototype should not have to own the support files it could inherit.** A child prototype's support files are merged with its ancestors' by filename, so a file it does not have, it inherits. What the migration produced is the opposite: each prototype got a snapshot of its CodeRunner 5 question's files, so a prototype reparented under another now owns copies of nearly everything it could inherit. The development site's `python3_files_function` owns twenty files, nineteen of which its new parent `python3_scratchpad` also owns, and only `_prefix.py` is genuinely its own.

    This is the file half of the redundant-override problem, and the maintenance cost is the one the whole design exists to remove: the site's `python3_scratchpad` and its two files question types have nearly the same file set between them, and forgetting to update the other two after changing one has caused problems before. What is wanted is a view that says which of a prototype's own files are identical to one it would inherit, and an action that drops them — the same shape as dropping a redundant override, and with the same property that it changes nothing about how the prototype resolves today.

    **Built, 12 November, as `local_coderunner_manager\redundant_files` with `cli/redundant_files.php`** — brought forward because the last sentence of this decision was wrong. It said the case was "easily fixed by hand one prototype at a time"; doing it by hand on the development site's three scratchpad prototypes meant opening each of twenty files and comparing it against the parent's, which is the work the tool now does. Reports by default and changes nothing.

    Each of a prototype's own files is classified against **the nearest ancestor that owns that filename**, which is the rule that makes the answer safe rather than merely plausible: the merge lets each layer shadow the one above, so a file matching the grandparent's is *not* redundant when the parent supplies a different one, and dropping it would change what the prototype resolves to. Identity comes from the file API's own content hash, so the comparison is exact and a large file costs nothing. Three outcomes: *redundant* (identical to what it would inherit), *shadowing* (differs, so deliberate), *own* (no ancestor has it).

    `--drop` carries overrides, parent, summary and documentation over untouched, so only the file set differs. A test asserts the resolved file set is **identical by content hash** before and after, which is the property that makes the operation safe to run unattended.

    **Re-run it after editing a shared file, not once.** While a copy exists the ancestor's edit does not reach the child, which is the cost this removes; a prototype can become redundant again at any time.

    **The view is built too** (12 November), as a *Support files* section of the prototype editor, replacing the place these files had under *Identity*. They were misfiled there: name, parent, summary and documentation are all *about* the prototype and none of them inherits, while support files merge along the chain by filename, which is the behaviour of the collected settings. Two things followed, and the second was worse than the complaint that found it — the section carried no change count, so nothing a prototype did to its files showed in *what changed*; and the file manager shows only the prototype's own files, so `python3_files_function`, owning three and inheriting nineteen, read as a prototype with three when a question built on it gets twenty-two. The form was not merely failing to show what changed, it misrepresented what the prototype supplied.

    The section names the inherited files rather than seeding them into the manager, which would make the author own a copy of each on the next save. Its marks are read from the **draft area** and not the stored version, since the manager works through a draft and marks from the stored version would be stale the moment a file was added and wrong on a prototype whose parent had just been changed in the menu. And the header counts changes rather than files, by the rule `settings_form::changed_count()` settled for overrides, so a freshly reparented prototype owning twenty copies of its parent's files reports one change and not twenty.

    **The drop button is dropped from the plan**, after the author reparented `python3_files_function` in COSC131-25S1 against the finished section and found the need for it had gone. The painful step was never the deleting: it was obtaining the comparison, which meant saving the files out of both prototypes and diffing them one by one. With *new*, *differs* and *identical* stated per file in the form, removing the identical ones by hand in the file manager is straightforward, and the case is rare enough — it arises on a reparent — that an action to automate it would earn little. Worth recording as a case where the report made the action unnecessary rather than easier.

    `cli/redundant_files.php --drop` remains, since it already exists and covers the one thing the form cannot: a sweep over every prototype of a course or a site at once. It goes through `save_new_version()` rather than editing the current version, so the previous file set stays in the prototype's history and `restore_version()` puts it back.

    **One thing left, deliberately low priority: a way to compare a shadowing file with the copy it replaces.** The section says *differs* and stops there, so a difference reads as deliberate for ever whether it was or was merely drift — `python3_files_function` and `python3_files_program` each hold their own `pyproject.toml` and `__resulttable.py`, and nothing on the page says whether that was meant. A diff in the form is not the answer: the author compares these in meld, and a web form will not be meld. **The cheap version is a download link, per shadowing file, for the inherited copy**, which does not try to be a diff viewer and removes the step that was actually painful — saving the files out of both prototypes — leaving two local files for whatever tool the author already uses. Wanted eventually, not now.

    The development site is already clean, since the files were cleared by hand: `python3_scratchpad` owns 19 files and inherits none, `python3_files_function` is down to 3 and `python3_files_program` to 4. What the report shows there now is the *shadowing* set — both children hold their own `pyproject.toml` and `__resulttable.py`, and `python3_files_program` also holds `__pystylechecker.py`. The tool cannot tell a deliberate difference from drift, which is the remaining gap: a `--diff` option showing what differs in a shadowing file would close it, and is worth having before anyone trusts the shadowing set as intentional.

29. **`install_builtins()` was inert on any site whose built-ins predate the derived uuid.** Found while giving the built-ins their summaries, and worth recording because it was silent. Decision 23 identifies a built-in by a version 5 uuid derived from its canonical name, so that a split can rename it without losing it. Built-ins installed before that scheme carry a random version 4 uuid, the lookup by uuid therefore fails, each is treated as a new prototype whose name is taken, and the run reports nineteen skipped and changes nothing — for that release and every release after it. On the development site all nineteen were in that state.

    Fixed, by falling back to finding a built-in by name — in either the plain or the split-off stock form, and only when it is still flagged built-in, so the half of a split that holds the name is never mistaken for it — and writing the derived uuid to it. The nineteen healed on the next run. A fresh install was never affected, which is why nothing caught it.

30. **The picker's groups are drawn by scope, not by use.** *Used in this course* and *This course and the site* are replaced by *This course* and *Site*, in that order. (*Borrowed from another course* stood behind them until the course menu replaced it; the two groups here are what the prototype menu holds for the question's own course.) Taken after two children created in the prototype editor did not appear beneath their parent in the menu: nothing used them yet, so they were filed with the built-ins, which reads as the children not having been created.

    The measurements and the argument are under M7 increment 3. In short: a course uses nearly everything it owns, so for a course's own prototypes the old line separated almost nothing; the group it put first is the larger of the two on a mature course, not the small stable one the design claimed; a prototype just created is unused by definition, so the menu filed an author's newest work furthest from where they would look; and **use is not hereditary**, so no grouping by use can keep a tree whole, which defeats the indentation the picker exists for. Scope is hereditary in practice, because a child prototype is made in the same course as its parent.

    **An empty group is not offered, and a single group loses its heading.** A site whose courses add no prototypes of their own — most sites, for a while — would otherwise get one unselectable row at the top of the menu partitioning nothing. The menu is a `selectgroups` when there is more than one group and a plain `select` when there is not; `selectgroups` has no way to render an ungrouped option, so the element itself changes rather than the labelling.

    **The usage query stays**, because *Borrowed from another course* still needs it. Dropping that group as well would retire the most expensive thing the picker does, and the group is empty for every course on the development site; the question that already uses a foreign prototype keeps seeing it either way, through the selected-id path. Left as it is for now, since the group costs nothing to keep once the query is being run.

    Design section 7's *Creating a question* paragraph describes the three groups as they were, and is superseded by this on that point alone; the rest of the paragraph — the tree order, the indentation, the breadcrumb, the *From another course…* step — stands.

31. **The usage report follows the viewer's vantage, and names what it may.** Taken by the author on 13 November, and it reverses one line of M6's round above: *the usage report was left as it was — its context is the prototype's own, so a site prototype's report stays an administrator's.* It no longer does. The report answers *what would I break if I changed this?*, which a teacher asks of a site prototype their own course is built on exactly as an administrator asks it of the site. So the library's dependant count is **a link on every row**, whoever is looking, and `usage.php` takes its capability from the course the viewer is browsing in rather than from the prototype's own scope.

    This is the scope-and-vantage split that was built and backed out, applied to the one page where it was wanted. The editor keeps the old rule: a site prototype is still an administrator's to change (design section 8), and `may_manage()` now governs that alone.

    **What each viewer sees is decided in `usage_report`, not in the page.** A course the viewer holds `qtype/coderunner:management` in is named, and its count links to the questions themselves; every other course is added into **one** anonymous row rather than one row each, so the number of courses involved is no longer disclosed by the shape of the table. The totals still add up, which is the point of keeping the bin rather than dropping the rows — the figure a maintainer needs is how much depends on the prototype, and that is not sensitive. Which course, and which question, is. The number of lumped courses stays derivable from the intro's own count of courses, which is deliberate and recorded here so that it is not mistaken for an oversight.

    **The course name now leads to the questions, not to the course.** This is what the retired `scripts/prototypeusage.php` gave and the manager did not: `questions.php` lists the questions of one course that depend on the prototype or any descendant, each opening in the question bank that holds it, with the child prototype named where the dependence runs through one. It asks the capability again in *that* course, since managing one course's prototypes is not managing another's, and it asks `moodle/question:viewall` per bank as well — managing a course's prototypes is not permission to read its question bank — counting what it leaves out rather than listing it.

    Measured on the development site: `python3_scratchpad`, with 2,531 dependant questions, reports by course in 18 ms and drills down into the busiest course in 21 ms. The list is not paged, which is what the old script did too; rendered, a row costs about 320 bytes, so the busiest course is a page of some 800 KB. Paging it is the obvious next thing if anyone finds it so.

    **The table's columns answer to what a course actually looks like**, after the author's first reading of it on 13 November. *Through child prototype* is dropped when every row would be blank, which is the usual case: the prototype whose usage anyone asks about is the leaf an author's questions are built on, not an intermediate node. **Category** is added, and is the column that does the work on a course whose questions are all in one bank — COSC131-26S1's *Question bank* column says `QB1` on all 2,531 rows. The bank column stays all the same, because a course may come to have several. The category is its own name and not its path, which is what the question bank's own filter shows too.

    **And the table sorts on any column**, through `flexible_table` rather than by hand. The rows are ordered in PHP, because by the time they are shown they have been reduced to one per question and filtered by what the viewer may see, so the set on the page is not the set a query would order. One comparator over every sort column, not a pass per column: `core_collator::asort()` hands the work to intl, whose sort is **not stable**, so the second pass undid the first — which showed as the names being jumbled inside each category whenever both were sorted. The cost of not using the collator is that accented names order by code point rather than by the viewer's language; case is still folded through `core_text`.

32. **One Moodle XML format, carrying the chain, and no new plugin.** Taken with the author on 24 November, superseding *three export formats* of 22–23 November, which this entry replaces. Moodle's export and import forms are closed: `get_import_export_formats()` (`lib/questionlib.php:1247`) builds the radio list from the installed `qformat` plugins, the two forms add nothing beside it, there is no hook for a form definition, and only a `qbank` plugin can reach the question bank's own menus. So every extra format would have cost a radio button on every site's import and export page, in courses that have never heard of CodeRunner. None is needed. *Reference only* and *with prototypes* are one format — a file always carries each chain's definition, and the importer adopts a local prototype on a uuid match or creates one from the definition otherwise, so "reference only" is just the case where the match succeeds — and flattening a question is dropped altogether (decision 33). The import side therefore needs no entry and the export side no option, which disposes of the packaging question with it: no `qformat` plugin, and no `qbank` plugin either.

    **The definition is written once per file**, in the first question that needs it, because a chain repeated in every question repeats its support files — python3\_scratchpad's are about 150 KB — and a two-hundred-question export would be unusable. Carrying it that way needs no format of our own. `readquestions()` parses in document order in one pass and writes nothing; `importprocess()` then walks the same list in the same order, calling `save_question_options()` per question inside its own transaction, after the *Stop on error* gate (`question/format.php`). So `import_from_xml()` caches each definition it meets during the parse, and the first question saved creates the prototype while the rest adopt it by uuid. The one failure mode is a file split by hand so that the definition is left behind: that question reports a missing prototype, and nothing is written.

    Plain *Moodle XML* needs no legacy variant beside it, because a 6.0 question export **already is** a valid 5.x file: `question_type::import_from_xml()` iterates the *importing* site's `extra_question_fields()` and pulls each name out of the XML, so a 5.x site never looks for `prototypeid` or `overrides` and reads the forty-odd legacy columns as it always did. A separate "legacy" entry would buy nothing that the default does not already give.

    **The legacy columns are derived at export time, not read from the row.** `set_legacy_columns()` already computes them from `prototypeid` and `overrides`; export calls the same code, so there is one derivation and it cannot drift from what save writes. The point is phase 4: when the columns are dropped from `question_coderunner_options`, the export format does not move. Doing it the other way would mean rewriting the exporter then. It needs the chain rather than the overrides alone, because some 5.x columns held values a question read directly rather than inherited; a question with a null `prototypeid` falls back to a chain of its own overrides, as the method already does.

33. **Flattening a question is not offered at all.** Taken on 24 November, superseding *flattening is offered on export only, with Site defaults as the parent* of 22 November. That decision rested on the recipient having a remedy and the publisher having none, and the premise is false: a flattened question carries every resolved field of its chain, so a publisher who flattens withholds nothing. The recipient loses only the layering, and one click of *Make prototype from this question* rebuilds the type. The one real need for a resolved chain is CodeRunner 5, which needs it as a prototype *question* rather than as a flattened question — `get_prototype()` looks up a single name and does not recurse, so 5.x inheritance is one level deep — and that is a prototype export (decision 34). *Site defaults* as the flattening parent goes with it, as does the note that a flattened file is unreadable by 5.x.

34. **A prototype travels inside the first question that needs it, and an import never assumes.** Amended on 24 November: within a question file the chain is a *definition* carried in the question's own XML, not one `<question>` element per chain member. Carrier questions cannot be made to work through Moodle's own importer, for two reasons that compound. `try_importing_using_qtypes()` (`question/format.php:297`) gives a question type no way to say *I have consumed this, do not save it* — a falsy return falls through to every other type and then errors with `xmltypeunsupported` — and `importprocess()` inserts the `question`, `question_bank_entries` and `question_versions` rows before `save_question_options()` is called, so a carrier could not be diverted into the manager's table without first having been written to the bank. Prototype questions remain the shape of two other things: the CodeRunner 5 compatible prototype export, and a legacy file arriving from 5.x.

    Built-ins are excluded, identified **by uuid rather than by name**: dropping by name would also drop a user prototype that happens to be called `python3`, and silently reparent every question beneath it onto the stock type. History does not travel — it is a manager concern, not a transport one — and a prototype is never flattened, because flattening one destroys the reason it exists: its children stop following it, and the next release's change to its parent no longer reaches them.

    On import, where the target site cannot honour the file: **adopt the local prototype on a uuid match, and warn**; **refuse on a name collision across different lineages**, naming both; **refuse on a missing built-in ancestor** rather than reparenting to *Site defaults*, since reparenting changes what every question beneath resolves to. Each says what happened and what to do about it.

    **No version-ordering test, and no force.** An earlier proposal refused when the local prototype was older than the file's and adopted silently when it was newer. The author's objection on 23 November is decisive and general: a prototype upgraded to use Python 3.14 features breaks a question imported onto a site whose Jobe runs 3.12, and the converse applies equally, so **version order carries no information about whether a question will run**. Compatibility depends on the sandbox, which is outside anything CodeRunner holds. So the warning is emitted in both directions and the importer decides whether to run with what they got; it names both versions and points at the bulk tester, which is the only thing that can actually answer the question it raises. A `--force` was considered and rejected with it: expressed as an extra import format it would be a category error, since a format describes the file and not the policy, and what it would do — adopt a prototype the questions were not written for, silently — is the failure mode the identity-hash work exists to prevent.

35. **A prototype is deleted with its course, and a question that cannot find its prototype says so.**
    Taken by the author on 25 November, reversing section 9's rule that such a prototype moves to site
    scope and the administrators are notified. His argument: anything shared out of a course stops being
    shared when the course is deleted, and a shared thing outliving its course would be the surprising
    behaviour -- "almost a bug". So the course's prototypes go, whoever else was using them, and the
    questions built on them report themselves broken, exactly as anything else borrowed from a deleted
    course does.

    **What the old rule was actually producing** was neither model. Nothing handled course deletion at
    all, so the rows survived with `courseid` naming a course that no longer existed, while Moodle's
    `remove_course_contents()` had deleted every file in that context -- `file_contextid()` is
    `context_course::instance($prototype->courseid)`, which raises on a missing course, and it is reached
    from `file_areas_for()` at a point *outside* the try/catch that handles bad stored data. So every
    question using that prototype, in any course, died on load with a database exception rather than
    reporting anything.

    **The `course_deleted` event rather than the `before_course_deleted` hook**, on the author's query
    about an aborted deletion: the hook would have the file context still intact, but a deletion that then
    failed would have taken the prototypes with it irrecoverably. By the time the event fires the context
    and its files are gone, so only rows are left to delete -- which is all that is wanted. There is no
    after-deletion hook; `before_course_deleted` is the only one Moodle defines.

    **And the run-time guard had to be fixed for any of this to be legible.** It read
    `empty($question->prototypeid) && empty($question->prototype)`, and neither half distinguishes a
    question that resolved from one that could not: resolution nulls `prototype` on success too, and a
    question whose prototype has gone still has its id. So such a question ran with its own layer and no
    template, failing obscurely instead of reporting *Broken question (missing or duplicate prototype)*.
    Resolution now records that it could not build the chain, and the job runner reads that;
    `initialise_question_instance()` carries the flag to the run-time object for free, and it is never
    stored, because save writes only the columns in `extra_question_fields()` and the identity hash is
    taken with `export_process` set, which skips resolution altogether.

    The three tests were each checked to fail with their subject neutered. Nothing needed cleaning up on
    the development site: 0 of its 121 prototypes had a course that had gone.

36. **One prototype export file, selected by checkbox, and the CodeRunner 5 payload rides along in it.**
    Taken with the author on 27 November, settling the file-format half of what the M5 note left to him
    and superseding the two-format plan of 26 November (*a dropdown offering Moodle 5 or Moodle 6
    format*). The resolved CodeRunner 5 prototype question and the CodeRunner 6 `<prototypeuuid>` /
    `<prototypechain>` travel in **one** file, by the trick the question export already uses one level
    down: each side reads only what it knows and ignores the rest. Only the importer differs, and on 5.x
    there is no importer of ours at all. So there is no format to choose, `legacy_prototype_export` stops
    being "legacy", and the button becomes *Export XML*.

    **The author's argument, and the measurements that supported it.** His case was that compression is
    not worth its cost for prototypes, since a prototype rarely has many descendants. The measurements
    agree and sharpen it: on the development site a whole-library export of course 15's 24 prototypes is
    3137 KB of chain deduplicated against 4106 KB replicated, and the entire 969 KB difference is
    `python3_scratchpad` written five times instead of once, because the ancestors that would otherwise
    repeat are the built-ins and *Site defaults*, which decision 34 already excludes. **But the
    deduplication is not a second format and costs nothing**: it is `chain_transport`'s per-file
    `emitted` state, keyed by the `qformat_xml` object, so a prototype export writing through it gets the
    24% for free. The question "is the compression worth it?" therefore does not arise.

    **What one file costs, recorded because the file is bigger for it:** about 2x. `python3_scratchpad`
    is 245 KB of CodeRunner 5 payload beside 242 KB of chain, and a 24-prototype library export comes to
    roughly 7 MB, which starts to matter against a recipient's `maxbytes`. If that is ever judged too
    much, the minimal distinction is **one checkbox**, not a second format, because the CodeRunner 5
    payload is exactly what the existing emitter already produces.

    **The misnomer was not one yet.** *Export for CodeRunner 5* is accurate today: the file is flattened,
    carries no uuid and no chain, and is one-way. The author's premise -- that a CodeRunner 6 file imports
    into 5.x anyway -- is true of *question* files and documented, but was not true of prototype files
    because there were none. The rename follows this decision rather than preceding it.

    **A prototype file fed to Moodle's own question import on a 6.0 site is tolerated rather than
    prevented**, which the author accepted and thought might even help early in the transition, while
    users are still looking for prototype questions. Decision 34 already established why it cannot be
    diverted cleanly, and that analysis was rediscovered from the code on 27 November and matched it.
    What is added here is the remedy: the payload is recognised in `save_question_options()` and the
    prototype matched **by uuid**, which makes the mistake idempotent -- a version added, not a duplicate
    created, and no name clash -- leaving one stray prototype question per prototype, which already
    renders with the banner saying it defines nothing. That also retires the duplicate-and-clash hazard
    raised against the single format, which had assumed the file would travel the name-keyed legacy
    migration. **`$result->notice` must not carry the explanation:** `importprocess()` returns inside its
    own `foreach` when a question type sets it (`question/format.php:538`), abandoning the rest of the
    file while reporting success.

    **The checkbox is governed by what a recipient needs, not by what the viewer may edit.** Export is a
    read, and the content is already readable: the editor shows a non-admin every field of a site
    prototype, deliberately, and a question export already carries the definitions of non-builtin site
    prototypes -- measured, a question in TestCourse built on `python3_do_extra` carries the site
    prototype `python3`. Gating export on `may_edit()` would withhold nothing while stopping a teacher
    sending a colleague on 5.x the site-level type their questions need, which is the RoboTurtle case that
    raised prototype export in the first place. Today's gate is an accident of the export link living in
    `prototype_actions_cell()`, which returns early for anything not editable with a comment reasoning
    about *deletion*. So: a checkbox wherever exporting produces something worth sending -- none for
    *Site defaults*, since flattened it arrives as a type that defines nothing; one for built-ins, since a
    recipient on an older CodeRunner 5 may lack a type a later release added and `builtin_uuid()` makes
    the 6.0 import a no-op; but *Select all* leaves built-ins out, because every other recipient has them
    and they are the bulk of a library's bytes. *Site defaults*' box is disabled with its reason rather
    than absent, following the Delete button's own precedent on that page.

    **Amended by the author on 27 November, the same day: *Select all* selects all.** The built-in
    exclusion above is withdrawn. His reasoning: the common export is one prototype and its
    descendants, a whole library is rare, and a control that visibly does not do what it says is
    worse than the bytes it would save -- "in the rare event of having to select all prototypes in a
    course, one will have to click every one individually, perhaps 30 secs work that most users will
    never do." So every row with a checkbox is in one toggle group and the explanatory note beside
    the togglers is gone. *Site defaults* is still the one row whose box is disabled, which is about
    the data and not about bulk.

    **The preview was accepted as built** -- a table of rows with a badge each, not a field-level
    diff.

    Three faults in it were reported by the author on the same day and are fixed under M5's import
    entry: *New version* against identical versions (CRLF), "no prototypes" for a file of built-ins,
    and the delete buttons. A fourth, the missing *leaving this page* warning, turned out not to
    belong to this work at all; see below.

37. **A name the file and the library share is a question, not a refusal -- and no import rewrites an
    identifier.** Taken with the author on 10 December, amending decision 34 for the manager's import
    page only.

    **What it replaces.** A prototype whose uuid this site had never seen, on a name this site was
    using, was refused, and a refusal anywhere in a file imported none of it. Decision 34's reasoning
    for that was *the two are unrelated question types that happen to share a name*, and the author
    hit the case where it is false: a server whose `python3_scratchpad` had gone stale -- wrong Python,
    obsolete support files -- could not be repaired from a working export, because the two uuids
    differed.

    **The premise was false in the commonest case, and necessarily so.** `python3_scratchpad` is not a
    built-in in either 5.x or 6.0; it is an add-on prototype each site imported for itself. A
    non-builtin prototype's uuid is minted where it is created (`prototype_repository::create()`
    derives one only for a built-in and otherwise calls `core\uuid::generate()`), and the legacy
    adoption in `prototype_installer::upsert()` passes no uuid, so **every site that migrated the same
    distributed prototype from CodeRunner 5 invented a different identity for it**. Two sites can
    never agree, and the mismatch carries no information at all: not that the types differ, only that
    neither has seen the other's identifier. The migration is where a name-identified world became a
    uuid-identified one, and a random uuid discards the identity 5.x actually had -- `get_prototype()`
    looked up a name.

    Two further arguments, which decided it:

    - **The remedy the refusal offered did not solve the problem.** *Rename one of them* yields a
      second, unrelated type with no descendants, leaving every question on the stale one.
    - **It was the strictest of three doors, and should have been the most permissive.** A restore
      renames on a clash rather than failing (`free_name()`); the question import adopts silently
      because there is nobody to ask; this page shows a plan and waits for an answer, and had
      inherited a rule reasoned for the door with no author at it. Decision 34's refusal stands
      unamended *there*.

    **So the name is a fallback lookup**, and the weaker evidence shows up as a weaker default rather
    than as a refusal: a name match defaults to *leave the copy here as it is* where a uuid match defaults
    to a new version, so an unanswered or unrecognised name match writes nothing. The row says in as many
    words how it was found and names both identifiers, and wears its own badge rather than borrowing
    *New version*. Nothing on this page now refuses a prototype for being hard to identify; the one
    refusal left is a stock copy, which no answer could be laid over.

    **Adopting the incoming uuid was proposed and rejected.** It would have made the author's one-off
    import repair itself, so that next year's release matched by uuid with nothing to ask. His
    objection is decisive: *why is the imported question any more a source of truth than the target?*
    A prototype exported from this library to a dozen other servers is known to all of them by the
    identity this would overwrite, so their imports would begin failing the uuid test instead --
    established identity traded for a private one, and a prototype's identity made to depend on which
    file arrived last. The cost of not adopting is that the same question is asked again next release,
    which is honest: nothing in between established that the two lineages are one. (`prototype_installer`'s
    own `adopt_uuid()` is not the same thing. A built-in's uuid is a pure function of its name and so
    identical on every CodeRunner site, which makes adopting it a move toward the shared identity
    rather than toward one peer's.)

    **Deriving a non-builtin's uuid from its name at migration time** -- the way `builtin_uuid()`
    does, in its own namespace, so that two sites migrating the same distributed prototype agree --
    was raised and left open. It would narrow the problem rather than remove it, since two
    6.0-authored prototypes of one name genuinely can be unrelated; the beta is already deployed; and
    a prototype that came from migration is not reliably distinguishable afterwards.

    **One capability hole was closed with it, and it predates this change.** Both lookups reach site
    scope from a course import -- `find_in_scope_by_uuid()` tries `[$courseid, SITEID]`, and a name is
    unique across a course and the site taken together -- so the prototype matched may be a site
    prototype, which section 8 reserves to an administrator whatever the capability says. `import.php`
    tests `is_siteadmin()` only when the *import* is at site scope, so a teacher holding
    `qtype/coderunner:management` in one course could already add a version to a site prototype
    through the uuid path, and the name fallback would have widened that. The plan now asks
    `prototype_candidates::may_edit()` of the matched row -- the same question the editor asks, so the
    page and the editor cannot disagree -- and where it says no, *add a version* is neither offered nor
    acted on if posted. The other two answers are untouched.

38. **A question import resolves its question type by identifier, then by name, and only then builds
    what the file carried -- within its own course and the site, and never beyond.** Taken with the
    author on 10 December, after he found both faults on this dev site within an hour of each other.
    It amends decision 34's import rules for the *question* door, as decision 37 amended them for the
    manager's.

    **Fault one: a question was pointed at another course's prototype.** A question exported from a
    test course and imported into COSC1X1 kept resolving the test course's `python3_scratchpad` --
    not COSC1X1's own, which 3688 other questions use. `adopt_or_create()` asked
    `find_one_by_uuid()`, whose third step is *the lowest-id match anywhere on the site*. That step
    is right for a restore, where adopting an existing copy beats proliferating them, and its own
    docblock already warned it was "a choice, not a necessity, and worth knowing about before relying
    on it." What had not been weighed against it is decision 35: a prototype is deleted with its
    course, so the imported question would have been broken outright by the deletion of a course it
    had no visible connection to. **A question may use what its own course can see -- its course and
    the site -- and nothing else.** `chain_transport` now asks `find_in_scope_by_uuid()` throughout;
    `find_one_by_uuid()` is untouched, because restore does rely on its looseness.

    **Fault two: the chain was examined even when the question's own prototype had been found here.**
    `import_report()` ran its per-definition loop unconditionally, so a file could be refused over a
    disagreement about ancestors the imported question would never resolve through. The author's two
    examples, both ordinary: two sites whose copies of a type share a parent's *name* but not its
    identifier, and a site that has re-parented its own copy through an intermediate layer that
    resolves to the same settings. His rule, which is the decision: *if I import a question of type
    python3_scratchpad and have my own implementation of it, then it's my responsibility. Warning
    might be OK but outright refusal is not.*

    **So the resolution order is one function, asked by the report and the apply alike**, and a match
    ends it: identifier in this course, identifier at site scope, name in either scope, and only then
    create what the file defined. The name step is not a second identifier but an admission that
    identifiers disagree for reasons that carry no information (decision 37) -- and it is how
    CodeRunner 5 resolved every question for years, since `get_prototype()` looks up a bare name. It
    warns, naming both identifiers, because that warning is the only trace that the two lineages were
    ever distinct.

    **Two refusals survive, and neither is a disagreement.** A question whose identifier the file does
    not define and this scope cannot find -- in practice a **deleted built-in**, since decision 34
    leaves built-ins undefined on purpose to be found by their derived identifier, with *Reinstall
    built-in types* as the remedy. And an ancestor of a prototype that has to be *created* being
    neither carried nor here, which is now asked **only of the layers that will actually be created**:
    one adopted from this library brings its own ancestry, so the file's account of it is never
    consulted.

    **Folding the chain into the question was proposed and dropped.** The author reached for it as the
    fallback when no prototype can be found, and withdrew it on the observation that flattening and
    creating the prototype need exactly the same input -- the carried definitions resolved in memory
    -- so it is a policy choice rather than a last resort, and the wrong one for the common case: a
    course import of fifty questions flattened gives fifty independent questions with the settings
    copied into each and no shared type, where creating the prototype once leaves them all on one.
    Decision 33 stands and nothing here touches it.

    **What the adoptions are keyed by matters more than it used to.** `adopt_or_create()` records each
    adopted or created layer under the identifier *the file* used, so a child created a moment later
    hangs from the layer adopted for its parent instead of being rooted -- and a layer can now be
    adopted by name, under an identifier the file never mentioned.

    One string was retired with the refusal it carried: `importprototypenameclash` becomes
    `importprototypebyname`, a warning. Nothing raises the refusal any more at either door.

39. **Reparenting is two checkbox columns on the reports that already answer "what depends on this".**
    Open item 25, built on 10 December to the author's design. He had originally envisaged a CLI
    script and changed his mind: *"I think it can be done through the prototype manager rather than as
    a CLI script."* The item as recorded had asked for a UI all along -- *a UI that shows what will
    move and a check that the target resolves compatibly* -- so the manager was where it already
    pointed, and the usage report is the page that already knows the answer to "which courses" and
    "which questions". So the selection surface is a checkbox column on each of the two levels and a
    *With selected* button, rather than a listing of its own: whole courses from the usage report,
    named questions from the per-course drill-down.

    **The course level posts course ids, not questions.** A course on the development site holds 3688
    questions of one type, so a hidden field per question would be far past `max_input_vars` and
    unreadable besides. `reparent.php` expands a course selection against the library as it is then,
    which also means the count the preview shows is the count that will move rather than the count
    that was shown when the checkbox was drawn.

    **Only a direct dependant moves**, and this is the rule that needed deciding. The usage report
    lists questions that depend on a prototype *through its children* -- that is what its *via* column
    is for -- and those are not questions "of this type": moving one would take it off the child its
    author chose, which is a different operation and never the one meant. So such a row gets no
    checkbox, and a posted one is reported as withheld rather than skipped in silence.

    **Every stored version of a question moves, not only the latest.** The report shows one row per
    question because that is how an author counts them, but settings are stored per version and the
    older rows point at the source too. Moving only the latest would leave a question half on each
    type, and deleting the source afterwards -- which is the point of the exercise -- would then break
    the question's own history. Attempts are not pinned to a prototype version (decision 11) and
    reviewing an old attempt already resolves against the current prototype, so moving the history
    changes nothing a reader of it could see. One transaction for the lot.

    **The capability is the question's course, not the prototype's.** Managing the type some questions
    use is not permission to change them, which is the rule `questions.php` already applied before
    listing a course at all; `reparenter` asks it per bank. A course the viewer may not manage is one
    the report had already lumped into its anonymous row, so a tickable row is a named row -- asked
    explicitly all the same, so that a later change to what the report names cannot quietly make a
    course tickable.

    **"A check that the target resolves compatibly" is a warning and cannot be a gate.** Two reasons,
    and the second is decision 34's. Every reparenting changes *something* or there would be no reason
    to do it, so a test for equality would refuse them all. And whether a question still runs
    afterwards depends on the sandbox, which is outside anything CodeRunner holds -- the same argument
    that killed the version-ordering test. So the preview tables the resolved settings that differ and
    points at the bulk tester, which is the only thing that can answer the question it raises. The
    collected fields are compared as their layers' contributions in chain order, since `get()` rightly
    refuses them a single value; a question's own overrides are not consulted, because an override wins
    either way and naming it would be noise.

    **What the browser test caught that the unit tests could not.** `reparent.php` called
    `optional_param()` with two arguments, which is a fatal error on the first request to the page.
    Eleven unit tests over `reparenter` passed throughout, because they exercise the class and never
    load the page. Worth remembering as the shape of this plugin's risk: the logic is testable in
    PHPUnit and the four scripts that drive it are not.

40. **An identifier names one prototype per site, and a restore never adopts one across courses.**
    Taken with the author on 11 December, after a long argument in which two earlier proposals of
    mine were abandoned. **Built the same day**, in four commits: the name rule, the import doors'
    fork, the restore rule, and the index with its repair script.

    **What enforcing it found, which is the argument for enforcing it.** `split_builtin()` inserted
    the stock copy carrying the built-in's identifier *before* reassigning the edited row's, so two
    rows held one identifier for the rest of the transaction. The end state was always right, which
    is why nothing had ever noticed -- and why reading the end state, as I did when I told the author
    the split preserved uniqueness, was not enough. The index rejected the insert and twelve tests
    went red at once. The fix is an ordering swap inside the existing transaction. A constraint that
    finds a four-month-old latent fault on the day it is added has paid for itself.

    **The repair is a script and not an upgrade step**, at the author's request: it makes one of two
    copies a separate question type, which is a deliberate act and belongs to someone who can see
    what they are agreeing to. `cli/make_uuids_unique.php` reports by default and changes nothing
    without `--execute`. What the upgrade does is *refuse to proceed* when duplicates exist, naming
    the script -- because an `ADD UNIQUE INDEX` that fails on its own stops the whole site and says
    nothing about the remedy. Run on all three of the author's servers on 11 December: the two test
    servers were clean, and this development site had one pair, `python3_scratchpad_old` in courses 6
    and 27, from the author's own import testing.

    **Two tests changed premise rather than being repaired.**
    `test_finding_by_uuid_returns_every_copy` asserted that one identifier may have several holders,
    which is what this outlaws; it now asserts the opposite and exercises both branches of
    `identifier_for_new_copy()`. And the two tests of the repair itself drop the index first, which is
    not a way round the constraint but the schema the repair exists for -- a site upgrading to the
    release that adds it, which by definition does not have it yet.

    **The rules.**

    - A prototype's uuid is **unique site-wide**, enforced by a unique index and not by convention.
      Where a restore or an import would introduce a second row holding an identifier already on the
      site, the new row takes a **fresh** identifier instead, and from that moment it is a different
      question type -- which is what it in fact is, since the two can be versioned apart.
    - A prototype's **name** is unique within the scope that can see it, which `name_clash()` already
      enforces for a course plus the site and, for a site prototype, everywhere. One case is added:
      when creating or importing into course C, a name is taken if any prototype of that name is
      **referenced by a question in C's banks**, wherever that prototype lives. That is the case that
      lets one course hold its own X while its questions use another course's X, and it is the state
      a backup cannot represent.
    - **On restore, a course-scope prototype is never adopted across courses.** Site scope adopts, as
      before. A prototype the backup says belonged to the course being restored is created in it; one
      the backup says it borrowed is created in it as well, as that course's own copy with a new
      identifier.

    **Why the capability gate was rejected.** Moodle's own answer to this problem is in
    `restore_move_module_questions_categories` (`restore_stepslib.php:5569-5637`): it repoints a
    question reference to the original bank when same-site and `mod/qbank:view` holds on it, and
    otherwise copies, leaving the duplicates behind. Copying the rule looked attractive for a day. The
    author killed it in one line: **full course restores are normally done by sysadmins, for whom
    `may_use_course()` is not a meaningful question.** A site administrator holds every capability in
    every course, so the gate is unconditionally true in exactly the case that matters -- a
    whole-server migration -- and the rule degenerates to *always adopt*. Core gets away with it
    because its gate is about a teacher restoring one activity, where it was never load-bearing.

    **What replaced it.** The capability asks *may this user create this relation?* when the question
    is *did this relation exist before?* -- and the backup already answers that, since the prototype
    record carries the owning `courseid` from the source site. Using it makes the outcome a fact about
    the backup rather than about who is restoring, which is the property the capability could never
    have.

    **The author's two corrections, which decided the shape.** First, **borrowing is not reflexive**:
    an author in A may hold rights in B while nobody in B holds rights in A, so an ownership flip
    during a restore does not merely move a relation, it can manufacture one in a direction no author
    could have created. Second, **adoption is not forced by site-wide uniqueness** -- forking with a
    fresh identifier preserves it equally. Both of my earlier proposals assumed otherwise.

    **What this retires, which is the point of it.** The *unclaimed flag* and its claim pass, proposed
    on 10 December and abandoned here. Ownership transfer between courses. Version reconciliation
    across backups. Restore-order effects. Cross-course couplings manufactured by restore. And the
    independent-importers hole, which has no fix under any adopting rule: a uuid on the target may
    belong to a course that merely imported the same upstream file, and nothing can distinguish that
    from a shared lineage, because course identity does not survive a site boundary.

    **The cost, which is real and was accepted knowingly.** A whole-server restore of three courses
    sharing a 24-prototype library leaves up to 72 rows and the sharing is gone. Rebuilding it is
    bounded but not free: reparent each course's questions onto the copies to keep and delete the
    rest, which is decision 39's tool and roughly two dozen operations per course, once, after a
    server migration. Accepted on the author's grounds that sharing is not the norm, that custom
    prototypes are not the norm for most sites, and that Moodle itself tolerates leftover copies
    rather than reconciling them.

    **This is also a correction of the implementation to the spec.** Section 9 already said a
    prototype is adopted when one of its identifier is *available where the restored questions will
    live*, which reads as scope. `find_one_by_uuid()`'s third step searches the whole site and so
    exceeded it; the same step is what pointed an imported question at another course's prototype
    (decision 38). What decision 38 says about restore relying on that looseness is narrowed by this:
    the parent lookups during a restore may still want it, and whether it can go altogether is a
    question for whoever implements this rather than one settled here.

    **Not decided, deliberately.** No migration: this development site holds the only duplicated
    identifier anybody knows of -- `python3_scratchpad_old`, course 27 at v3 and course 6 at v4, from
    the author's own import testing -- and the other sites have had no significant prototype activity,
    so the index is preceded by a one-row repair rather than by a migration. The wording of the
    rename markers, and what the library page shows about forked and renamed prototypes, were settled
    in principle -- a fork and a conflict rename must both be visible to a teacher rather than only
    discoverable -- and left unsettled in detail. **Settled and built on 12 December**, as follows.

    **A conflict rename on restore is marked with a word, not a number.** `python3 (restored)`,
    through `name_for_restored_copy()`, with `free_name()`'s numeric suffix still the fallback for
    the second restore of the same course. The restore is the one door at which nobody is watching
    when the rename happens, so the name is the whole of what the library can say about it: an
    author meeting `python3 (2)` is left to guess whether they made it. The manager's import keeps
    the bare numeric suffix deliberately, because its preview shows the author the exact name the
    copy will take *before* they agree to it, which is the telling a marker would otherwise supply.
    `(stock)` is the precedent, and `backup_restore_test` already had a test asserting the old name,
    so the change is one assertion rather than a new scenario.

    **A fork has to be recorded, because nothing else can show it.** The identifier a forked copy
    takes is random, so afterwards two rows of one name in two courses are indistinguishable from
    two question types written independently -- and an identifier is not a thing a teacher can read
    off a page anyway. So `local_coderunner_manager_prototypes` gains a nullable
    `forkedfromuuid`: the identifier the row arrived with and could not keep. The library prints it
    beside the name as *an independent copy of X in C*, in the muted-note idiom the remote-parent
    note already uses, with the four-sentence consequence in a help icon rather than on the row.

    **It is written inside `restore_prototype()`, which is the point of doing it there.** That
    method is the one door every prototype created from another site's description passes through --
    the course restore and both import doors, by way of `chain_transport::create_from_definition()`
    -- and it already applied `free_name()`, so identity and naming are now decided in one place.
    Both callers used to replace the uuid *before* calling, which left the displaced identifier
    known only to the caller and so unrecorded; moving the rule inside makes an unrecorded fork
    impossible rather than merely unlikely, and retires `chain_transport::identifier_for_new_copy()`,
    which was a one-line wrapper. The repair script records it too: a row
    `make_uuids_unique()` re-identifies is the same event arriving late.

    **Not carried in a backup or an export**, which is the one choice here that looks wrong and is
    not. The marker names an identifier *on this site*; carried to another site it would name
    nothing. And it is not needed there: each fork records itself as it happens, so a whole-server
    restore of three courses sharing a library produces correct notes on all 72 rows without any of
    them travelling. What this does mean is that rows re-identified before the column existed carry
    no marker and cannot be given one -- including this development site's own
    `python3_scratchpad_old`, repaired on 11 December, since nothing recorded which pair it was.

    **Deliberately not recorded: the import's *add as a new question type* choice.** That path
    generates its own identifier before calling, so it records no fork, and the author chose it on a
    page that said what it would do. A record exists to supply a telling that nobody received.

    **No Behat for it, by the suite's own rule**: the note is one server-rendered cell, it crosses no
    page, no JavaScript and no attempt, and a fork cannot be set up as data -- the generator takes
    registry fields and `forkedfromuuid` is a column of the prototype row, so a scenario would have
    to make one through a restore, which Behat cannot drive. What a browser test would have bought
    was bought instead by rendering the real page against the development database with a row
    marked by hand: all three limbs -- a course holder, a site holder, and a holder since deleted --
    render, the help popover carries the explanation, and the row was reverted afterwards. The
    editor page says nothing about a fork, which is a possible follow-up and not part of this.

    **One stale docblock found in the writing**, worth the mention because it is the second of its
    kind from decision 40: `find_by_uuid()` still said *the identifier is not unique on a site: a
    restore or import that cannot use the original creates a copy carrying the same one*, which is
    exactly what the unique index now forbids. Its name and shape are kept -- every caller asks it
    as *does the site hold this* -- and the test's own docblock said the same thing while its name
    said the opposite.

41. **Duplicating a prototype is a library action that opens the editor, not a write.**
    Asked for by a user on 14 December 2026 -- how do I make a variant of a question type? -- and
    taken with the author the same day. The two shapes considered were his: a *Duplicate* icon on
    the library row, and a third *Save as new prototype* button in the editor beside *Save as
    draft* and *Save as new version*.

    **The icon won, but it writes nothing.** It links to `edit.php?copyfrom=N`, which opens a
    *creation* filled from the source's current version: name pre-set to `X (copy)`, scope menu
    live, *What changed* pre-set to `Copy of X`, the support files seeded into the draft area.
    Nothing exists until the author saves. That buys three things a direct write could not. The
    name and the scope are decisions, and this is the form that already asks for both and already
    enforces the name rules. A mis-click costs nothing. And it reuses the existing create path
    rather than adding a second way to make a prototype.

    **Against the editor button**, which is otherwise attractive because an author may realise
    mid-edit that they want a copy: a third save button is murky exactly where the editor is
    already subtle. With an unpublished draft outstanding, does the draft go to the copy or stay
    with the original? Does the copy start at version 1 or inherit the history? Every answer needs
    explaining on a page that already asks the author to hold two save modes in mind. It remains
    available later over the same back end if it is wanted.

    **A copy is a sibling, not a child.** It takes the source's parent, so it starts identical and
    independent. A *child* is the other thing an author might mean and is already available
    through *New prototype*; it is what the documentation recommends for customising a built-in,
    because a child goes on following the original. Duplication is for diverging, and the intro on
    the copy page says so and names the alternative.

    **What travels:** the current version's overrides, summary, documentation and support files.
    Not the version history -- the copy starts at version 1 -- and not an unpublished draft, since
    the row the author pressed Duplicate on shows the published version. The copy gets its own
    identifier and records the source's in `forkedfromuuid`, so the library's row says *an
    independent copy of X*: the vocabulary built on 12 December, describing the same fact.
    *Site defaults* is the one row with no Duplicate, since a second one cannot exist.

    **Three faults the build found, none of which a unit test would have.**

    - **The help icon was noise.** A `?` beside the icon on every row is 42 of them down the
      development site's library. The explanation belongs once, on the page where the decision is
      made, so it is an intro notice on the copy form instead.
    - **`create()` had no commit message**, so *What changed* was pre-filled on the form and
      silently discarded on save. It takes one now, which is worth having for any created
      prototype and is the only place a copy's provenance is visible once it has been renamed.
      Found by driving the real page and reading the row that came out, not by reading the code.
    - **An exported prototype could not be re-imported as a copy**, which is what the user had
      tried first and is a reasonable thing to try. `prototype_import` has offered *add as a new
      question type* all along, but the preview returned early on an `UNCHANGED` row and showed no
      choices at all, so an export-and-reimport round trip appeared to do nothing whatever. The
      row now carries the choice, with *skip* still the default; *add a version* is not offered,
      since a version identical to the current one is history saying nothing happened.

42. **Moving and deleting the questions of a question type are two more verbs on the per-question
    selection, and both are core's own operation underneath.**
    Asked for by the author on 1 January 2027, after restoring a 2025 course and finding 1635
    questions whose CodeRunner 5 question type no longer existed anywhere. Reparenting them needed
    a prototype of the missing name to exist first, purely as a handle -- *"the hack of creating a
    type just as a handle"* -- and then left the real question unanswered: what to do with a
    thousand questions of a type nobody wants. He framed it as the general case rather than the
    particular one, CodeRunner 5 having made missing-prototype questions easy to accumulate and
    CodeRunner 6 making them rare.

    **The question bank browser was considered and set aside.** It can already select by question
    type -- including a type that does not exist -- and filter by unions of criteria, and it has
    *Export CSV* and *Export JSON* buttons, so one more button looked like the cheap route. It is
    not, and the reason is that its buttons are cheap *because they are read-only*:
    `amd/src/questionbrowser.js` builds a blob and downloads it, with no server round trip, no
    sesskey, no selection protocol and no capability check on a write path. A *Move* there would
    have meant building plan, confirm, apply and two capability checks inside a read-only browsing
    tool that has no checkboxes. The manager's two report pages already have every one of those.
    The browser is also single-context, where the manager's usage report spans courses -- so for
    the abandoned-type case it is the *less* capable surface, not the more.

    **Only the per-question page carries them**, which the author settled on 2 January 2027 after
    seeing them on both. On the course-level report a tick means a whole course, and that is wrong
    for each verb for its own reason: a selection spanning courses has no sensible single
    destination bank, since moving one course's questions into another's is of questionable value
    and liable to confuse; and a course's tick says nothing about which of its questions depend
    through a child question type, so a *delete* there would silently leave some behind with nothing
    on the page to say which. The per-question page shows exactly which those are, by giving them no
    checkbox. The course-level report keeps the type change alone, which is what it had.

    **Delete is a verb here rather than a trip through a bin category.** The author's first plan
    was to offer only *Move to*, and leave deletion to the question bank's own bulk delete, on the
    grounds that reimplementing deletion would be less safe. That rested on a premise worth
    checking, and checking it overturned it: the protection is not in the bank's UI. It is in
    `question_delete_question()` in `lib/questionlib.php`, beneath every caller, and
    `qbank_deletequestion`'s helper adds only a loop and a confirmation string over that call. So
    the long way round bought no safety and cost an author two tools and a bin category.

    **Neither verb goes through a qbank plugin.** `qbank_bulkmove`'s helper turned out to wrap
    `question_move_questions_to_category()` in exactly one thing, a per-question
    `question_require_capability_on($question, 'move')`, which is what the core function's "callers
    have to do other work" docblock amounts to. Doing that one thing here means nothing is skipped,
    and it keeps both verbs on plain questionlib, which -- unlike a qbank plugin -- an administrator
    cannot disable. `version_deleter` in the question type already set this precedent for the delete
    side, calling `question_delete_question()` directly behind a capability check.

    **Deleted and hidden are reported separately**, because core does not distinguish them in its
    return: `question_delete_question()` is void, and hides the version rather than deleting it when
    `questions_in_use()` claims it. So each entry's surviving versions are read back afterwards, and
    both the preview and the summary say which questions core will keep. A run that deletes fewer
    than were selected has not failed; it has found attempts. Worth knowing about what counts as use:
    a teacher's preview does not, neither in core's check -- `question_engine::questions_in_use()`
    returns false when handed no qubaid condition, and `quiz_questions_in_use()` passes
    `preview = 0` -- nor in fact, since `question_delete_question()` deletes the previews on its way
    out.

    **A warning about random draws was built, and then dropped.** `questions_in_use()` never
    consults `question_set_references`, so a question a *random* slot draws from by category is not
    in use: core deletes it, the pool silently shrinks, and moving it out of the bank does the same.
    Both previews named the affected slots for a day, by category scope alone, and it worked -- on
    the development site it fired on real data first time, naming a drill quiz whose pool two of
    three selected questions were in. The author dropped it on 2 January 2027 for two reasons, and
    both are better than the feature. **Moodle does not warn here**, so warning in the manager and
    not in the question bank makes the two disagree about the same question, which is a worse
    confusion than the one it prevents. And **by category alone it is useless where it matters**:
    a course that selects randomly by tag from the whole course -- which is how these are often
    written -- puts every question in the course in scope, so every question would carry the
    warning and the warning would mean nothing. Matching tags as well would narrow it, but only by
    building a second, larger definition of "in use" that core does not share. The right answer is
    to leave the question where core leaves it.

    **The destination chooser is core's, after two goes at our own.** A hand-built menu came to
    **233 option groups of one category each** on a real course, because every quiz owned its own
    category tree before banks became modules and a restore brings every one of them along -- 917
    such categories against 1051 in real banks on this site. Restricting it to real banks cut that
    to two groups and 197 categories, which rendering showed was still an unreadable flat
    alphabetical list -- *"a huge apparently random list of categories"*. So the chooser is now
    `\core_question\output\question_category_selector`, which is what the question bank's own
    *Move to* uses: grouped under the bank, indented by the tree, counted, and enhanced into a
    search-by-name field by `core/form-autocomplete` exactly as `qbank_bulkmove`'s modal enhances
    the same component. It lives in `core_question` and not in a qbank plugin, so the
    no-disableable-dependency rule above survives. Its menu is named `selectcategory` and its option
    values are `"categoryid,contextid"`, which the page parses.

    Core's modal was looked at first and not reused: it binds to the bank's own markup -- a table
    with `id="categoryquestions"`, checkboxes with `id^="checkq"`, a trigger matching
    `.bulkactions button[name="move"]` -- reads the selection from the DOM itself, and moves through
    a web service, so adopting it would have meant imitating another plugin's internal selectors and
    giving up the plan-and-confirm step. Taking the one component it renders, and keeping our own
    flow around it, gets the UI without the coupling.

    **Which banks are offered was got wrong once.** The first version listed only the banks of the
    courses the selection was already in, reasoning that gathering an abandoned type's questions is
    a job within a course. The author tried it and found the hole: *"In the test I just did, all
    questions were in one bank and there was no way for me to move them to another bank."* Most
    courses have one bank, so most of the time the chooser offered nowhere to go. It now asks core
    -- `question_bank_helper::get_activity_instances_with_shareable_questions()` with
    `moodle/question:add`, the call `qbank_bulkmove` builds its own bank list from -- so the list is
    bounded by permission rather than by a rule of ours, and the selection's own bank is listed
    first. That also retired a rule of our own about what counts as a bank: core's helper returns
    only activities that publish questions, so the category trees every quiz owned before banks
    became modules stay out without this code knowing they exist.

    **The cost, which is not hidden.** Every category of every permitted bank goes into one `select`
    for the autocomplete to filter: 13 banks, 1064 categories and a 149KB page on the development
    site, as admin. Core never pays that, because its modal holds the current bank and fetches the
    others over AJAX through `core_question/question_banks_datasource` as the author types. 1064 is
    fine; a site with hundreds of banks would not be, and the answer then is a second filter or
    core's lazy datasource, which is the AMD work this deliberately avoided. Left as it is until a
    site complains.

    **The button says *Move to...*, not *Move to another bank...*,** which is what it said for a day.
    The destination is a category, and it can be a category of the bank the questions are already
    in, so naming the bank in the label promised something the verb does not do and hid something it
    does. The page title and the breadcrumb carried the same implication and changed with it.

    Also worth remembering: `html_writer::select()` wants option groups as a *list of one-entry
    maps*, ignoring the outer key and reading `key($label)` as the heading, which is the trap the
    harness note records from 11 December. The first menu here walked straight into it, and the
    memory is what caught it before a page load did.

    **Withholding a child type's questions is settled, and the reason is the label.** It was raised
    as an open question -- decision 39's reasoning justifies it for reparenting but not obviously for
    these two, since deleting a question does not take it off the type its author chose -- and the
    author settled it on 2 January 2027: *"The instructions say 'With selected' and they're not
    selected."* The button names the rule. A row with no checkbox is not selected, so no verb acts
    on it, and that is the whole argument.

    **The manager's Behat tests live in the question type, and that is the rule rather than a gap.**
    Recorded here because the previous note had it as an omission. The manager is a separate plugin
    but conceptually a support library for the question type: there is no clean boundary between
    them -- question editing is the question type's feature built largely out of the manager's
    component -- and an author sees one thing called CodeRunner. Behat mimics what an author does,
    so a feature exercising the manager's pages belongs in `qtype_coderunner/tests/behat`, and the
    manager deliberately has no Behat directory of its own.

    `tests/behat/move_and_delete_questions.feature` is where these two verbs are exercised: eight
    scenarios over one course, two question banks and five questions -- the listing, the verbs being
    on the per-question page only, each verb confirmed and each cancelled, the empty selection, and
    *Select all*. Four runs to green, and three of the four failures were the feature's rather than
    the code's. Each was avoidable by reading something already in the tree, which is the lesson
    worth keeping.

    - **Built on the `python3` built-in**, so every scenario died on `require_capability`. A built-in
      is a *site* prototype, so these pages scope themselves to the site course and ask for the
      management capability there, which a course teacher has nowhere. A course-scoped type is both
      the fix and the case the verbs exist for, and `prototype_deletion.feature` had it right
      already.
    - **`I follow "Course 1"` clicked the breadcrumb** and landed on the course page -- the
      faildump's `<title>Course: Course 1` said so at once. The report's course cell holds the
      *shortname* and wants clicking inside the table, which `prototype_usage_report.feature` has
      done since December: `I click on "C1" "link" in the "table.table-sm" "css_element"`.
    - **The autocomplete suggestion needed core's count** (`Category B (2)`), and **Cancel is a link**
      styled as a button on these confirmation pages, so `I press` found it and could not press it.

    A run is cheap -- 20 seconds of Behat and about three minutes of wall clock including container
    setup -- with `BEHAT_TAGS=questionverbs`, `BEHAT_PARALLEL=1` and `BEHAT_RERUNS=0`, so that a
    failure is a failure rather than a retried pass.

    **Select all, and why the page is now paginated.** *Select all* arrived with these verbs, the
    two report pages never having had it -- it mattered less while a whole course could be ticked
    with one box. It then ticked every row, which on this site is 2488 checkboxes in one course and
    3688 in the course decision 39 cites, and the first post carries one `entries[]` field per ticked
    box against a `max_input_vars` of 5000. Past that PHP drops the surplus *silently*, and a verb
    would move or delete whichever subset survived and report success.

    Core's question bank turns out to have the very same mechanism -- its bulk delete parses one
    `q<id>` variable per selected question -- and nothing protects it but pagination:
    `DEFAULT_QUESTIONS_PER_PAGE` is 100 and the *Show all* link is capped at
    `MAXIMUM_QUESTIONS_PER_PAGE`, 4000 against the limit's 5000. (Its *move* is immune either way,
    going by web service with the ids in a JSON body. And the cap is on the generated link only:
    `qperpage` is read with a bare `optional_param` and never clamped, so core is guarded by
    convention rather than by a guard.) So the page is paginated the same way, which bounds the post
    and makes *Select all* mean what it means in the bank -- the rows on this page. The author's
    view, 2 January 2027: *"I find pagination annoying, but it avoids a very confusing or even
    disastrous outcome of moving or deleting only some of the selected questions."* Unlike core the
    parameter is clamped, since here the cap is the protection.

Decision 7, below, is retained for its analysis.

7. **~~Does 6.0 pin attempts to prototype versions?~~** Settled as decision 11: no.

   The original analysis is kept below because it records what deferring costs and what adding it later involves. The cost of pinning is spread across four milestones, not just M4, which is why deferring it saves more than its description suggests:

   | Milestone | Exists only because attempts are pinned |
   | --- | --- |
   | M4 | `_prototypeversions` written in `start_attempt()`; read in `apply_attempt_state()`; resolution against recorded rather than current versions; regrade detection and refresh on the undocumented convention of section 2; the guard unit test including `start_based_on`; the "missing value means version 1" rule for pre-6.0 attempts |
   | M5 | `recode_response()` rewriting prototype ids inside `_prototypeversions`; backup carrying each prototype's whole version history rather than just its current version; restore merging missing versions into an existing prototype's history |
   | M6 | the entire push-to-attempts-in-progress feature: the publish page's affected-attempts count and quiz chooser, the bulk `question_attempt_step_data` update, and the test that an attempt picks up the new version on its next action |
   | M8 | the prune script's scan of `question_attempt_step_data` for every version named in any `_prototypeversions` |

   What does **not** change either way: the versions table and change history, which design section 9 wants for viewing, comparing and restoring earlier versions regardless; and the resolved-settings cache, whose key is the chain of version ids in both cases, with the same never-goes-stale property.

   The behavioural cost of deferring is nil against today: without pinning, editing a prototype immediately affects in-progress and finished attempts, which is exactly current behaviour (design section 3), and reviewing an old attempt already shows the current prototype.

   The forward path is clean. The notes already establish that a missing `_prototypeversions` means the earliest version; in 6.1 the rule becomes "missing means resolve against current", so 6.0-era attempts keep behaving as they did and only new attempts pin. No backfill.

   The one real cost of deferring: 6.0's backup would carry only each prototype's current version, so 6.1 would have to extend the backup format to carry history and handle restoring a 6.0 backup that lacks it. That is one versioned format change, and the format is already versioned through `backup_release_compare()`.
