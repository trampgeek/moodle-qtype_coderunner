<?php
// This file is part of CodeRunner - http://coderunner.org.nz
//
// CodeRunner is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// CodeRunner is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with CodeRunner.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Carrying a prototype chain in a question's Moodle XML.
 *
 * @package   qtype_coderunner
 * @copyright 2026 Richard Lobb, The University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_coderunner\v6;

use local_coderunner_manager\prototype;
use local_coderunner_manager\prototype_repository;

/**
 * The prototype chain that travels with a question in Moodle XML.
 *
 * There is one Moodle XML format and it is Moodle's own (decision 32). A
 * question carries its prototype's uuid in `<prototypeuuid>`, and the
 * definition of each prototype in its chain is written **once per file**, in
 * the first question that needs it, inside `<prototypechain>`. Questions later
 * in the file that share the chain carry the uuid alone, which is what keeps a
 * large export from repeating python3_scratchpad's 150 KB of support files once
 * per question.
 *
 * Both elements are invisible to CodeRunner 5, which reads only the names in
 * its own `extra_question_fields()`, so the same file still imports there.
 *
 * **Why the state is keyed by the format object.** An export writes one file
 * through one `qformat_xml` instance, calling `export_to_xml()` once per
 * question, and the question type instance behind those calls is the single one
 * `question_bank::get_qtype()` hands out for the whole request. So the format
 * object is the only thing that identifies "this file", and an entry's life is
 * the life of the export that made it.
 */
class chain_transport {
    /** @var \SplObjectStorage per-file state, keyed by the qformat object. */
    private static ?\SplObjectStorage $files = null;

    /**
     * The elements a question adds to its Moodle XML for its prototype chain.
     *
     * Empty for a question with no prototype: a legacy prototype question, or
     * one whose prototype could not be resolved, both of which travel on the
     * name in `coderunnertype` as they always did.
     *
     * @param object $question the question being exported, with its options.
     * @param \qformat_xml $format the format writing the file.
     * @return string the XML, or '' if there is nothing to write.
     */
    public static function write_for(object $question, \qformat_xml $format): string {
        return self::write_for_prototype((int) ($question->options->prototypeid ?? 0), $format);
    }

    /**
     * The same elements, for a caller that has a prototype rather than a
     * question.
     *
     * {@see \qtype_coderunner\v6\prototype_export} is that caller: a prototype
     * export carries its chain exactly as a question does, and goes through
     * here so that the per-file deduplication is the same state. A library
     * export whose prototypes share an ancestor writes that ancestor once,
     * which is where the saving in decision 36 comes from.
     *
     * @param int $prototypeid the leaf of the chain, or 0 for none.
     * @param \qformat_xml $format the format writing the file.
     * @param prototype_repository|null $repo the repository to read through.
     * @param int[] $selectedids the prototypes the author asked for by name,
     *      whose built-ins travel rather than being left to the far side. A
     *      question export passes none: see {@see definitions_for()}.
     * @return string the XML, or '' if there is nothing to write.
     */
    public static function write_for_prototype(
        int $prototypeid,
        \qformat_xml $format,
        ?prototype_repository $repo = null,
        array $selectedids = []
    ): string {
        if ($prototypeid === 0) {
            return '';
        }

        $repo ??= new prototype_repository();
        $leaf = $repo->get($prototypeid);
        if ($leaf === null) {
            return '';
        }

        $expout = "    <prototypeuuid>{$leaf->uuid}</prototypeuuid>\n";

        $definitions = self::definitions_for($prototypeid, $repo, $selectedids);
        $state = self::state_for($format);
        $towrite = [];
        foreach ($definitions as $definition) {
            if (isset($state->emitted[$definition->uuid])) {
                continue;
            }
            $state->emitted[$definition->uuid] = true;
            $towrite[] = $definition;
        }
        if ($towrite) {
            $expout .= self::write_definitions($towrite, $format);
        }

        return $expout;
    }

    /**
     * The definitions a chain needs to travel, root first.
     *
     * Root first because an import creates parents before children, and the
     * file's order is the only ordering it has.
     *
     * **A built-in is excluded where it is an ancestor, and carried where it
     * was asked for.** Decision 34 excludes it so that a receiving site does
     * not acquire a second copy of a built-in it already has as an incidental
     * ancestor -- it is found there by uuid, which is derived from its
     * canonical name and so is the same on every site. That was never meant to
     * make a built-in unexportable *on purpose*, and while it did, the
     * exporter could not produce the one file the built-ins most need to be
     * written to: `db/builtin_PROTOTYPES.xml` is the definition of the
     * built-ins, and a prototype export is what it is to become. So the
     * selection is passed down from {@see prototype_export::file_for()}, which
     * is the only caller that has one, and a built-in in it travels whole.
     *
     * *Site defaults* is excluded either way, and is not selectable: each
     * site's copy has its own random uuid, so it is found on the far side by
     * its flag alone and a carried copy could only ever be a duplicate.
     * `export.php` refuses it before this is reached.
     *
     * @param int $prototypeid the leaf of the chain.
     * @param prototype_repository|null $repo the repository to read through.
     * @param int[] $selectedids the prototypes the author asked for by name.
     * @return array of definition objects, root first.
     */
    public static function definitions_for(
        int $prototypeid,
        ?prototype_repository $repo = null,
        array $selectedids = []
    ): array {
        $repo ??= new prototype_repository();
        $definitions = [];
        $selected = array_flip($selectedids);

        foreach ($repo->chain_prototypes($prototypeid) as $prototype) {
            if ($prototype->issitedefaults || ($prototype->builtin && !isset($selected[$prototype->id]))) {
                continue;
            }
            $version = $prototype->currentversion;
            if ($version === null) {
                // A prototype with no current version resolves to nothing and
                // cannot be described. The questions below it are already
                // broken here and travel equally broken, which is honest.
                continue;
            }
            $parent = $version->parentid === null ? null : $repo->get($version->parentid);
            $definitions[] = (object) [
                'uuid' => $prototype->uuid,
                'name' => $prototype->name,
                // The exporting site's version number, which is that site's
                // own counting and no authority here. It travels so that a
                // warning about a local copy holding different settings can
                // name both, which decision 34 asks for: version order says
                // nothing about whether a question will run, so the number is
                // there to be read by a person, not compared by the code.
                'version' => $version->version,
                'parentuuid' => $parent?->uuid ?? '',
                'parentissitedefaults' => $parent?->issitedefaults ? 1 : 0,
                'overrides' => json_encode($version->overrides->to_array()),
                'summary' => $version->summary,
                'documentation' => $version->documentation,
                'documentationformat' => $version->documentationformat,
                'files' => $repo->version_files($prototype, $version->id),
            ];
        }

        return $definitions;
    }

    /**
     * Write the `<prototypechain>` element.
     *
     * @param array $definitions the definitions to write, root first.
     * @param \qformat_xml $format the format writing the file.
     * @return string the XML.
     */
    private static function write_definitions(array $definitions, \qformat_xml $format): string {
        $expout = "    <prototypechain>\n";
        foreach ($definitions as $definition) {
            $expout .= "      <prototype>\n";
            $expout .= "        <uuid>{$definition->uuid}</uuid>\n";
            $expout .= "        <version>{$definition->version}</version>\n";
            $expout .= "        <name>\n" . $format->writetext($definition->name, 5) . "        </name>\n";
            $expout .= "        <parentuuid>{$definition->parentuuid}</parentuuid>\n";
            $expout .= "        <parentissitedefaults>{$definition->parentissitedefaults}"
                . "</parentissitedefaults>\n";
            $expout .= "        <overrides>\n" . $format->writetext($definition->overrides, 5)
                . "        </overrides>\n";
            $expout .= "        <summary>\n" . $format->writetext($definition->summary, 5)
                . "        </summary>\n";
            $expout .= '        <documentation format="' . $definition->documentationformat . "\">\n"
                . $format->writetext($definition->documentation, 5) . "        </documentation>\n";
            if ($definition->files) {
                $expout .= "        <files>\n";
                $expout .= $format->write_files($definition->files);
                $expout .= "        </files>\n";
            }
            $expout .= "      </prototype>\n";
        }
        $expout .= "    </prototypechain>\n";

        return $expout;
    }

    /**
     * Read what a question's XML says about its prototype chain.
     *
     * Any definitions the question carries are remembered for the rest of the
     * file, because the file carries each chain once, in the first question
     * that needs it; a later question sharing the chain has the uuid alone.
     * Moodle parses a file in document order in one pass, so by the time such a
     * question is read its definitions have been seen.
     *
     * What comes back is the question's own chain, root first, which is then
     * carried on the question object itself: `save_question_options()` is given
     * no format object, and the chain has to reach it.
     *
     * @param array $data the question's parsed XML.
     * @param \qformat_xml $format the format reading the file.
     * @return array{uuid: string, chain: array}|null null if the question
     *      names no prototype, which is how a CodeRunner 5 file arrives.
     */
    public static function read_for(array $data, \qformat_xml $format): ?array {
        $state = self::state_for($format);

        foreach ($format->getpath($data, ['#', 'prototypechain', 0, '#', 'prototype'], []) as $prototype) {
            $uuid = $format->getpath($prototype, ['#', 'uuid', 0, '#'], '');
            if ($uuid === '' || isset($state->definitions[$uuid])) {
                continue;
            }
            $state->definitions[$uuid] = (object) [
                'uuid' => $uuid,
                'version' => (int) $format->getpath($prototype, ['#', 'version', 0, '#'], 0),
                'name' => $format->getpath($prototype, ['#', 'name', 0, '#', 'text', 0, '#'], '', true),
                'parentuuid' => $format->getpath($prototype, ['#', 'parentuuid', 0, '#'], ''),
                'parentissitedefaults' => (int) $format->getpath(
                    $prototype,
                    ['#', 'parentissitedefaults', 0, '#'],
                    0
                ),
                'overrides' => $format->getpath($prototype, ['#', 'overrides', 0, '#', 'text', 0, '#'], '{}', true),
                'summary' => $format->getpath($prototype, ['#', 'summary', 0, '#', 'text', 0, '#'], '', true),
                'documentation' => $format->getpath(
                    $prototype,
                    ['#', 'documentation', 0, '#', 'text', 0, '#'],
                    '',
                    true
                ),
                'documentationformat' => (int) $format->getpath(
                    $prototype,
                    ['#', 'documentation', 0, '@', 'format'],
                    FORMAT_HTML
                ),
                'files' => $format->getpath($prototype, ['#', 'files', 0, '#', 'file'], []),
            ];
        }

        $uuid = $format->getpath($data, ['#', 'prototypeuuid', 0, '#'], '');
        if ($uuid === '') {
            return null;
        }

        return ['uuid' => $uuid, 'chain' => self::chain_from($uuid, $state->definitions)];
    }

    /**
     * The definitions for one chain, root first, from those the file carried.
     *
     * Stops at the first uuid the file does not define, which is a built-in or
     * *Site defaults* ancestor: neither travels, and both are found on the
     * receiving site instead.
     *
     * @param string $uuid the leaf's uuid.
     * @param array $definitions every definition the file has carried so far.
     * @return array the chain's definitions, root first.
     */
    private static function chain_from(string $uuid, array $definitions): array {
        $chain = [];
        $seen = [];
        while ($uuid !== '' && isset($definitions[$uuid]) && !isset($seen[$uuid])) {
            $seen[$uuid] = true;
            $chain[] = $definitions[$uuid];
            $uuid = $definitions[$uuid]->parentuuid;
        }

        return array_reverse($chain);
    }

    /**
     * What the receiving site has to say about a question's chain.
     *
     * Worked out while the file is parsed and before anything is written:
     * Moodle's stop-on-error gate sits between the parse and the first save,
     * so a refusal costs nothing.
     *
     * **One question only: can this question find the question type it needs?**
     * The order is {@see resolve_locally()}'s -- this course's own prototype of
     * that identifier, then the site's, then one of that *name* in either
     * scope -- and a match ends the matter. Nothing about the carried chain is
     * examined, because there is nothing there to examine: the question will
     * resolve through the **local** prototype's own chain, and what the file
     * said about its ancestry describes a tree this question is no longer in.
     *
     * **This is the whole of what the author's own library buys them**, and the
     * reasoning is the author's, on 10 December. The rule that stood here
     * before refused a file whose *ancestor* names were taken locally by
     * prototypes of other identifiers, which made two ordinary situations
     * unimportable: two sites whose `python3_scratchpad` share a parent's name
     * but not its identifier, and a site that has re-parented its own copy
     * through an intermediate layer which resolves to the same settings. Both
     * were refused for a disagreement about a tree that no longer mattered. As
     * he put it: *if I import a question of type python3_scratchpad and have my
     * own implementation of it, then it's my responsibility. Warning might be
     * OK but outright refusal is not.* So a name match is honoured -- which is
     * also how CodeRunner 5 has resolved every question for years, since
     * `get_prototype()` looks up a bare name -- and warned about, naming both
     * identifiers, because the warning is the only trace that the two lineages
     * were ever distinct.
     *
     * **A refusal is left in only where the file does not say what the question
     * needs.** Two cases, and neither is a disagreement:
     *
     * - The question's identifier is **not defined in the file** and nothing
     *   here answers to it or to its name. Decision 34 leaves a built-in and
     *   *Site defaults* undefined on purpose, to be found by their derived
     *   identifier on the far side, so in practice this is a question built on
     *   a built-in that this site has **deleted** -- which the library page's
     *   *Reinstall built-in types* puts right. It is also an old 6.0 file from
     *   before the chain was carried, or one edited by hand.
     * - An **ancestor of a prototype that has to be created** is neither in the
     *   file nor here. Rooting the orphan instead would silently change what
     *   every question beneath it resolves to. Asked only of the definitions
     *   that will actually be created: one adopted from this library brings its
     *   own ancestry with it, so the file's account of it is irrelevant.
     *
     * Everything is empty for a file carrying no identifier at all -- a
     * CodeRunner 5 file, or a course archive full of legacy prototype
     * questions. Those resolve by name after the prototype sweep, exactly as
     * they always have, and refusing them here would break every such import.
     *
     * Each message is raised once per file, however many questions share the
     * chain that provoked it.
     *
     * @param object $qo the question as the import has built it so far.
     * @param \qformat_xml $format the format reading the file.
     * @return array{refusals: string[], warnings: string[]} what to tell the user.
     */
    public static function import_report(object $qo, \qformat_xml $format): array {
        $report = ['refusals' => [], 'warnings' => []];
        $uuid = (string) ($qo->prototypeuuid ?? '');
        if ($uuid === '') {
            return $report;
        }

        $courseid = self::target_courseid($format);
        $repo = new prototype_repository();
        $chain = $qo->prototypechain ?? [];
        $name = (string) ($qo->coderunnertype ?? '');

        // Step 1. Found here, by identifier or by name: nothing more to ask.
        $found = self::resolve_locally($uuid, $name, $courseid, $repo);
        if ($found !== null) {
            $warning = $found['byname']
                ? get_string('importprototypebyname', 'qtype_coderunner', (object) [
                    'name' => $found['prototype']->name,
                    'incoming' => $uuid,
                    'local' => $found['prototype']->uuid,
                ])
                : self::leaf_differs($uuid, $chain, $found['prototype'], $repo);
            if ($warning !== null) {
                $report['warnings'][] = $warning;
            }

            return self::only_new($report, self::state_for($format));
        }

        $carried = [];
        foreach ($chain as $definition) {
            $carried[$definition->uuid] = true;
        }

        // Step 3, taken before step 2 because it is the cheaper test: the file
        // does not define the prototype and this site does not have it, so
        // there is nothing to create and nothing to adopt.
        if (!isset($carried[$uuid])) {
            $report['refusals'][] = get_string('importmissingprototype', 'qtype_coderunner', $name);

            return self::only_new($report, self::state_for($format));
        }

        // Step 2. The chain will be built, so each prototype that has to be
        // created needs its parent.
        foreach ($chain as $definition) {
            if (self::resolve_locally($definition->uuid, $definition->name, $courseid, $repo) !== null) {
                continue;
            }
            // Created, so its identifier may collide with one held in a course
            // this scope cannot see; the copy then takes a fresh identifier and
            // is a question type of its own (decision 40). Said, because it
            // means a later release of the original will not reach this copy.
            $holders = $repo->find_by_uuid($definition->uuid);
            if ($holders) {
                $report['warnings'][] = get_string('importprototypeforked', 'qtype_coderunner', (object) [
                    'name' => $definition->name,
                    'holder' => reset($holders)->name,
                ]);
            }
            if (!self::parent_is_available($definition, $carried, $courseid, $repo)) {
                $report['refusals'][] = get_string('importprototypenoancestor', 'qtype_coderunner', (object) [
                    'name' => $definition->name,
                    'parent' => $definition->parentuuid,
                ]);
            }
        }

        return self::only_new($report, self::state_for($format));
    }

    /**
     * The local prototype a question or a definition should use, or null.
     *
     * **The one resolution order, asked by both the report and the apply**, so
     * that what the preview refuses and what the save does cannot disagree.
     * Narrowest first:
     *
     * 1. **this course's own prototype of that identifier**, then the site's,
     *    which is {@see prototype_repository::find_in_scope_by_uuid()};
     * 2. **a prototype of that name**, in this course or at site scope, which
     *    is the namespace a question actually resolves in.
     *
     * **Scope-strict on purpose.** `find_one_by_uuid()` has a third step --
     * the lowest-id match *anywhere on the site* -- which is right for a
     * restore, where adopting an existing copy beats proliferating them, and
     * wrong here. It is what pointed a question imported into one course at a
     * prototype belonging to another, found on this site on 10 December: the
     * question then tracked a different course's edits, and would have been
     * broken outright by that course's deletion, since decision 35 deletes a
     * course's prototypes with it. A question may only use what its own course
     * can see, which is its course and the site.
     *
     * **The name is a fallback, not a second identifier**, and it is here
     * because a mismatch of identifiers between two sites carries no
     * information: a non-builtin prototype's identifier is minted where it is
     * created, so two sites that each imported the same distributed prototype
     * into CodeRunner 5 and migrated it can never agree about it (decision
     * 37). Resolving by name is what CodeRunner 5 did for every question, and
     * what the author asked for here.
     *
     * @param string $uuid the identifier to look for.
     * @param string $name the name to fall back to, or '' for none.
     * @param int $courseid the course being imported into.
     * @param prototype_repository $repo the repository to read through.
     * @return array{prototype: prototype, byname: bool}|null the prototype and
     *      how it was found, or null if this scope has neither.
     */
    private static function resolve_locally(
        string $uuid,
        string $name,
        int $courseid,
        prototype_repository $repo
    ): ?array {
        $here = $repo->find_in_scope_by_uuid($uuid, $courseid);
        if ($here !== null) {
            return ['prototype' => $here, 'byname' => false];
        }

        $here = $name === '' ? null : $repo->find_by_name_for_course($name, $courseid);

        return $here === null ? null : ['prototype' => $here, 'byname' => true];
    }

    /**
     * The settings warning for the question's own prototype, if the file
     * defined it.
     *
     * Only the leaf is compared. An ancestor's settings are not this question's
     * business once its own prototype has been found here: it resolves through
     * the local chain, so a difference further up describes a tree it is not
     * in. Null where the file carried no definition for the leaf, which is a
     * built-in and has nothing to compare.
     *
     * @param string $uuid the question's prototype identifier.
     * @param array $chain the definitions the file carried.
     * @param prototype $here the local prototype it resolved to.
     * @param prototype_repository $repo the repository to read through.
     * @return string|null the warning, or null if there is nothing to say.
     */
    private static function leaf_differs(
        string $uuid,
        array $chain,
        prototype $here,
        prototype_repository $repo
    ): ?string {
        foreach ($chain as $definition) {
            if ($definition->uuid === $uuid) {
                return self::differing_settings($definition, $here, $repo);
            }
        }

        return null;
    }

    /**
     * Whether a definition's parent can be found, or it has none.
     *
     * The three routes a parent can arrive by, and no fourth: another
     * definition in the same file, *Site defaults* by its flag -- the only
     * thing about it that crosses a site boundary, since each site's copy has
     * its own random uuid -- and a local prototype **in this scope** by uuid,
     * which is how a built-in is found.
     *
     * Asked only of the definitions that will actually be created: see
     * {@see import_report()}. One adopted from this library brings its own
     * ancestry, so the file's account of its parent is irrelevant.
     *
     * @param object $definition the definition whose parent is wanted.
     * @param array $carried uuid to true, for every definition in the file.
     * @param int $courseid the course being imported into.
     * @param prototype_repository $repo the repository to read through.
     * @return bool true if the parent is available, or there is no parent.
     */
    private static function parent_is_available(
        object $definition,
        array $carried,
        int $courseid,
        prototype_repository $repo
    ): bool {
        if ($definition->parentuuid === '') {
            return true;
        }
        if (isset($carried[$definition->parentuuid])) {
            return true;
        }
        if ($definition->parentissitedefaults) {
            return $repo->site_defaults() !== null;
        }

        return $repo->find_in_scope_by_uuid($definition->parentuuid, $courseid) !== null;
    }

    /**
     * The warning for a local prototype whose settings differ from the file's.
     *
     * Compared on **the overrides and the support files**, which are what a
     * question resolves from; a difference of summary or documentation changes
     * nothing a student or an author would run into. The overrides are decoded
     * first, because two equal documents can be written in any key order.
     *
     * The files were once left out of this, on the same mistaken grounds as in
     * {@see prototype_import}, and by this method's own criterion they cannot
     * be: `python3_scratchpad` keeps nearly all of its behaviour in its
     * support files, so the prototype whose settings differ most consequentially
     * was the one this said nothing about.
     *
     * @param object $definition the definition the file carried.
     * @param prototype $here the local prototype of the same uuid.
     * @param prototype_repository $repo the repository to read through.
     * @return string|null the warning, or null if the two agree.
     */
    private static function differing_settings(
        object $definition,
        prototype $here,
        prototype_repository $repo
    ): ?string {
        $version = $here->currentversion;
        if ($version === null) {
            return null;
        }

        $incoming = json_decode($definition->overrides, true) ?: [];
        $local = $version->overrides->to_array();
        ksort($incoming);
        ksort($local);
        if ($incoming == $local && self::files_match($definition->files, $here, $version->id, $repo)) {
            return null;
        }

        return get_string('importprototypediffers', 'qtype_coderunner', (object) [
            'name' => $here->name,
            'fileversion' => $definition->version,
            'localversion' => $version->version,
        ]);
    }

    /**
     * The messages this file has not already given, recording them as given.
     *
     * A chain shared by two hundred questions would otherwise raise the same
     * complaint two hundred times.
     *
     * @param array $report the refusals and warnings just worked out.
     * @param object $state the per-file state.
     * @return array{refusals: string[], warnings: string[]} the new ones only.
     */
    private static function only_new(array $report, object $state): array {
        foreach ($report as $kind => $messages) {
            $report[$kind] = [];
            foreach ($messages as $message) {
                if (isset($state->reported[$message])) {
                    continue;
                }
                $state->reported[$message] = true;
                $report[$kind][] = $message;
            }
        }

        return $report;
    }

    /**
     * The course an import is writing into.
     *
     * The same derivation the save path uses, from the context rather than
     * from `$format->course`, so that a question bank in a module or at site
     * level is scoped as the manager scopes it.
     *
     * @param \qformat_xml $format the format reading the file.
     * @return int the course id, or SITEID for a bank outside any course.
     */
    private static function target_courseid(\qformat_xml $format): int {
        $contextid = (int) ($format->category->contextid ?? 0);
        if ($contextid === 0) {
            return SITEID;
        }
        $coursecontext = \context::instance_by_id($contextid)->get_course_context(false);

        return $coursecontext ? (int) $coursecontext->instanceid : SITEID;
    }

    /**
     * The local id of the prototype an imported question should use.
     *
     * **{@see resolve_locally()}'s order, and a match ends it**: this course's
     * own prototype of that identifier, then the site's, then one of that name
     * in either scope. Only when none of those answers is the carried chain
     * built, adopting each layer this library already has and creating the
     * rest, parents before children.
     *
     * Null means the file cannot be honoured at all: the caller records the
     * question as broken and asks for the prototype sweep. A file carrying no
     * identifier never reaches here, and resolves by name as it always has.
     *
     * **The adoptions are recorded under the identifier the *file* used**, not
     * the local one, which is what lets a child created a moment later hang
     * from the layer that was adopted for its parent rather than being rooted.
     * It matters more than it used to, now that a layer can be adopted by name
     * and so under an identifier the file never mentioned.
     *
     * @param string $uuid the prototype the question names.
     * @param array $chain the definitions it carried, root first.
     * @param int $courseid the course being imported into.
     * @param string $name the question's `coderunnertype`, for the name
     *      fallback. Defaults to none, which leaves the lookup on identifiers
     *      alone.
     * @return int|null the prototype's local id, or null if there is none.
     */
    public static function adopt_or_create(
        string $uuid,
        array $chain,
        int $courseid,
        string $name = ''
    ): ?int {
        $repo = new prototype_repository();

        $found = self::resolve_locally($uuid, $name, $courseid, $repo);
        if ($found !== null) {
            return $found['prototype']->id;
        }

        $created = [];
        foreach ($chain as $definition) {
            $here = self::resolve_locally($definition->uuid, $definition->name, $courseid, $repo);
            $created[$definition->uuid] = $here !== null
                ? $here['prototype']->id
                : self::create_from_definition($definition, $created, $courseid, $repo);
        }

        return $created[$uuid] ?? null;
    }

    /**
     * Create one prototype from the definition a file carried.
     *
     * The same four routes to a parent as a restore uses, narrowest first: one
     * created *or adopted* earlier in this chain, *Site defaults* by its flag,
     * a built-in or other local prototype in this scope by uuid, and failing
     * all three a root -- which leaves the chain shorter than it was rather
     * than failing, the same degradation a missing prototype has always
     * produced. In an import the first route is the usual one and the fourth is
     * unreachable, because {@see import_report()} refuses a file whose
     * ancestor is neither carried nor here before anything is written.
     *
     * **Public because both import doors use it** (decision 36): this one,
     * where a question's file carried a prototype it needs, and the manager's
     * own import page through {@see prototype_import}. Creating a prototype
     * from a definition is the same act either way, and a second
     * implementation of it is the second resolution path decision 1 forbids.
     *
     * @param object $definition the definition to create from.
     * @param array $created uuid to local id, for prototypes made just now.
     * @param int $courseid the course being imported into.
     * @param prototype_repository $repo the repository to write through.
     * @param string $commitmessage what the history records, since the two
     *      doors arrive by different routes and a history that cannot say
     *      which is a history missing the useful part. Defaults to the
     *      question import's wording, which is what this class's own caller
     *      means.
     * @return int the new prototype's id.
     */
    public static function create_from_definition(
        object $definition,
        array $created,
        int $courseid,
        prototype_repository $repo,
        string $commitmessage = ''
    ): int {
        $parentid = $created[$definition->parentuuid] ?? null;
        if ($parentid === null && $definition->parentissitedefaults) {
            $parentid = $repo->site_defaults()?->id;
        }
        if ($parentid === null && $definition->parentuuid !== '') {
            $parentid = $repo->find_in_scope_by_uuid($definition->parentuuid, $courseid)?->id;
        }

        $prototype = $repo->restore_prototype(
            (object) [
                'name' => $definition->name,
                'uuid' => self::identifier_for_new_copy($definition->uuid, $repo),
            ],
            [[
                'version' => 1,
                'parentid' => $parentid,
                'overrides' => $definition->overrides,
                'summary' => $definition->summary,
                'documentation' => $definition->documentation,
                'documentationformat' => $definition->documentationformat,
                'commitmessage' => $commitmessage !== ''
                    ? $commitmessage
                    : get_string('importedprototypecommit', 'qtype_coderunner'),
            ]],
            $courseid,
            1
        );

        self::write_files($prototype, $definition->files, $repo);

        return $prototype->id;
    }

    /**
     * The identifier a newly created copy should carry.
     *
     * The file's own, unless this site already has a prototype holding it, in
     * which case a fresh one -- because **an identifier names one prototype per
     * site** (decision 40). Both import doors pass through here, and this is
     * the door at which a second holder would otherwise be created: the
     * manager's import looks for a match only in the scope it is importing
     * into, deliberately, so it cannot see a prototype of that identifier in
     * another course and would copy the identifier along with the content.
     *
     * **A copy with a fresh identifier is a different question type**, which is
     * what it in fact becomes: the two can be versioned apart from that moment,
     * and nothing can tell afterwards which was which. A later release of the
     * original will therefore no longer reach this copy by identifier -- it
     * reaches it by name, or arrives as a further type. That is a consequence
     * worth telling the author about, which is why both doors report it rather
     * than only doing it ({@see prototype_import::classify()} and
     * {@see import_report()}).
     *
     * Nothing is lost by the change. Questions and child prototypes refer to a
     * prototype by its database id, so none of them notices.
     *
     * @param string $uuid the identifier the file carried.
     * @param prototype_repository $repo the repository to look in.
     * @return string the identifier to create the copy with.
     */
    public static function identifier_for_new_copy(string $uuid, prototype_repository $repo): string {
        if ($uuid === '' || !$repo->find_by_uuid($uuid)) {
            return $uuid;
        }

        return \core\uuid::generate();
    }

    /**
     * Store a created prototype's support files.
     *
     * Public for the same reason as `create_from_definition()`: the manager's
     * import page writes a new *version's* files with it, where this class
     * writes a new prototype's.
     *
     * @param prototype $prototype the prototype whose current version it is.
     * @param array $files the `<file>` elements the definition carried.
     * @param prototype_repository $repo the repository owning the file area.
     */
    public static function write_files(prototype $prototype, array $files, prototype_repository $repo): void {
        if (!$files || $prototype->currentversion === null) {
            return;
        }

        $fs = get_file_storage();
        $contextid = $repo->file_contextid($prototype);
        foreach ($files as $file) {
            $filename = $file['@']['name'] ?? '';
            if ($filename === '') {
                continue;
            }
            $filepath = $file['@']['path'] ?? '/';
            if ($fs->file_exists(
                $contextid,
                prototype_repository::COMPONENT,
                prototype_repository::FILEAREA,
                $prototype->currentversion->id,
                $filepath,
                $filename
            )) {
                continue;
            }
            $fs->create_file_from_string([
                'contextid' => $contextid,
                'component' => prototype_repository::COMPONENT,
                'filearea' => prototype_repository::FILEAREA,
                'itemid' => $prototype->currentversion->id,
                'filepath' => $filepath,
                'filename' => $filename,
            ], base64_decode($file['#'] ?? ''));
        }
    }

    /**
     * Whether a definition's support files are the ones a version already has.
     *
     * **Both import doors need this and there is one of it**, beside
     * {@see write_files()}, which is the method it has to agree with: a file
     * counts as already here only if what is here is what writing this
     * definition would have produced.
     *
     * **Keyed by filename alone**, which is the identity the repository itself
     * uses: `version_files()` keys by filename and `support_files_for()`
     * merges a chain by filename, so two files of one name in different paths
     * are not a thing a prototype can hold.
     *
     * Compared by content hash, `sha1` on both sides --
     * `file_storage::hash_from_string()` on the incoming bytes and the
     * `contenthash` column for the local ones, which is that same function
     * applied when the file was stored. So **no file is read**: the incoming
     * bytes have to be decoded whatever is compared, since they arrive base64
     * inside the XML, and the local side is a column. A file whose name and
     * content hash both match is the same file; nothing else a `stored_file`
     * carries -- its author, its timestamps, its id -- survives the round trip
     * or means anything on another site.
     *
     * **Three callers**, which is why it takes the `<file>` elements rather
     * than the definition that usually holds them: the two import doors, and
     * the manager's built-in installer, whose file carries its support files
     * the same way and must decide the same question about them.
     *
     * @param array $carried the `<file>` elements the file carried.
     * @param prototype $here the local prototype.
     * @param int $versionid the local version whose files to compare.
     * @param prototype_repository $repo the repository to read through.
     * @return bool true if the two sets are the same files.
     */
    public static function files_match(
        array $carried,
        prototype $here,
        int $versionid,
        prototype_repository $repo
    ): bool {
        $local = [];
        foreach ($repo->version_files($here, $versionid) as $name => $file) {
            $local[$name] = $file->get_contenthash();
        }

        $incoming = [];
        foreach ($carried as $file) {
            $name = $file['@']['name'] ?? '';
            if ($name === '') {
                continue;
            }
            $incoming[$name] = \file_storage::hash_from_string(base64_decode($file['#'] ?? ''));
        }

        ksort($local);
        ksort($incoming);

        return $local === $incoming;
    }

    /**
     * The per-file state for one export or import.
     *
     * @param \qformat_xml $format the format running the file.
     * @return object the state, with an `emitted` and a `definitions` map.
     */
    private static function state_for(\qformat_xml $format): object {
        self::$files ??= new \SplObjectStorage();
        if (!isset(self::$files[$format])) {
            self::$files[$format] = (object) ['emitted' => [], 'definitions' => [], 'reported' => []];
        }

        return self::$files[$format];
    }

    /**
     * Forget every file's state.
     *
     * For tests, which reuse one process for many exports. Production has no
     * need of it: an entry dies with the format object that made it.
     */
    public static function reset(): void {
        self::$files = null;
    }
}
