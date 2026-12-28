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
 * Reading a prototype export file into this site's prototype library.
 *
 * @package   qtype_coderunner
 * @copyright 2026 Richard Lobb, The University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_coderunner\v6;

use local_coderunner_manager\prototype;
use local_coderunner_manager\prototype_candidates;
use local_coderunner_manager\prototype_installer;
use local_coderunner_manager\prototype_repository;

/**
 * What a prototype export file would do to this library, and then doing it.
 *
 * **The other door, and the one with an author to talk to.** A prototype file
 * fed to Moodle's question import is adopted silently and never changes a
 * prototype already here ({@see chain_transport::adopt_or_create()}), because
 * there is nobody to ask and no way to report. This door is the manager's own
 * import page: it works out what the file would change, shows that, and acts
 * only when the author says so. So this is where design section 9's rule lives
 * -- *importing a newer release of a library updates each prototype with a
 * matching identifier by adding the incoming content as a new version, after
 * showing the author what will change*.
 *
 * **Having an author to talk to is what lets it be asked rather than refused.**
 * Nothing here refuses a prototype for being hard to identify: an identifier
 * this site has never seen, on a name this site is using, is a question with
 * three answers rather than a dead end ({@see classify()}). The one refusal
 * left is a stock copy, which no answer could be laid over.
 *
 * **Planning and applying are separate calls** over the same file, not one
 * call that remembers. A preview and its confirmation are two requests, and
 * the file is the only thing that travels between them -- it stays in the
 * author's draft area and is read again. Nothing is cached: a plan built from
 * the file and a plan built from the file a minute later disagree only if the
 * library changed underneath, which is exactly the case where the first plan
 * should not be trusted.
 *
 * It lives in the question type rather than in the manager for the same reason
 * {@see prototype_export} does, and symmetrically with it: the file is Moodle
 * XML for *questions*, which is the question type's format, and reading a
 * chain out of it is {@see chain_transport}'s. The manager's page calls in, as
 * its export page already does.
 */
class prototype_import {
    /** @var string The file holds no prototypes at all. */
    const NOTHING = 'nothing';

    /** @var string The file holds questions rather than prototypes. */
    const QUESTIONS = 'questions';

    /** @var string The file holds only prototypes every site already has. */
    const BUILTINS = 'builtins';

    /** @var string This prototype is not here and would be created. */
    const CREATE = 'create';

    /** @var string This prototype is here and would gain a version. */
    const VERSION = 'version';

    /** @var string This prototype is here and the file says nothing new. */
    const UNCHANGED = 'unchanged';

    /** @var string This prototype cannot be imported, and nor can the file. */
    const REFUSE = 'refuse';

    /**
     * @var string Leave the local prototype alone. One of the three answers to
     *      a collision, and the only one that writes nothing.
     */
    const CHOICE_SKIP = 'skip';

    /**
     * @var string Add the file's content to the local prototype as a new
     *      version, which is what a newer release of a library means and the
     *      answer a collision defaults to. Existing children go on inheriting
     *      from it and so take the new content.
     */
    const CHOICE_VERSION = 'version';

    /**
     * @var string Create a separate question type from the file's content,
     *      under a free name and a fresh uuid. It has no descendants: a child
     *      names its parent by uuid, and this one's uuid has never been seen.
     */
    const CHOICE_FRESH = 'fresh';

    /** @var string[] The three answers, so that a bad one cannot be acted on. */
    const CHOICES = [self::CHOICE_SKIP, self::CHOICE_VERSION, self::CHOICE_FRESH];

    /**
     * What this file would do, prototype by prototype, parents first.
     *
     * Parents first because that is the order the file carries and the order
     * an apply has to follow: a child's parent must exist before it does. The
     * emitter writes each chain root-first and the selection parents-first, so
     * document order already is dependency order and this preserves it rather
     * than re-deriving it.
     *
     * @param string $xml the file's contents.
     * @param int $courseid the course whose library is being imported into.
     * @return array{entries: array, problem: string|null} the plan: one entry
     *      per prototype in the file, and a problem naming why there is no
     *      plan at all.
     */
    public static function plan(string $xml, int $courseid): array {
        $read = self::definitions_in($xml);
        if ($read === null) {
            return ['entries' => [], 'namedonly' => 0, 'problem' => self::QUESTIONS];
        }

        // **A file of built-ins carries no definitions and that is correct.**
        // Decision 34 keeps built-ins and *Site defaults* out of a chain,
        // because they are found on the far side by uuid and carrying them
        // would give a site a second copy of what it already has. So such a
        // file has prototypes in it that a CodeRunner 5 site needs and a
        // CodeRunner 6 site does not, and saying "no prototypes" -- which is
        // what the author was told when he exported three site prototypes --
        // describes the file wrongly. The distinction is whether any question
        // named a prototype at all.
        $namedonly = $read['prototypes'] - count($read['definitions']);
        if (!$read['definitions']) {
            return [
                'entries' => [],
                'namedonly' => $namedonly,
                'problem' => $read['prototypes'] > 0 ? self::BUILTINS : self::NOTHING,
            ];
        }

        $repo = new prototype_repository();
        $entries = [];
        foreach ($read['definitions'] as $definition) {
            $entries[] = self::classify($definition, $courseid, $repo);
        }

        return ['entries' => $entries, 'namedonly' => $namedonly, 'problem' => null];
    }

    /**
     * Carry out a plan, and say what it did.
     *
     * Re-planned from the file rather than taking the preview's word for it,
     * so that a library changed between the two requests is seen. A plan with
     * anything refused in it does nothing at all, which is Moodle's own
     * stop-on-error rule and for the same reason: half an imported library is
     * worse than none.
     *
     * **The author's answers travel in `$choices`**, one per colliding
     * prototype and keyed by the uuid the file gave it, because that is the
     * only name for a row that both requests agree on: the plan is rebuilt
     * here, so a position in the table is not a promise. An answer for a
     * prototype that no longer collides is ignored rather than refused, which
     * is the library having changed underneath the preview and is exactly what
     * re-planning is for; a missing or unrecognised answer falls back to
     * {@see default_choice()}, which is the same answer the preview showed
     * checked.
     *
     * @param string $xml the file's contents.
     * @param int $courseid the course whose library is being imported into.
     * @param array $choices uuid => one of the CHOICE_ constants, for the
     *      prototypes the plan reports as colliding.
     * @return array{created: string[], versioned: string[], fresh: string[],
     *      skipped: string[], unchanged: string[], refused: string[],
     *      problem: string|null} what happened.
     */
    public static function apply(string $xml, int $courseid, array $choices = []): array {
        $plan = self::plan($xml, $courseid);
        $done = [
            'created' => [],
            'versioned' => [],
            'fresh' => [],
            'skipped' => [],
            'unchanged' => [],
            'refused' => [],
            'draftsdiscarded' => [],
            'namedonly' => $plan['namedonly'],
            'problem' => $plan['problem'],
        ];
        if ($plan['problem'] !== null) {
            return $done;
        }

        foreach ($plan['entries'] as $entry) {
            if ($entry['action'] === self::REFUSE) {
                $done['refused'][] = $entry['name'];
            }
        }
        if ($done['refused']) {
            return $done;
        }

        $repo = new prototype_repository();

        // Uuid to local id for everything this run has settled, which is what
        // lets a child find the parent created moments earlier.
        $created = [];
        foreach ($plan['entries'] as $entry) {
            $definition = $entry['definition'];
            switch ($entry['action']) {
                case self::CREATE:
                    $created[$definition->uuid] = chain_transport::create_from_definition(
                        $definition,
                        $created,
                        $courseid,
                        $repo,
                        get_string('importedprototypeversion', 'qtype_coderunner')
                    );
                    $done['created'][] = $entry['name'];
                    break;
                case self::VERSION:
                    self::apply_choice($entry, $definition, $courseid, $repo, $choices, $created, $done);
                    break;
                case self::UNCHANGED:
                    // An unchanged row is normally nothing to do, and that is
                    // still its default. But *add as a new question type* is a
                    // meaningful answer to it -- it is how a file is used to
                    // duplicate a type rather than to update one -- so the
                    // answer is acted on if one was given. Without this the
                    // choice could be offered and silently ignored.
                    if (($choices[$definition->uuid] ?? '') === self::CHOICE_FRESH) {
                        self::apply_choice($entry, $definition, $courseid, $repo, $choices, $created, $done);
                        break;
                    }
                    $created[$definition->uuid] = $entry['localid'];
                    $done['unchanged'][] = $entry['name'];
                    break;
                default:
                    $created[$definition->uuid] = $entry['localid'];
                    $done['unchanged'][] = $entry['name'];
            }
        }

        return $done;
    }

    /**
     * One collision, settled the way the author answered it.
     *
     * The three answers are the whole of what a collision can mean, and each
     * is a statement about descendants as much as about content: **a new
     * version** is inherited by the children the prototype already has, so the
     * file's content reaches every question below it; **a brand-new type** has
     * no children at all, because a child names its parent by uuid and this
     * copy's uuid is new; **skip** changes nothing.
     *
     * The author declined any wording about that, on the grounds that the
     * prototype tree shows it immediately, so it is recorded here instead.
     *
     * **The default answer depends on how the collision was found.** A uuid
     * match defaults to a new version, which is what a newer release of a
     * library means. A name match defaults to **skip**, because its evidence
     * is weaker by exactly the amount that matters: the uuid said nothing,
     * and only the author can say whether the two names mean one question
     * type. So an unanswered or unrecognised name match writes nothing, and
     * the safe reading of silence differs between the two for the same reason
     * the question is asked at all.
     *
     * **And an answer outside {@see allowed_choices()} is not acted on**, so
     * a posted *add a version* for a prototype this user may not write to
     * falls back to the default rather than being honoured.
     *
     * Whatever is chosen, the uuid is mapped to the row that ends up holding
     * the file's content, so that a child later in the same file hangs from
     * what the file meant rather than from what happened to be here.
     *
     * @param array $entry the plan entry.
     * @param object $definition the definition the file carried.
     * @param int $courseid the course being imported into.
     * @param prototype_repository $repo the repository to write through.
     * @param array $choices uuid => one of the CHOICE_ constants.
     * @param array $created uuid to local id, by reference, for this run.
     * @param array $done what happened, by reference.
     */
    private static function apply_choice(
        array $entry,
        object $definition,
        int $courseid,
        prototype_repository $repo,
        array $choices,
        array &$created,
        array &$done
    ): void {
        $default = self::default_choice($entry);
        $choice = $choices[$definition->uuid] ?? $default;
        // Against the answers this collision may be given rather than against
        // every answer there is, so that an answer the page never offered
        // cannot be posted into effect.
        if (!in_array($choice, self::allowed_choices($entry), true)) {
            $choice = $default;
        }

        if ($choice === self::CHOICE_SKIP) {
            // Nothing is written, and the local prototype is still what the
            // file's children mean by their parent: it is the same question
            // type, at this site's version of it.
            $created[$definition->uuid] = $entry['localid'];
            $done['skipped'][] = $entry['name'];
            return;
        }

        if ($choice === self::CHOICE_FRESH) {
            // A copy of the definition under an identity of its own. The
            // parent uuid is left as the file wrote it, so the new type hangs
            // where the file said -- it is this prototype's own identity that
            // is new, not its place.
            $fresh = clone $definition;
            $fresh->uuid = \core\uuid::generate();
            // The name is left as the file wrote it, because
            // `restore_prototype()` frees it against the scope and is the one
            // place that decides: choosing a name here as well would be a
            // second answer to the same question, and the name reported is
            // read back from the row rather than predicted.
            $id = chain_transport::create_from_definition(
                $fresh,
                $created,
                $courseid,
                $repo,
                get_string('importedprototypeversion', 'qtype_coderunner')
            );
            $created[$definition->uuid] = $id;
            $done['fresh'][] = $repo->get_or_fail($id)->name;
            return;
        }

        $created[$definition->uuid] = self::add_version($entry, $definition, $repo, $done);
        $done['versioned'][] = $entry['name'];
    }

    /**
     * The answers this collision may be given, in the order they are offered.
     *
     * All three, less *add a version* where the prototype the file matched is
     * not this user's to write to: see {@see classify()}. Asked by the preview
     * as well as by {@see apply_choice()}, so that what the page offers and
     * what an apply will act on are one list rather than two.
     *
     * @param array $entry the plan entry.
     * @return string[] CHOICE_ constants.
     */
    public static function allowed_choices(array $entry): array {
        if (($entry['action'] ?? '') === self::UNCHANGED) {
            // *Add a version* is not among the answers to a file that holds
            // what is here already: it would write a version identical to the
            // current one, which is history saying nothing happened. Adding a
            // separate copy is the one thing left worth doing, and is how an
            // export of a type is used to duplicate it.
            return [self::CHOICE_SKIP, self::CHOICE_FRESH];
        }

        if (!empty($entry['mayversion'])) {
            return self::CHOICES;
        }

        return [self::CHOICE_SKIP, self::CHOICE_FRESH];
    }

    /**
     * The answer one collision takes if the author gives none.
     *
     * Asked by the preview as well as by {@see apply_choice()}, so that the
     * radio button shown checked is the one an unanswered form would act on.
     * Two requests disagreeing about that would be a trap rather than a
     * default.
     *
     * @param array $entry the plan entry.
     * @return string one of the CHOICE_ constants.
     */
    public static function default_choice(array $entry): string {
        return empty($entry['matchedbyname']) && in_array(self::CHOICE_VERSION, self::allowed_choices($entry), true)
            ? self::CHOICE_VERSION
            : self::CHOICE_SKIP;
    }

    /**
     * Add the incoming content to a prototype already here, as a new version.
     *
     * **The parent is left alone.** The file says what the prototype's parent
     * was on the exporting site, and this site's answer to that may be a
     * different prototype or none; re-pointing a local prototype's parent from
     * a file is a change to the shape of this library rather than to the
     * prototype's content, and design section 9 asks only for the content.
     * Passing the version's own parent keeps it.
     *
     * **And so is the uuid**, including where the collision was found by name
     * and the two identities differ. Adopting the file's was considered and
     * rejected by the author on 10 December: it would make a one-off import
     * repair itself next time, at the cost of breaking every peer that already
     * holds the local uuid -- a prototype exported from here to a dozen sites
     * is known to all of them by the identity this would overwrite, so their
     * imports would start failing the uuid test instead. The incoming file is
     * no more authoritative than the library receiving it, and a prototype's
     * identity should not depend on which file arrived last. The cost of not
     * adopting is that the next release from the same source asks the same
     * question again, which is honest: nothing in between established that the
     * two lineages are one.
     *
     * (`prototype_installer`'s own `adopt_uuid()` call is not the same thing.
     * A built-in's uuid is a pure function of its name and so identical on
     * every CodeRunner site, which makes adopting it a move toward the shared
     * identity rather than toward one peer's private one.)
     *
     * **The files are replaced, not merged.** `save_new_version()` carries the
     * previous version's files forward when given null, which would leave a
     * file the new release deleted in place for ever. An empty array means
     * this version has none, and the incoming ones are written into it after.
     *
     * **A built-in is split first**, exactly as an administrator's own edit
     * splits it: the stock content becomes a new row holding the built-in's
     * uuid, its flag and a ` (stock) ` name, and the row being written to
     * keeps its id and becomes a child of stock. Without that, the next
     * release of CodeRunner would reinstall the built-in over the import and
     * `prototype_installer_test` asserts that it does -- the split is what
     * makes an import onto a built-in survive at all. The row that is split is
     * never a built-in twice over, because {@see local_copy_of()} has already
     * redirected the match to the layer where there is one.
     *
     * **An outstanding draft goes**, because publishing a version ends one.
     * Recorded in $done rather than merely allowed to happen: the author of
     * the draft may well be the person running the import, and the editor
     * opens a draft in preference to the published version, so a draft left
     * behind would hide the content just imported and revert it if published.
     *
     * @param array $entry the plan entry.
     * @param object $definition the definition the file carried.
     * @param prototype_repository $repo the repository to write through.
     * @param array $done what happened, by reference.
     * @return int the id of the prototype now holding the file's content.
     */
    private static function add_version(
        array $entry,
        object $definition,
        prototype_repository $repo,
        array &$done
    ): int {
        $prototype = $repo->get_or_fail($entry['localid']);
        // Asked before the first write, since the split publishes a version of
        // its own and so would be the one that ended the draft.
        if ($prototype->has_draft()) {
            $done['draftsdiscarded'][$prototype->name] = $prototype->draftversion->version;
        }
        if ($prototype->builtin) {
            $prototype = $repo->split_builtin($prototype);
        }
        $editing = $prototype->currentversion;

        $saved = $repo->save_new_version(
            $prototype,
            new override_set(json_decode($definition->overrides, true) ?: [], $definition->name),
            $editing?->parentid,
            $definition->summary,
            $definition->documentation,
            get_string('importedprototypeversion', 'qtype_coderunner'),
            [],
            $definition->documentationformat
        );

        chain_transport::write_files($saved, $definition->files, $repo);

        return $saved->id;
    }

    /**
     * What this file would do to one prototype.
     *
     * Matched by **uuid** where there is one to match, which is the only
     * identifier that means the same thing on two sites, and **by name where
     * there is not**.
     *
     * The name is a fallback rather than a second identifier, and it is here
     * because a uuid mismatch is the ordinary case rather than the alarming
     * one. A non-builtin prototype's uuid is minted where it is created, so
     * `python3_scratchpad` migrated from CodeRunner 5 has a different random
     * uuid on every site that migrated it -- they all came from one
     * distributed file that carried no uuid at all. Two sites can therefore
     * never agree about such a prototype, and a mismatch between them carries
     * no information whatever: it is not evidence that the types differ, only
     * that neither site has ever seen the other's identifier. Refusing on it,
     * which is what this did until the author hit it, meant the commonest
     * reason to use this page at all -- carrying a working prototype to a site
     * whose copy has gone stale -- could not be done, and the remedy the
     * refusal offered, renaming one of them, produces a second unrelated type
     * and leaves every question on the stale one.
     *
     * **So it is asked rather than guessed at either way**, which is the
     * distinction decision 34 did not draw. That decision's refusal was
     * reasoned about the question-import door, where there is nobody to ask;
     * this door shows a plan and waits for an answer, and the stricter rule
     * was inherited rather than reasoned for it. The weaker evidence shows up
     * as a weaker default -- {@see default_choice()} -- not as a refusal.
     *
     * **A name match never writes a uuid.** Versioning the file's content onto
     * the local prototype leaves the local prototype's own identity alone;
     * see {@see add_version()}.
     *
     * @param object $definition the definition the file carried.
     * @param int $courseid the course being imported into.
     * @param prototype_repository $repo the repository to read through.
     * @return array the plan entry.
     */
    private static function classify(object $definition, int $courseid, prototype_repository $repo): array {
        $entry = [
            'uuid' => $definition->uuid,
            'name' => $definition->name,
            'fileversion' => $definition->version,
            'localid' => null,
            'localuuid' => null,
            'localversion' => null,
            'definition' => $definition,
            'action' => self::CREATE,
            'builtin' => false,
            'matchedbyname' => false,
            'mayversion' => true,
            'forkedfrom' => null,
            'freshname' => null,
            'reason' => null,
        ];

        // In this scope only. `find_one_by_uuid()` would fall back to another
        // course's copy, which is right for a restore and wrong here: it would
        // add a version to that course's prototype from a page about this one.
        $here = $repo->find_in_scope_by_uuid($definition->uuid, $courseid);
        if ($here !== null) {
            $here = self::local_copy_of($here, $repo);
        } else {
            // No identity match, so fall back to the name and say that is
            // what happened. A name match is never acted on by itself: it
            // defaults to leaving the local prototype alone, and only the
            // author can say the two are the same question type.
            //
            // A split built-in needs no `local_copy_of()` here, because the
            // row a name finds is already the layer: the split leaves the
            // plain name on it and renames the stock copy.
            $here = $repo->find_by_name_for_course($definition->name, $courseid);
            $entry['matchedbyname'] = $here !== null;
        }

        if ($here === null) {
            // Nothing here answers to this prototype, so it will be created --
            // but its identifier may still be held by a prototype in a course
            // this scope cannot see, and an identifier names one prototype per
            // site (decision 40). The copy then takes a fresh identifier and
            // becomes a question type of its own, which the author is told
            // because it means a later release of the original will no longer
            // reach this copy by identifier.
            $holders = $repo->find_by_uuid($definition->uuid);
            if ($holders) {
                $entry['forkedfrom'] = reset($holders);
            }

            return $entry;
        }

        $entry['localid'] = $here->id;
        $entry['localuuid'] = $here->uuid;
        $entry['localversion'] = $here->currentversion?->version;
        $entry['name'] = $here->name;
        $entry['builtin'] = (bool) $here->builtin;
        // Both lookups reach beyond the scope being imported into, because
        // both have to: a name is unique across a course and the site taken
        // together, and a question in a course resolves a site prototype as
        // readily as its own. So the match may be a prototype this user
        // cannot write to -- a site prototype, reached from a course import by
        // a teacher holding `qtype/coderunner:management` in that course
        // alone. Design section 8 reserves a site prototype to an
        // administrator whatever the capability says, which the editor
        // enforces through `may_edit()`; asked here in the same way, so that
        // this page and the editor cannot disagree about one prototype. Where
        // it says no, *add a version* is not among the answers offered and is
        // not acted on if it is posted anyway; importing the content as a
        // separate question type of the author's own is still open to them.
        $entry['mayversion'] = prototype_candidates::may_edit($here);

        if (prototype_installer::is_stock_copy($here)) {
            // A stock copy, which an import cannot be laid over. Reached two
            // ways: a uuid match where `local_copy_of()` found no layer to
            // send it to, which happens only where a stock copy has itself
            // been split, and a file whose prototype carries a stock copy's
            // own name. Importing onto one would split it again, and the
            // content would reach nothing, because the layers above already
            // override what the file sets. So it is refused and said, as
            // editing one is refused in the manager's editor, rather than the
            // import inventing a third stock copy. Going forward the first
            // state cannot arise, because that editor now refuses the edit
            // that makes it.
            $entry['action'] = self::REFUSE;
            $entry['reason'] = get_string('importprototypeisstock', 'qtype_coderunner', $here->name);

            return $entry;
        }

        $entry['action'] = self::unchanged_from($definition, $here, $repo) ? self::UNCHANGED : self::VERSION;
        // The name a brand-new copy would take, so that the choice offered on
        // screen can say which name it means. Wanted whether the content
        // differs or not, since *add as a new question type* is offered either
        // way. Indicative only: the apply works it out again, against the
        // library as it is then.
        $entry['freshname'] = $repo->free_name($definition->name, $courseid);

        return $entry;
    }

    /**
     * This site's own copy of the question type a uuid match found.
     *
     * Normally the match itself. The exception is a **built-in that has
     * already been split**, where the uuid stays with the stock row -- it has
     * to, because that is how `install_builtins()` finds what to update -- but
     * the type this site actually uses is the layer over it, which is the row
     * still carrying the plain name and whatever has been imported or edited
     * into it. Matching the stock row instead would compare the file against
     * pristine content that no question resolves from, and then split again on
     * every import: a second release imported over a first would produce a
     * second layer rather than a second version of the first, which is
     * decision 32's main use case broken.
     *
     * **The layer is the child holding the built-in's canonical name**, which
     * decision 23 makes a thing that can be asked rather than guessed at: a
     * built-in's uuid is derived from that name, so the child whose name
     * derives to the built-in's own uuid is the one the split left holding it.
     * *Not* simply the built-in's one ordinary child, which was the first rule
     * here and is wrong -- a built-in on a real site has user prototypes
     * hanging from it, and this would have added their author's work to a
     * version of python3.
     *
     * **Where no layer is found, the import is refused** rather than splitting
     * again: see the stock-copy branch of {@see classify()}. So this method
     * never has to be right about an awkward shape, only about the ordinary
     * one -- a split built-in with its layer -- and anything else fails loudly.
     * The awkward shape is a stock copy that has itself been split, which the
     * manager's editor no longer allows anyone to create.
     *
     * @param prototype $here the prototype the uuid matched.
     * @param prototype_repository $repo the repository to read through.
     * @return prototype the local copy to compare and write to.
     */
    private static function local_copy_of(prototype $here, prototype_repository $repo): prototype {
        if (!$here->builtin) {
            return $here;
        }

        foreach ($repo->children_of($here->id) as $child) {
            if (!$child->builtin && prototype_installer::builtin_uuid($child->name) === $here->uuid) {
                return $child;
            }
        }

        return $here;
    }

    /**
     * Whether the file says anything this prototype does not already hold.
     *
     * The content a version carries, all of it: the overrides, the summary,
     * the documentation **and the support files**.
     *
     * The files were left out at first, on the grounds that comparing them
     * would mean reading a library's megabytes. That was a plain bug rather
     * than a trade: in `python3_scratchpad` nearly all the functionality *is*
     * in the support files, so the one prototype where a release is most
     * likely to change something was the one where the change could not be
     * seen, and the import reported it unchanged and imported nothing.
     *
     * **The comparison costs no file reads.** The incoming bytes have to be
     * decoded whatever is compared, since they arrive base64 inside the XML;
     * the local side is `stored_file`'s content hash, which is a column. So
     * the premise of the original comment was wrong as well as its
     * conclusion -- which matters, because this fires on every row of a newer
     * release imported over an older one, and that is decision 32's main use
     * case rather than a rare one.
     *
     * **The text is compared in the form a file can carry**, which is what
     * {@see as_carried()} settles and is the whole of what went wrong twice.
     *
     * @param object $definition the definition the file carried.
     * @param prototype $here the local prototype.
     * @param prototype_repository $repo the repository to read through.
     * @return bool true if a new version would record nothing new.
     */
    private static function unchanged_from(
        object $definition,
        prototype $here,
        prototype_repository $repo
    ): bool {
        $version = $here->currentversion;
        if ($version === null) {
            return false;
        }

        $incoming = json_decode($definition->overrides, true) ?: [];
        $local = $version->overrides->to_array();
        ksort($incoming);
        ksort($local);

        return $incoming == $local
            && self::as_carried($definition->summary) === self::as_carried($version->summary)
            && self::as_carried($definition->documentation) === self::as_carried($version->documentation)
            && chain_transport::files_match($definition->files, $here, $version->id, $repo);
    }

    /**
     * A text field as a file is able to carry it.
     *
     * **Compare what the transport preserves, not what the database holds.**
     * Twice now a prototype exported from a site has read back as a changed
     * version of itself, both times because the comparison asked for a byte
     * match on a value the file is incapable of carrying:
     *
     * - **Line endings.** XML 1.0 requires a parser to normalise `\r\n` and a
     *   lone `\r` to `\n` (section 2.11), so a `\r` cannot survive the round
     *   trip at all. Documentation typed into a browser arrives as CRLF, so
     *   this is the ordinary case rather than an edge one: on the development
     *   site three of six prototypes in one export differed by nothing else.
     * - **Leading and trailing space**, because the file is read back through
     *   `qformat_xml::getpath(..., true)`, which trims.
     *
     * Only the free text needs it. The overrides travel as a JSON document
     * inside the XML text, so `json_encode()` has already escaped every
     * control character into a `\r` or `\n` escape sequence that the XML
     * parser never sees as a line ending -- which is why a template with CRLF
     * in it compares equal and these two did not.
     *
     * @param string|null $text the stored or carried value.
     * @return string the value as it survives a round trip.
     */
    private static function as_carried(?string $text): string {
        return trim(str_replace(["\r\n", "\r"], "\n", (string) $text));
    }

    /**
     * Every prototype definition the file carries, parents first, once each.
     *
     * Null rather than an empty list where the file holds **questions**: those
     * carry their chain's definitions too, so a question file would otherwise
     * read here as a perfectly good library import, silently installing the
     * prototypes and dropping every question on the floor. `prototypetype` is
     * what tells the two apart, and it is the exporting site's answer to *what
     * is this file for*.
     *
     * **How many prototypes the file names is counted as well as how many it
     * defines**, and the two differ by design: a built-in or *Site defaults*
     * is named by uuid and never defined, since decision 34 leaves it to be
     * found on the receiving site. A file with names but no definitions is
     * therefore a file of built-ins rather than an empty one.
     *
     * @param string $xml the file's contents.
     * @return array{definitions: array, prototypes: int}|null what the file
     *      holds, or null if it is a question file.
     */
    private static function definitions_in(string $xml): ?array {
        global $CFG;

        require_once($CFG->dirroot . '/question/format/xml/format.php');

        $format = new \qformat_xml();
        $parsed = class_exists('\\core\\xml_parser')
            ? (new \core\xml_parser())->parse($xml, 0, 'UTF-8', true)
            : xmlize($xml, 0, 'UTF-8', true);

        $definitions = [];
        $prototypes = 0;
        foreach ($format->getpath($parsed, ['quiz', '#', 'question'], []) as $questionxml) {
            if ($format->getpath($questionxml, ['@', 'type'], '') !== 'coderunner') {
                // A category element, or another question type's question.
                continue;
            }
            if ((int) $format->getpath($questionxml, ['#', 'prototypetype', 0, '#'], 0) === 0) {
                return null;
            }

            $chain = chain_transport::read_for($questionxml, $format);
            if ($chain === null) {
                // A CodeRunner 5 file, or a 6.0 one from before the uuid.
                continue;
            }
            $prototypes++;
            foreach ($chain['chain'] as $definition) {
                $definitions[$definition->uuid] = $definition;
            }
        }

        return ['definitions' => array_values($definitions), 'prototypes' => $prototypes];
    }
}
