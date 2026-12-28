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
 * Unit tests for reading a prototype export file into a library.
 *
 * @package   qtype_coderunner
 * @copyright 2026 Richard Lobb, The University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_coderunner\v6;

use local_coderunner_manager\prototype_repository;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/coderunner/questiontype.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');

/**
 * The manager's import door: what a file would do, and then doing it.
 *
 * Every fixture here is a real export file rather than hand-written XML, so
 * that the two halves of decision 36 are tested against each other: a file the
 * emitter would not produce proves nothing about an import.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(prototype_import::class)]
#[\PHPUnit\Framework\Attributes\Group('qtype_coderunner')]
final class prototype_import_test extends \advanced_testcase {
    /** @var prototype_repository the manager's repository. */
    private prototype_repository $repo;

    /** @var int the course whose library is imported into. */
    private int $courseid;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->repo = new prototype_repository();
        $this->courseid = (int) $this->getDataGenerator()->create_course()->id;
    }

    /**
     * A file this site has never seen creates its prototypes, parents first.
     */
    public function test_an_unknown_library_is_created(): void {
        $xml = $this->library_file();
        $this->empty_the_library();

        $plan = prototype_import::plan($xml, $this->courseid);
        $this->assertNull($plan['problem']);
        $this->assertSame(
            [prototype_import::CREATE, prototype_import::CREATE],
            array_column($plan['entries'], 'action')
        );
        $this->assertSame(['base', 'child'], array_column($plan['entries'], 'name'), 'Parents first.');

        $done = prototype_import::apply($xml, $this->courseid);
        $this->assertSame(['base', 'child'], $done['created']);

        $child = $this->by_name('child');
        $this->assertSame(
            'BASE TEMPLATE',
            $this->repo->chain_for($child->id)->resolve()->get('template'),
            'The chain must be rebuilt, not flattened: the template comes from the parent.'
        );
    }

    /**
     * A newer release of a library this site already has adds versions.
     *
     * Design section 9's rule, and the difference between this door and the
     * question import's, which adopts and leaves the local copy alone.
     */
    public function test_a_newer_release_adds_a_version(): void {
        $this->library_file();
        $child = $this->by_name('child');

        // The release: the child's own override changes.
        $this->repo->save_new_version(
            $child,
            new override_set(['penaltyregime' => '0, 0, 50, ...'], 'child'),
            $child->parentid(),
            'a newer release',
            ''
        );
        $xml = prototype_export::file_for([$this->by_name('base'), $this->by_name('child')], $this->repo);

        // Put the library back as it was, so the file is ahead of the site.
        $this->repo->save_new_version(
            $this->by_name('child'),
            new override_set(['penaltyregime' => '10, 20, ...'], 'child'),
            $child->parentid(),
            '',
            ''
        );
        $versionsbefore = count($this->repo->history($child->id));

        $plan = prototype_import::plan($xml, $this->courseid);
        $actions = array_combine(array_column($plan['entries'], 'name'), array_column($plan['entries'], 'action'));
        $this->assertSame(prototype_import::VERSION, $actions['child']);
        $this->assertSame(prototype_import::UNCHANGED, $actions['base'], 'The ancestor the file did not change.');

        $done = prototype_import::apply($xml, $this->courseid);
        $this->assertSame(['child'], $done['versioned']);
        $this->assertSame(['base'], $done['unchanged']);
        $this->assertCount(
            $versionsbefore + 1,
            $this->repo->history($child->id),
            'The incoming content should arrive as one new version.'
        );
        $this->assertSame(
            '0, 0, 50, ...',
            $this->repo->chain_for($this->by_name('child')->id)->resolve()->get('penaltyregime'),
            "The new version must hold the file's value."
        );
    }

    /**
     * An import onto a prototype with an unpublished draft discards the draft,
     * and says which one it discarded.
     *
     * The discard is what keeps a draft related to the published version: left
     * alone it would be older than the version just imported, which the editor
     * opens in preference to it, so the author would see stale content with no
     * sign of what arrived and publishing it would revert the import. Losing
     * it silently is the part that would be indefensible, so the report is
     * tested alongside the behaviour.
     */
    public function test_an_import_discards_an_outstanding_draft_and_says_so(): void {
        $this->library_file();
        $child = $this->by_name('child');

        $this->repo->save_new_version(
            $child,
            new override_set(['penaltyregime' => '0, 0, 50, ...'], 'child'),
            $child->parentid(),
            'a newer release',
            ''
        );
        $xml = prototype_export::file_for([$this->by_name('base'), $this->by_name('child')], $this->repo);
        $this->repo->save_new_version(
            $this->by_name('child'),
            new override_set(['penaltyregime' => '10, 20, ...'], 'child'),
            $child->parentid(),
            '',
            ''
        );

        // The author is part way through an edit of their own when the file
        // arrives.
        $drafted = $this->repo->save_draft(
            $this->by_name('child'),
            new override_set(['penaltyregime' => 'MINE'], 'child'),
            $child->parentid()
        );
        $draftversion = $drafted->draftversion->version;

        $done = prototype_import::apply($xml, $this->courseid);

        $this->assertSame(['child'], $done['versioned']);
        $this->assertSame(
            ['child' => $draftversion],
            $done['draftsdiscarded'],
            'The import must name the draft it discarded, or the author never learns of it.'
        );
        $this->assertFalse(
            $this->by_name('child')->has_draft(),
            'A draft older than the version just imported was left behind.'
        );
        $this->assertSame(
            '0, 0, 50, ...',
            $this->repo->chain_for($this->by_name('child')->id)->resolve()->get('penaltyregime'),
            "The file's value must be what the prototype now resolves to."
        );
    }

    /**
     * An import that touches nothing reports no discarded drafts, so the
     * sentence is absent rather than empty.
     */
    public function test_an_import_that_changes_nothing_discards_no_draft(): void {
        $xml = $this->library_file();
        $drafted = $this->repo->save_draft(
            $this->by_name('child'),
            new override_set(['penaltyregime' => 'MINE'], 'child'),
            $this->by_name('child')->parentid()
        );

        $done = prototype_import::apply($xml, $this->courseid);

        $this->assertSame([], $done['draftsdiscarded']);
        $this->assertTrue(
            $this->repo->get_or_fail($drafted->id)->has_draft(),
            'Nothing was published, so nothing should have ended the draft.'
        );
    }

    /**
     * Importing the same file twice changes nothing the second time.
     */
    public function test_re_importing_is_idempotent(): void {
        $xml = $this->library_file();
        $this->empty_the_library();
        prototype_import::apply($xml, $this->courseid);

        $child = $this->by_name('child');
        $versions = count($this->repo->history($child->id));

        $done = prototype_import::apply($xml, $this->courseid);

        $this->assertSame([], $done['created']);
        $this->assertSame([], $done['versioned']);
        $this->assertSame(['base', 'child'], $done['unchanged']);
        $this->assertCount($versions, $this->repo->history($child->id));
    }

    /**
     * A name held under another identity is a question, not a refusal.
     *
     * The case the author hit on 10 December, and the reason the refusal that
     * stood here went: a prototype's uuid is minted where it is created, so
     * `python3_scratchpad` migrated from CodeRunner 5 has a different random
     * one on every site that migrated it. A mismatch between two sites is
     * therefore the ordinary case and not evidence of anything, and refusing
     * on it blocked the commonest use of the page -- carrying a working
     * prototype to a site whose copy has gone stale.
     */
    public function test_a_name_match_is_a_question_rather_than_a_refusal(): void {
        [$xml, $mine] = $this->name_collision();

        $plan = prototype_import::plan($xml, $this->courseid);
        $this->assertNull($plan['problem']);
        $entry = $plan['entries'][0];

        $this->assertSame(prototype_import::VERSION, $entry['action']);
        $this->assertNull($entry['reason'], 'A name match is asked about, not refused.');
        $this->assertTrue($entry['matchedbyname'], 'The preview has to be able to say how it was found.');
        $this->assertSame($mine->id, $entry['localid']);
        $this->assertSame($mine->uuid, $entry['localuuid']);
        $this->assertNotSame($mine->uuid, $entry['uuid'], 'The identities differ: that is the whole case.');
        $this->assertSame('scratchpad (2)', $entry['freshname']);
        $this->assertSame(
            prototype_import::CHOICE_SKIP,
            prototype_import::default_choice($entry),
            'Weaker evidence has to mean a weaker default, not a refusal.'
        );
    }

    /**
     * An unanswered name match leaves the local prototype exactly as it was.
     */
    public function test_a_name_match_defaults_to_leaving_the_local_copy_alone(): void {
        [$xml, $mine] = $this->name_collision();
        $versions = count($this->repo->history($mine->id));

        $done = prototype_import::apply($xml, $this->courseid);

        $this->assertSame(['scratchpad'], $done['skipped']);
        $this->assertSame([], $done['versioned']);
        $this->assertSame([], $done['fresh']);
        $this->assertCount($versions, $this->repo->history($mine->id));
        $this->assertSame(
            'AS IT IS HERE',
            $this->repo->chain_for($mine->id)->resolve()->get('template'),
            'Silence must not be read as consent where the identifiers disagree.'
        );
    }

    /**
     * An answer the import does not recognise leaves it alone as well.
     */
    public function test_an_unrecognised_answer_to_a_name_match_leaves_it_alone(): void {
        [$xml, $mine, $fileuuid] = $this->name_collision();

        $done = prototype_import::apply($xml, $this->courseid, [$fileuuid => 'something else']);

        $this->assertSame(['scratchpad'], $done['skipped']);
        $this->assertSame([], $done['versioned']);
    }

    /**
     * Told that the two names mean one question type, it versions over it --
     * and leaves the local prototype's own identity alone.
     *
     * Adopting the file's uuid was considered and rejected by the author on
     * 10 December: a prototype exported from here to other sites is known to
     * all of them by the identity this would overwrite, so repairing one
     * import would break theirs. The file is no more authoritative than the
     * library receiving it.
     */
    public function test_a_name_match_can_be_versioned_onto_the_local_copy(): void {
        [$xml, $mine, $fileuuid] = $this->name_collision();
        $versions = count($this->repo->history($mine->id));

        $done = prototype_import::apply($xml, $this->courseid, [$fileuuid => prototype_import::CHOICE_VERSION]);

        $this->assertSame(['scratchpad'], $done['versioned']);
        $this->assertCount($versions + 1, $this->repo->history($mine->id));
        $this->assertSame(
            'AS EXPORTED',
            $this->repo->chain_for($mine->id)->resolve()->get('template'),
            "The local prototype has to end up holding the file's content."
        );
        $this->assertSame(
            $mine->uuid,
            $this->repo->get_or_fail($mine->id)->uuid,
            'And its own identity, which other sites may already know it by, must be untouched.'
        );
    }

    /**
     * Or imports it as a question type of its own, under a free name.
     */
    public function test_a_name_match_can_become_a_new_question_type(): void {
        [$xml, $mine, $fileuuid] = $this->name_collision();

        $done = prototype_import::apply($xml, $this->courseid, [$fileuuid => prototype_import::CHOICE_FRESH]);

        $this->assertSame(['scratchpad (2)'], $done['fresh']);
        $this->assertSame(
            'AS IT IS HERE',
            $this->repo->chain_for($mine->id)->resolve()->get('template'),
            'The prototype it shared a name with is left as it was.'
        );
        $this->assertSame(
            'AS EXPORTED',
            $this->repo->chain_for($this->by_name('scratchpad (2)')->id)->resolve()->get('template')
        );
    }

    /**
     * A name match no longer stops the rest of the file.
     *
     * It is not a refusal, so the stop-on-error rule does not reach it: the
     * prototypes the file brings that this site does not have still arrive,
     * and the one sharing a name waits for an answer.
     */
    public function test_a_name_match_does_not_stop_the_rest_of_the_file(): void {
        $xml = $this->library_file();
        $this->empty_the_library();

        // Something of this user's own, of the same name as the file's child.
        $this->repo->create('child', $this->courseid, new override_set(['template' => 'MINE'], 'child'));

        $done = prototype_import::apply($xml, $this->courseid);

        $this->assertSame([], $done['refused']);
        $this->assertSame(['base'], $done['created']);
        $this->assertSame(['child'], $done['skipped']);
        $this->assertSame(
            'MINE',
            $this->repo->chain_for($this->by_name('child')->id)->resolve()->get('template')
        );
    }

    /**
     * An identical file can still be imported as a separate question type.
     *
     * This is how an author duplicates a type through a file, and it was
     * unreachable until 14 December 2026: the plan offered no choices at all on
     * an unchanged row, so an export-and-reimport round trip -- the obvious way
     * to copy a prototype, and the first thing an author tries -- appeared to
     * do nothing whatever. The row still *defaults* to doing nothing; what it
     * no longer does is refuse to be asked.
     */
    public function test_an_unchanged_file_can_still_be_imported_as_a_copy(): void {
        $original = $this->repo->create(
            'duplicand',
            $this->courseid,
            new override_set(['template' => 'ORIGINAL'], 'duplicand')
        );
        $xml = prototype_export::file($original, $this->repo);

        // The file describes exactly what is here, which is the case that used
        // to be unanswerable.
        $plan = prototype_import::plan($xml, $this->courseid);
        $this->assertSame(prototype_import::UNCHANGED, $plan['entries'][0]['action']);
        $this->assertSame(
            [prototype_import::CHOICE_SKIP, prototype_import::CHOICE_FRESH],
            prototype_import::allowed_choices($plan['entries'][0]),
            'Adding a version to a file that changes nothing is not worth offering.'
        );
        $this->assertSame(
            prototype_import::CHOICE_SKIP,
            prototype_import::default_choice($plan['entries'][0]),
            'Doing nothing must remain what an unanswered form does.'
        );
        $this->assertNotEmpty($plan['entries'][0]['freshname'], 'The offer has to name the name it would use.');

        $done = prototype_import::apply($xml, $this->courseid, [$original->uuid => prototype_import::CHOICE_FRESH]);

        $this->assertSame([], $done['unchanged'] ?? []);
        $this->assertCount(1, $done['fresh'], 'The copy is reported as a fresh question type.');
        $copy = $this->repo->find_by_name_for_course($done['fresh'][0], $this->courseid);
        $this->assertNotNull($copy);
        $this->assertNotSame($original->id, $copy->id, 'The original must be left alone.');
        $this->assertNotSame($original->uuid, $copy->uuid, 'A copy is a question type of its own.');
        $this->assertSame(
            'ORIGINAL',
            $this->repo->chain_for($copy->id)->resolve()->get('template'),
            'The copy has to hold what the file described.'
        );
    }

    /**
     * Where the file's content is what the name match already holds, nothing
     * is done unless the author asks for a copy.
     *
     * *Add as a new question type* is offered on such a row and is the subject
     * of {@see test_an_unchanged_file_can_still_be_imported_as_a_copy()}; what
     * this pins is that it is not the default, so an import of a file that
     * changes nothing goes on changing nothing.
     */
    public function test_a_name_match_holding_the_same_content_is_unchanged(): void {
        $prototype = $this->repo->create(
            'twin',
            $this->courseid,
            new override_set(['template' => 'THE SAME'], 'twin')
        );
        $xml = prototype_export::file($prototype, $this->repo);
        $this->repo->delete($prototype);
        $mine = $this->repo->create(
            'twin',
            $this->courseid,
            new override_set(['template' => 'THE SAME'], 'twin')
        );

        $plan = prototype_import::plan($xml, $this->courseid);
        $this->assertSame(prototype_import::UNCHANGED, $plan['entries'][0]['action']);
        $this->assertTrue($plan['entries'][0]['matchedbyname']);

        $done = prototype_import::apply($xml, $this->courseid);
        $this->assertSame(['twin'], $done['unchanged']);
        $this->assertSame(
            $mine->uuid,
            $this->repo->get_or_fail($mine->id)->uuid,
            'Agreeing about the content is not a reason to take the file\'s identity either.'
        );
    }

    /**
     * A site prototype is not a teacher's to add a version to.
     *
     * Both lookups reach site scope from a course import, because both have
     * to: a name is unique across a course and the site together, and a
     * question in a course resolves a site prototype as readily as its own.
     * So the match may be a prototype the author may not write to -- design
     * section 8 reserves a site prototype to an administrator whatever the
     * capability says, which is what `may_edit()` enforces for the editor.
     * *Add a version* is then not among the answers, and is not acted on if
     * it is posted anyway; importing it as a question type of their own is.
     */
    public function test_a_teacher_may_not_version_a_site_prototype(): void {
        // Exported from somewhere else, so its identity is one this site has
        // never seen, and named as a site prototype here.
        $theirs = $this->repo->create(
            'sitewide',
            $this->courseid,
            new override_set(['template' => 'AS EXPORTED'], 'sitewide')
        );
        $xml = prototype_export::file($theirs, $this->repo);
        $fileuuid = $theirs->uuid;
        $this->repo->delete($theirs);

        $sitecopy = $this->repo->create(
            'sitewide',
            (int) SITEID,
            new override_set(['template' => 'AS IT IS HERE'], 'sitewide')
        );

        // An editing teacher, who holds `qtype/coderunner:management` in the
        // course by archetype -- which is what the import page requires --
        // and nothing at all at site level. That is the whole of the case.
        $this->setUser($this->getDataGenerator()->create_and_enrol(
            get_course($this->courseid),
            'editingteacher'
        ));
        $this->assertTrue(
            has_capability('qtype/coderunner:management', \context_course::instance($this->courseid)),
            'The fixture is only a fixture if they may import into their own course.'
        );
        $this->assertFalse(
            has_capability('qtype/coderunner:management', \context_system::instance()),
            'And only if they hold nothing at site level.'
        );

        $entry = prototype_import::plan($xml, $this->courseid)['entries'][0];
        $this->assertSame(prototype_import::VERSION, $entry['action']);
        $this->assertFalse($entry['mayversion']);
        $this->assertSame(
            [prototype_import::CHOICE_SKIP, prototype_import::CHOICE_FRESH],
            prototype_import::allowed_choices($entry),
            'A version of a site prototype must not be among the answers offered.'
        );

        // Posted anyway, which is what the allowed list is checked against.
        $done = prototype_import::apply($xml, $this->courseid, [$fileuuid => prototype_import::CHOICE_VERSION]);
        $this->assertSame([], $done['versioned']);
        $this->assertSame(['sitewide'], $done['skipped']);
        $this->assertSame(
            'AS IT IS HERE',
            $this->repo->chain_for($sitecopy->id)->resolve()->get('template'),
            'The site prototype has to be exactly as it was.'
        );

        // And the answer that is theirs to make still works.
        $done = prototype_import::apply($xml, $this->courseid, [$fileuuid => prototype_import::CHOICE_FRESH]);
        $this->assertSame(['sitewide (2)'], $done['fresh']);
    }

    /**
     * A question file is refused rather than quietly read as a library.
     *
     * A question carries its chain's definitions too, so without this a
     * question file would install the prototypes and drop every question.
     */
    public function test_a_question_file_is_not_a_library(): void {
        $prototype = $this->repo->create(
            'for_a_question',
            $this->courseid,
            new override_set(['template' => 'T'], 'for_a_question')
        );
        $questionxml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n"
            . "  <question type=\"coderunner\">\n"
            . "    <name><text>a question</text></name>\n"
            . "    <prototypetype>0</prototypetype>\n"
            . "    <coderunnertype>for_a_question</coderunnertype>\n"
            . "    <prototypeuuid>{$prototype->uuid}</prototypeuuid>\n"
            . "  </question>\n</quiz>\n";

        $plan = prototype_import::plan($questionxml, $this->courseid);

        $this->assertSame(prototype_import::QUESTIONS, $plan['problem']);
        $this->assertSame([], $plan['entries']);
    }

    /**
     * A file of built-ins is a library like any other, and can rescue one.
     *
     * **This test asserted the opposite until 29 November**, and the lock-out
     * it described is why: the author deleted the built-ins no question used,
     * went to re-import the file he had exported of them, and was told it held
     * only types every site already has. Nothing could bring them back.
     *
     * Decision 34's exclusion is about an *ancestor* -- a built-in that comes
     * along incidentally, which the receiving site finds for itself -- and
     * never about the prototype the author asked for. So a built-in in the
     * selection travels, and a site missing it gets it back.
     */
    public function test_a_file_of_builtins_can_be_imported(): void {
        $builtin = $this->repo->create(
            'a_builtin',
            (int) SITEID,
            new override_set(['template' => 'T'], 'a_builtin'),
            null,
            '',
            '',
            true
        );
        $xml = prototype_export::file($builtin, $this->repo);

        // While this site still has it, the file says nothing new: the import
        // must not manufacture a version of every built-in it is shown.
        $plan = prototype_import::plan($xml, (int) SITEID);
        $this->assertNull($plan['problem']);
        $this->assertSame([prototype_import::UNCHANGED], array_column($plan['entries'], 'action'));

        // Deleted, as the author deleted the ones no question used.
        $this->repo->delete($this->repo->find_by_name_for_course('a_builtin', (int) SITEID));

        $plan = prototype_import::plan($xml, (int) SITEID);
        $this->assertSame([prototype_import::CREATE], array_column($plan['entries'], 'action'));

        $done = prototype_import::apply($xml, (int) SITEID);
        $this->assertSame(['a_builtin'], $done['created']);
        $this->assertSame(
            'T',
            $this->repo->chain_for(
                $this->repo->find_by_name_for_course('a_builtin', (int) SITEID)->id
            )->resolve()->get('template'),
            'The built-in has to come back with its settings.'
        );
    }

    /**
     * A built-in reached as an ancestor is not in the plan at all.
     *
     * The other half of the rule, and what decision 34 is actually for: the
     * child was asked for and the built-in above it was not, so the file names
     * it as a `<parentuuid>` only and the receiving site uses its own copy.
     *
     * It is not in `namedonly` either, which counts a prototype the file *names
     * as a question's own* and does not define -- so with the export fixed
     * that count is zero for anything this version writes, and non-zero only
     * for the older files {@see test_a_file_from_before_the_export_fix_says_so}
     * is about.
     */
    public function test_an_ancestor_builtin_is_not_planned(): void {
        $builtin = $this->repo->create(
            'another_builtin',
            (int) SITEID,
            new override_set(['template' => 'T'], 'another_builtin'),
            null,
            '',
            '',
            true
        );
        $mine = $this->repo->create(
            'mine',
            $this->courseid,
            new override_set(['penaltyregime' => '10, 20, ...'], 'mine'),
            $builtin->id
        );

        $plan = prototype_import::plan(prototype_export::file($mine, $this->repo), $this->courseid);

        $this->assertNull($plan['problem']);
        $this->assertSame(['mine'], array_column($plan['entries'], 'name'));
        $this->assertSame(0, $plan['namedonly'], 'An ancestor is not a prototype the file ships.');
        $this->assertStringContainsString(
            "<parentuuid>{$builtin->uuid}</parentuuid>",
            prototype_export::file($mine, $this->repo),
            'The child still has to say which built-in it hangs from.'
        );

        // And ticking both carries both, which is what *Select all* does.
        $both = prototype_import::plan(
            prototype_export::file_for([$builtin, $mine], $this->repo),
            $this->courseid
        );
        $this->assertSame(['another_builtin', 'mine'], array_column($both['entries'], 'name'));
        $this->assertSame(0, $both['namedonly']);
    }

    /**
     * A file from before the export fix still says why it holds nothing.
     *
     * The `builtins` problem is now reachable only this way -- every prototype
     * the file names is one it does not define -- because the current exporter
     * always carries the selection itself. The branch stays, because the files
     * that older CodeRunner 6 wrote are out there, and the message now says
     * what to do about one: export it again.
     */
    public function test_a_file_from_before_the_export_fix_says_so(): void {
        $builtin = $this->repo->create(
            'a_builtin',
            (int) SITEID,
            new override_set(['template' => 'T'], 'a_builtin'),
            null,
            '',
            '',
            true
        );

        // A real export file with the element that version did not write
        // taken back out of it, which is all that distinguished one.
        $old = preg_replace(
            '|\s*<prototypechain>.*</prototypechain>|s',
            '',
            prototype_export::file($builtin, $this->repo)
        );

        $plan = prototype_import::plan($old, $this->courseid);

        $this->assertSame(prototype_import::BUILTINS, $plan['problem']);
        $this->assertSame(1, $plan['namedonly'], 'The file names one prototype and defines none.');
        $this->assertSame([], $plan['entries']);
    }

    /**
     * A file with no CodeRunner prototypes in it says so.
     */
    public function test_an_empty_file_says_so(): void {
        $plan = prototype_import::plan(
            "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n</quiz>\n",
            $this->courseid
        );

        $this->assertSame(prototype_import::NOTHING, $plan['problem']);
    }

    /**
     * A copy in another course is not matched, and not written to.
     *
     * `find_one_by_uuid()` falls back to any course's copy, which is right for
     * a restore -- the alternative there is a duplicate -- and wrong for an
     * import: matching course B's copy from a page about course A would add a
     * version to B's prototype and change every question in B that resolves
     * against it. Found by rendering the preview for a course that had neither
     * prototype and seeing both reported as already here.
     */
    public function test_another_courses_copy_is_not_matched(): void {
        $xml = $this->library_file();
        $theirs = $this->by_name('child');
        $theirversions = count($this->repo->history($theirs->id));

        // A second course, which has never seen this library.
        $elsewhere = (int) $this->getDataGenerator()->create_course()->id;

        $plan = prototype_import::plan($xml, $elsewhere);
        $this->assertSame(
            [prototype_import::CREATE, prototype_import::CREATE],
            array_column($plan['entries'], 'action'),
            "Another course's copies must read as absent here."
        );

        $done = prototype_import::apply($xml, $elsewhere);
        $this->assertSame(['base', 'child'], $done['created']);
        $this->assertCount(
            $theirversions,
            $this->repo->history($theirs->id),
            "The other course's prototype must be untouched."
        );
        // Each scope holds its own copy, and under decision 40 each copy holds
        // its own identifier: one prototype per identifier per site.
        $this->assertCount(
            1,
            $this->repo->find_by_uuid($theirs->uuid),
            'The other course keeps sole possession of its identifier.'
        );
        $mine = $this->repo->find_by_name_for_course('base', $elsewhere);
        $this->assertNotNull($mine, 'This scope still gets its own copy.');
        $this->assertNotSame($theirs->uuid, $mine->uuid, 'With an identifier of its own.');
    }

    /**
     * A summary that differs only in trailing space is unchanged.
     *
     * The file carries text through `writetext()` and it returns through
     * `getpath(..., true)`, which trims, so a stored summary ending in a space
     * cannot be represented in a file. Comparing bytes therefore reported an
     * unchanged prototype as changed for ever -- seen on the development site,
     * where `python3`'s summary ends in a space and a file exported from that
     * very site read back as a new version of it.
     */
    public function test_whitespace_alone_is_not_a_change(): void {
        $prototype = $this->repo->create(
            'trailing',
            $this->courseid,
            new override_set(['template' => 'T'], 'trailing'),
            null,
            'Runs stock Python3 '
        );
        $xml = prototype_export::file($prototype, $this->repo);

        $plan = prototype_import::plan($xml, $this->courseid);

        $this->assertSame(
            [prototype_import::UNCHANGED],
            array_column($plan['entries'], 'action'),
            'A round trip through the file must not read as a change.'
        );
    }

    /**
     * A real exported file, imported into a site that has never seen it, and
     * then re-planned.
     *
     * **The fixture is an unedited export from the development site**, which
     * is the point of it: a hand-written one carries only the oddities its
     * author thought of, and the two bugs this import has had were both
     * real-world text that no fixture would have contained -- a summary ending
     * in a space, and documentation with CRLF line endings. This one has the
     * CRLF. It is `c_function` because that is the smallest genuine export on
     * that site with those line endings in it and no support files: 6 KB,
     * where the library export the author first offered was 1.6 MB, ten times
     * everything else in this directory.
     *
     * Its parent is a built-in, which decision 34 keeps out of the file, so it
     * arrives here as a root -- the documented degradation for an ancestor the
     * receiving site does not have.
     */
    public function test_a_real_exported_file_imports_and_then_settles(): void {
        $xml = file_get_contents(__DIR__ . '/../fixtures/prototype_export_c_function.xml');

        $plan = prototype_import::plan($xml, $this->courseid);
        $this->assertNull($plan['problem']);
        $this->assertSame(['c_function'], array_column($plan['entries'], 'name'));
        $this->assertSame([prototype_import::CREATE], array_column($plan['entries'], 'action'));

        $done = prototype_import::apply($xml, $this->courseid);
        $this->assertSame(['c_function'], $done['created']);

        $landed = $this->by_name('c_function');
        $this->assertNotNull($landed);
        $this->assertNull($landed->parentid(), 'A built-in ancestor does not travel, so this arrives a root.');
        $this->assertStringContainsString(
            'write-a-function',
            $landed->currentversion->documentation,
            'The documentation must have survived the round trip.'
        );

        // And the file now says nothing new, which is the property that broke
        // twice: a prototype imported from a file must not read as changed by
        // that same file.
        $again = prototype_import::plan($xml, $this->courseid);
        $this->assertSame([prototype_import::UNCHANGED], array_column($again['entries'], 'action'));
    }

    /**
     * Documentation with CRLF line endings is not a change.
     *
     * The bug the author found by exporting six of his own prototypes and
     * importing them back into the same course: three read as *New version*
     * against identical version numbers. XML 1.0 requires a parser to
     * normalise `\r\n` to `\n` (section 2.11), so a `\r` cannot survive the
     * round trip and a stored CRLF value is not representable in a file.
     * Documentation typed into a browser arrives as CRLF, so this is the
     * ordinary case and not an edge one.
     *
     * The overrides are deliberately given CRLF too, and must *not* need the
     * same treatment: they travel as JSON inside the XML text, so the escaping
     * has already turned every `\r` into a two-character escape that the XML
     * parser never sees as a line ending.
     */
    public function test_crlf_line_endings_are_not_a_change(): void {
        $prototype = $this->repo->create(
            'crlf',
            $this->courseid,
            new override_set(['template' => "line one\r\nline two\r\n"], 'crlf'),
            null,
            'a summary',
            "<p>First.</p>\r\n<p>Second.</p>\r\n"
        );
        $xml = prototype_export::file($prototype, $this->repo);

        $plan = prototype_import::plan($xml, $this->courseid);

        $this->assertSame(
            [prototype_import::UNCHANGED],
            array_column($plan['entries'], 'action'),
            'A file exported from this very site read back as a new version of it.'
        );
    }

    /**
     * A release that changes nothing but a support file is still a release.
     *
     * The comparison once left the files out, pleading the cost of reading
     * them, and `python3_scratchpad` is the case that makes that a bug rather
     * than a trade: nearly all of its behaviour is in its support files, so
     * the prototype most likely to change was the one whose change could not
     * be seen -- reported *unchanged*, and nothing imported.
     *
     * The unchanged half is asserted first and matters as much: the comparison
     * has to agree with the encoding the exporter used, or every file with a
     * support file in it would read as changed for ever.
     */
    public function test_a_changed_support_file_is_a_change(): void {
        $prototype = $this->repo->create(
            'needs_support',
            $this->courseid,
            new override_set(['template' => 'T'], 'needs_support')
        );
        $this->write_file($prototype, 'support.py', "VERSION = 1\n");

        $xml = prototype_export::file_for([$this->by_name('needs_support')], $this->repo);

        $this->assertSame(
            [prototype_import::UNCHANGED],
            array_column(prototype_import::plan($xml, $this->courseid)['entries'], 'action'),
            'A file exported from this library must read back as unchanged.'
        );

        // The library moves on, and the support file is the only difference
        // left between it and the file: same overrides, summary and
        // documentation.
        $local = $this->by_name('needs_support');
        $moved = $this->repo->save_new_version(
            $local,
            new override_set(['template' => 'T'], 'needs_support'),
            $local->currentversion->parentid,
            '',
            '',
            'a local edit of the support file',
            []
        );
        $this->write_file($moved, 'support.py', "VERSION = 2\n");

        $this->assertSame(
            [prototype_import::VERSION],
            array_column(prototype_import::plan($xml, $this->courseid)['entries'], 'action'),
            'A support file is content, and a difference in it is a difference.'
        );

        $done = prototype_import::apply($xml, $this->courseid);
        $this->assertSame(['needs_support'], $done['versioned']);
        $current = $this->by_name('needs_support');
        $files = $this->repo->version_files($current, $current->currentversion->id);
        $this->assertSame(
            "VERSION = 1\n",
            $files['support.py']->get_content(),
            "The new version must hold the file's copy of the support file."
        );
    }

    /**
     * A support file the file does not carry at all is a difference too.
     *
     * The direction that a hash comparison keyed by name gets right and a
     * count would not: the file carries one, the library holds two.
     */
    public function test_an_extra_local_support_file_is_a_change(): void {
        $prototype = $this->repo->create(
            'needs_support',
            $this->courseid,
            new override_set(['template' => 'T'], 'needs_support')
        );
        $this->write_file($prototype, 'support.py', "VERSION = 1\n");

        $xml = prototype_export::file_for([$this->by_name('needs_support')], $this->repo);
        $this->write_file($this->by_name('needs_support'), 'extra.py', "EXTRA = 1\n");

        $this->assertSame(
            [prototype_import::VERSION],
            array_column(prototype_import::plan($xml, $this->courseid)['entries'], 'action')
        );

        prototype_import::apply($xml, $this->courseid);
        $current = $this->by_name('needs_support');
        $this->assertSame(
            ['support.py'],
            array_keys($this->repo->version_files($current, $current->currentversion->id)),
            'The files are replaced by the file\'s set, not merged with it.'
        );
    }

    /**
     * A collision the author chooses to leave alone writes nothing.
     */
    public function test_a_collision_can_be_skipped(): void {
        [$xml, $local] = $this->collision();
        $versions = count($this->repo->history($local->id));

        $done = prototype_import::apply(
            $xml,
            $this->courseid,
            [$local->uuid => prototype_import::CHOICE_SKIP]
        );

        $this->assertSame(['drifted'], $done['skipped']);
        $this->assertSame([], $done['versioned']);
        $this->assertCount($versions, $this->repo->history($local->id), 'Skip has to write nothing at all.');
        $this->assertSame(
            'AS IT IS HERE',
            $this->repo->chain_for($local->id)->resolve()->get('template'),
            'The local content must be untouched.'
        );
    }

    /**
     * A collision can arrive as a separate question type instead.
     *
     * Under a free name and a fresh uuid, which is what makes it separate: a
     * child names its parent by uuid, so nothing here can inherit from it, and
     * the local prototype and everything under it are left as they were.
     */
    public function test_a_collision_can_become_a_new_question_type(): void {
        [$xml, $local] = $this->collision();

        $done = prototype_import::apply(
            $xml,
            $this->courseid,
            [$local->uuid => prototype_import::CHOICE_FRESH]
        );

        $this->assertSame(['drifted (2)'], $done['fresh'], 'The name has to be free, and this one was taken.');
        $this->assertSame([], $done['versioned']);

        $fresh = $this->by_name('drifted (2)');
        $this->assertNotEquals($local->uuid, $fresh->uuid, 'A separate type needs an identity of its own.');
        $this->assertSame(
            'AS EXPORTED',
            $this->repo->chain_for($fresh->id)->resolve()->get('template'),
            "The new type holds the file's content."
        );
        $this->assertSame(
            'AS IT IS HERE',
            $this->repo->chain_for($local->id)->resolve()->get('template'),
            'And the prototype it collided with is left as it was.'
        );
    }

    /**
     * An answer the import does not recognise is a new version.
     *
     * Which is what this door did before it asked anything, so a posted answer
     * that names nothing cannot do something the author did not ask for.
     */
    public function test_an_unrecognised_answer_adds_a_version(): void {
        [$xml, $local] = $this->collision();

        $done = prototype_import::apply($xml, $this->courseid, [$local->uuid => 'something else']);

        $this->assertSame(['drifted'], $done['versioned']);
    }

    /**
     * A built-in is split before the import is laid over it.
     *
     * `install_builtins()` restores an edited built-in on the next upgrade --
     * `prototype_installer_test` asserts that it does -- so an import written
     * straight onto a built-in would be undone by the next release. The split
     * is what makes it survive: CodeRunner's own copy keeps the uuid, the flag
     * and a ` (stock) ` name, and the imported content sits over it as a child,
     * which is where a later release's changes still flow through.
     */
    public function test_a_builtin_collision_splits_the_builtin_first(): void {
        // With the uuid the installer would give it, derived from the name
        // (decision 23), because that relation is how the layer is found
        // again after a split.
        $builtin = $this->repo->create(
            'a_builtin',
            (int) SITEID,
            new override_set(['template' => 'AS SHIPPED'], 'a_builtin'),
            null,
            '',
            '',
            true,
            \local_coderunner_manager\prototype_installer::builtin_uuid('a_builtin')
        );
        $xml = prototype_export::file($builtin, $this->repo);

        // The site's copy drifts, as an administrator's edit would make it.
        $this->repo->save_new_version(
            $builtin,
            new override_set(['template' => 'AS EDITED HERE'], 'a_builtin'),
            $builtin->currentversion->parentid
        );

        $plan = prototype_import::plan($xml, (int) SITEID);
        $this->assertSame([prototype_import::VERSION], array_column($plan['entries'], 'action'));
        $this->assertTrue($plan['entries'][0]['builtin'], 'The preview has to know it is about to split one.');

        $done = prototype_import::apply(
            $xml,
            (int) SITEID,
            [$builtin->uuid => prototype_import::CHOICE_VERSION]
        );
        $this->assertSame(['a_builtin'], $done['versioned']);

        // The stock copy: a new row, with the built-in's identity.
        $stock = $this->repo->find_by_name_for_course('a_builtin (stock)', (int) SITEID);
        $this->assertNotNull($stock, 'The built-in must still be on the site, under its stock name.');
        $this->assertSame($builtin->uuid, $stock->uuid, 'The installer finds it by this uuid.');
        $this->assertTrue((bool) $stock->builtin);

        // The row the import wrote to: the same prototype, now a child of
        // stock and no longer a built-in itself.
        $layer = $this->repo->get_or_fail($builtin->id);
        $this->assertFalse((bool) $layer->builtin);
        $this->assertSame($stock->id, $layer->currentversion->parentid);
        $this->assertSame(
            'AS SHIPPED',
            $this->repo->chain_for($layer->id)->resolve()->get('template'),
            "The file's content has to be what a question now resolves to."
        );
    }

    /**
     * Importing the same file onto a split built-in does not split it again.
     *
     * The uuid stays with the stock row, because that is how the installer
     * finds what to update, so a second import matches stock rather than the
     * layer that holds the content. Taken at face value it would compare the
     * file against pristine content and split a second time, which is a newer
     * release of a library -- decision 32's main case -- producing a second
     * layer instead of a second version.
     */
    public function test_a_second_import_matches_the_layer_not_the_stock_copy(): void {
        // With the uuid the installer would give it, derived from the name
        // (decision 23), because that relation is how the layer is found
        // again after a split.
        $builtin = $this->repo->create(
            'a_builtin',
            (int) SITEID,
            new override_set(['template' => 'AS SHIPPED'], 'a_builtin'),
            null,
            '',
            '',
            true,
            \local_coderunner_manager\prototype_installer::builtin_uuid('a_builtin')
        );
        $xml = prototype_export::file($builtin, $this->repo);
        $this->repo->save_new_version(
            $builtin,
            new override_set(['template' => 'AS EDITED HERE'], 'a_builtin'),
            $builtin->currentversion->parentid
        );
        prototype_import::apply($xml, (int) SITEID, [$builtin->uuid => prototype_import::CHOICE_VERSION]);

        // The same file again. The layer already holds exactly this.
        $plan = prototype_import::plan($xml, (int) SITEID);

        $this->assertSame([prototype_import::UNCHANGED], array_column($plan['entries'], 'action'));
        $this->assertSame($builtin->id, $plan['entries'][0]['localid'], 'The layer is this site\'s copy now.');
        $this->assertFalse($plan['entries'][0]['builtin'], 'And it is not a built-in, so nothing would be split.');

        prototype_import::apply($xml, (int) SITEID, [$builtin->uuid => prototype_import::CHOICE_VERSION]);
        $this->assertNull(
            $this->repo->find_by_name_for_course('a_builtin (stock) (stock)', (int) SITEID),
            'A second split would leave a stock copy of a stock copy.'
        );
    }

    /**
     * An import that lands on a stock copy is refused rather than splitting it.
     *
     * `local_copy_of()` sends a built-in match to the layer over it, which is
     * how a newer release of a library reaches the right row. Where it cannot
     * -- here because the administrator renamed their customised copy, so its
     * name no longer derives to the built-in's uuid -- the match stays on the
     * stock copy, and importing onto that would split it a second time and
     * change nothing a question resolves from. So it is refused and said.
     */
    public function test_an_import_landing_on_a_stock_copy_is_refused(): void {
        $builtin = $this->repo->create(
            'a_builtin',
            (int) SITEID,
            new override_set(['template' => 'AS SHIPPED'], 'a_builtin'),
            null,
            '',
            '',
            true,
            \local_coderunner_manager\prototype_installer::builtin_uuid('a_builtin')
        );
        $xml = prototype_export::file($builtin, $this->repo);

        // The administrator customises it, which splits it, and then renames
        // their copy -- an ordinary thing to do, and what hides the layer.
        $layer = $this->repo->split_builtin($builtin);
        $this->repo->save_new_version(
            $layer,
            new override_set(['template' => 'AS EDITED HERE'], $layer->name),
            $layer->currentversion->parentid
        );
        $this->repo->rename($this->repo->get_or_fail($layer->id), 'our_python');

        $plan = prototype_import::plan($xml, (int) SITEID);

        $this->assertSame([prototype_import::REFUSE], array_column($plan['entries'], 'action'));
        $this->assertSame('a_builtin (stock)', $plan['entries'][0]['name']);
        $reasons = array_filter(array_column($plan['entries'], 'reason'));
        $this->assertStringContainsString('a_builtin (stock)', reset($reasons));
        $this->assertStringContainsString('stock prototype', reset($reasons), 'It has to say what it refused.');

        // And a refusal imports nothing at all, as every other one does.
        $done = prototype_import::apply($xml, (int) SITEID, [
            $plan['entries'][0]['uuid'] => prototype_import::CHOICE_VERSION,
        ]);
        $this->assertSame(['a_builtin (stock)'], $done['refused']);
        $this->assertSame([], $done['versioned']);
        $this->assertNull(
            $this->repo->find_by_name_for_course('a_builtin (stock) (stock)', (int) SITEID),
            'Nothing may be split a second time.'
        );
    }

    /**
     * A file and a library that disagree about one prototype's content.
     *
     * @return array{0: string, 1: \local_coderunner_manager\prototype} the
     *      file, and the local prototype it collides with.
     */
    private function collision(): array {
        $prototype = $this->repo->create(
            'drifted',
            $this->courseid,
            new override_set(['template' => 'AS EXPORTED'], 'drifted')
        );
        $xml = prototype_export::file($prototype, $this->repo);

        $this->repo->save_new_version(
            $prototype,
            new override_set(['template' => 'AS IT IS HERE'], 'drifted'),
            $prototype->currentversion->parentid
        );

        return [$xml, $this->by_name('drifted')];
    }

    /**
     * A file and a library holding one name under two identities.
     *
     * Built the way the real case arises: the file is a real export of a
     * prototype, and the prototype it will meet on arrival is a separate one
     * of the same name, so its uuid was minted here and the file's elsewhere.
     * That is what two sites that each imported `python3_scratchpad` into
     * CodeRunner 5 and migrated it look like to each other.
     *
     * @return array{0: string, 1: \local_coderunner_manager\prototype, 2: string}
     *      the file, the local prototype it will meet, and the file's uuid.
     */
    private function name_collision(): array {
        $theirs = $this->repo->create(
            'scratchpad',
            $this->courseid,
            new override_set(['template' => 'AS EXPORTED'], 'scratchpad')
        );
        $xml = prototype_export::file($theirs, $this->repo);
        $fileuuid = $theirs->uuid;
        $this->repo->delete($theirs);

        $mine = $this->repo->create(
            'scratchpad',
            $this->courseid,
            new override_set(['template' => 'AS IT IS HERE'], 'scratchpad')
        );
        $this->assertNotSame($fileuuid, $mine->uuid, 'The fixture is only a fixture if the identities differ.');

        return [$xml, $mine, $fileuuid];
    }

    /**
     * Put a support file on a prototype's current version.
     *
     * @param \local_coderunner_manager\prototype $prototype the prototype.
     * @param string $filename the file's name.
     * @param string $content its content.
     */
    private function write_file(
        \local_coderunner_manager\prototype $prototype,
        string $filename,
        string $content
    ): void {
        get_file_storage()->create_file_from_string([
            'contextid' => $this->repo->file_contextid($prototype),
            'component' => prototype_repository::COMPONENT,
            'filearea' => prototype_repository::FILEAREA,
            'itemid' => $prototype->currentversion->id,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
    }

    /**
     * A two-prototype library, exported, with the fixture still in place.
     *
     * @return string the file.
     */
    private function library_file(): string {
        $parent = $this->repo->create(
            'base',
            $this->courseid,
            new override_set(['template' => 'BASE TEMPLATE'], 'base')
        );
        $this->repo->create(
            'child',
            $this->courseid,
            new override_set(['penaltyregime' => '10, 20, ...'], 'child'),
            $parent->id
        );

        return prototype_export::file_for([$this->by_name('base'), $this->by_name('child')], $this->repo);
    }

    /**
     * Delete the fixture, leaving a site that has never seen the file.
     *
     * Children first, since a prototype with dependants cannot go.
     */
    private function empty_the_library(): void {
        foreach (['child', 'base'] as $name) {
            $prototype = $this->by_name($name);
            if ($prototype !== null) {
                $this->repo->delete($prototype);
            }
        }
    }

    /**
     * One of this course's prototypes, by name.
     *
     * @param string $name the name.
     * @return \local_coderunner_manager\prototype|null the prototype.
     */
    private function by_name(string $name) {
        foreach ($this->repo->list_for_course($this->courseid) as $prototype) {
            if ($prototype->name === $name) {
                return $prototype;
            }
        }
        return null;
    }
}
