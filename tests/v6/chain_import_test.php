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
 * Unit tests for importing a question that carries its prototype chain.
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
 * Tests the import side of the one Moodle XML format.
 *
 * Moodle's own importer does the work: `import_from_xml()` reads the chain the
 * file carries and `save_question_options()` adopts a prototype already here
 * with that uuid, or creates what the file defined, parents before children
 * (decision 32). Nothing is offered to the user and no new plugin is involved.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(chain_transport::class)]
#[\PHPUnit\Framework\Attributes\Group('qtype_coderunner')]
final class chain_import_test extends \advanced_testcase {
    /** @var int the course whose bank questions are exported from. */
    private int $sourcecourseid;

    /** @var int the category questions are exported from. */
    private int $sourcecategoryid;

    /** @var prototype_repository the manager's repository. */
    private prototype_repository $repo;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();
        chain_transport::reset();

        $this->sourcecourseid = (int) $this->getDataGenerator()->create_course()->id;
        $this->sourcecategoryid = (int) $this->getDataGenerator()
            ->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => \context_course::instance($this->sourcecourseid)->id])
            ->id;
        $this->repo = new prototype_repository();
    }

    /**
     * A prototype the receiving course does not have is created by the import.
     *
     * The *include prototypes* case, which is now simply the format: the file
     * carries the definition and the import acquires the type.
     */
    public function test_an_unknown_prototype_is_created_by_the_import(): void {
        $prototype = $this->repo->create(
            'imported_type',
            $this->sourcecourseid,
            new override_set(['template' => 'IMPORTED TEMPLATE'], 'imported_type'),
            null,
            'Imported summary'
        );
        $xml = $this->export($this->make_question($prototype->id, 'imported_type'));
        [$xml, $uuids] = $this->from_another_site($xml, [$prototype]);

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $created = $this->repo->find_by_name_for_course('imported_type', $target);
        $this->assertNotNull($created, 'The definition the file carried was not created.');
        $this->assertSame(
            $uuids[$prototype->uuid],
            $created->uuid,
            "A created prototype keeps the exporting site's identifier, so a later file matches it."
        );
        $this->assertSame(
            'IMPORTED TEMPLATE',
            $created->currentversion->overrides->get('template'),
            "The created prototype must hold the exporting site's settings."
        );
        $this->assertSame('Imported summary', $created->currentversion->summary);
        $this->assertSame(
            $created->id,
            $this->prototypeid_of($imported),
            'The imported question must point at the prototype the import created.'
        );
    }

    /**
     * A prototype already here with that uuid is adopted, not duplicated.
     *
     * The *reference only* case, which is now the same format arriving where
     * the match succeeds.
     */
    public function test_a_known_prototype_is_adopted_rather_than_duplicated(): void {
        $prototype = $this->repo->create(
            'adopted_type',
            SITEID,
            new override_set(['template' => 'SITE TEMPLATE'], 'adopted_type')
        );
        $xml = $this->export($this->make_question($prototype->id, 'adopted_type'));

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $this->assertCount(
            1,
            $this->repo->find_by_uuid($prototype->uuid),
            'A prototype already here with that uuid must be adopted, not copied.'
        );
        $this->assertSame(
            $prototype->id,
            $this->prototypeid_of($imported),
            'The imported question must use the prototype this site already had.'
        );
    }

    /**
     * A whole chain is created, with the child still hanging from its parent.
     */
    public function test_a_two_level_chain_is_created_whole(): void {
        $parent = $this->repo->create(
            'chain_parent',
            $this->sourcecourseid,
            new override_set(['template' => 'PARENT TEMPLATE'], 'chain_parent')
        );
        $child = $this->repo->create(
            'chain_child',
            $this->sourcecourseid,
            new override_set(['penaltyregime' => '10, 20, ...'], 'chain_child'),
            $parent->id
        );
        $xml = $this->export($this->make_question($child->id, 'chain_child'));
        [$xml] = $this->from_another_site($xml, [$parent, $child]);

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $newparent = $this->repo->find_by_name_for_course('chain_parent', $target);
        $newchild = $this->repo->find_by_name_for_course('chain_child', $target);
        $this->assertNotNull($newparent, 'The parent travels, so it must be created.');
        $this->assertNotNull($newchild);
        $this->assertSame(
            $newparent->id,
            $newchild->currentversion->parentid,
            'The created child must hang from the created parent, not stand alone.'
        );
        $this->assertSame(
            'PARENT TEMPLATE',
            $this->repo->chain_for($newchild->id)->resolve()->get('template'),
            'The restored chain must resolve as it did on the exporting site.'
        );
    }

    /**
     * A created prototype gets the support files its definition carried.
     */
    public function test_support_files_are_restored_with_the_prototype(): void {
        $prototype = $this->repo->create(
            'filed_import_type',
            $this->sourcecourseid,
            new override_set(['template' => 'T'], 'filed_import_type')
        );
        get_file_storage()->create_file_from_string([
            'contextid' => $this->repo->file_contextid($prototype),
            'component' => prototype_repository::COMPONENT,
            'filearea' => prototype_repository::FILEAREA,
            'itemid' => $prototype->currentversion->id,
            'filepath' => '/',
            'filename' => 'helper.py',
        ], 'print("support")');
        $xml = $this->export($this->make_question($prototype->id, 'filed_import_type'));
        [$xml] = $this->from_another_site($xml, [$prototype]);

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $created = $this->repo->find_by_name_for_course('filed_import_type', $target);
        $files = $this->repo->version_files($created, $created->currentversion->id);
        $this->assertArrayHasKey('helper.py', $files, 'A prototype without its files cannot run.');
        $this->assertSame('print("support")', $files['helper.py']->get_content());
    }

    /**
     * A file carrying no chain still resolves its prototype by name.
     *
     * The CodeRunner 5 shape, and the shape of a file whose definitions have
     * been edited away. Nothing about the old route may change.
     */
    public function test_a_file_with_no_chain_resolves_by_name(): void {
        $prototype = $this->repo->create(
            'named_only_type',
            SITEID,
            new override_set(['template' => 'SITE TEMPLATE'], 'named_only_type')
        );
        $xml = $this->export($this->make_question($prototype->id, 'named_only_type'));
        $stripped = preg_replace('{<prototypeuuid>.*?</prototypeuuid>}s', '', $xml);
        $stripped = preg_replace('{<prototypechain>.*?</prototypechain>}s', '', $stripped);

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($stripped, $target);

        $this->assertSame(
            $prototype->id,
            $this->prototypeid_of($imported),
            'A file with no uuid must still find a site prototype of that name.'
        );
    }

    /**
     * A prototype nothing can supply refuses the import, saving nothing.
     *
     * The case the file itself cannot answer: a uuid this site does not have,
     * no definition carried for it -- a file split by hand, or an older
     * reference-only export -- and a name that resolves to nothing either.
     * Moodle's stop-on-error gate sits between the parse and the first write,
     * so the refusal costs nothing.
     */
    public function test_an_unsatisfiable_prototype_refuses_the_import(): void {
        $prototype = $this->repo->create(
            'vanished_type',
            $this->sourcecourseid,
            new override_set(['template' => 'T'], 'vanished_type')
        );
        $xml = $this->export($this->make_question($prototype->id, 'vanished_type'));
        [$xml] = $this->from_another_site($xml, [$prototype]);
        $xml = preg_replace('{<prototypechain>.*?</prototypechain>}s', '', $xml);

        $target = (int) $this->getDataGenerator()->create_course()->id;
        $this->import($xml, $target, true);

        $this->assertNull(
            $this->repo->find_by_name_for_course('vanished_type', $target),
            'A refused import must write nothing at all.'
        );
        $this->assertStringContainsString(
            'vanished_type',
            $this->notifications(),
            'A refusal has to name the question type that is missing.'
        );
    }

    /**
     * A name already taken by another lineage is adopted, with a warning.
     *
     * Decision 37's rule for this door, replacing decision 34's refusal. Two
     * sites' copies of one question type have different identifiers whenever
     * each site set the type up for itself, which is the ordinary case rather
     * than an odd one, so the identifiers disagreeing is not evidence that the
     * types do. The author's rule: *if I import a question of type
     * python3_scratchpad and have my own implementation of it, then it's my
     * responsibility* -- and a name is what CodeRunner 5 resolved every
     * question by for years.
     */
    public function test_a_name_taken_by_another_lineage_is_adopted_with_a_warning(): void {
        $prototype = $this->repo->create(
            'contested_name',
            $this->sourcecourseid,
            new override_set(['template' => 'INCOMING TEMPLATE'], 'contested_name')
        );
        $xml = $this->export($this->make_question($prototype->id, 'contested_name'));
        [$xml, $uuids] = $this->from_another_site($xml, [$prototype]);

        // The receiving course has its own question type of that name: same
        // name, different identifier.
        $target = (int) $this->getDataGenerator()->create_course()->id;
        $local = $this->repo->create(
            'contested_name',
            $target,
            new override_set(['template' => 'LOCAL TEMPLATE'], 'contested_name')
        );

        [$imported] = $this->import($xml, $target);

        $this->assertSame(
            $local->id,
            $this->prototypeid_of($imported),
            "The question has to use the importer's own copy of the type."
        );
        $this->assertCount(
            1,
            $this->own_prototypes($target),
            'Adopting means writing nothing: no second copy of the type.'
        );

        $messages = $this->notifications();
        $this->assertStringContainsString('contested_name', $messages);
        $this->assertStringContainsString($uuids[$prototype->uuid], $messages, 'Both identifiers must be named.');
        $this->assertStringContainsString($local->uuid, $messages, 'Both identifiers must be named.');
    }

    /**
     * A question imported into one course does not adopt another course's
     * prototype.
     *
     * Found on this site on 10 December: `find_one_by_uuid()`'s last resort is
     * the lowest-id match anywhere on the site, so a question imported into
     * COSC1X1 from a test course was pointed at the *test course's*
     * `python3_scratchpad`. It then tracked that course's edits, and deleting
     * that course would have broken it, since decision 35 deletes a course's
     * prototypes with it. A question may use what its own course can see --
     * its course and the site -- and nothing else.
     *
     * The uuid is deliberately **not** rewritten here: the file is the source
     * course's own export, so the identifier does exist on this site, just not
     * in a scope this course may use.
     */
    public function test_another_courses_prototype_is_not_adopted(): void {
        $prototype = $this->repo->create(
            'other_courses_type',
            $this->sourcecourseid,
            new override_set(['template' => 'SOURCE TEMPLATE'], 'other_courses_type')
        );
        $xml = $this->export($this->make_question($prototype->id, 'other_courses_type'));

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $used = $this->prototypeid_of($imported);
        $this->assertNotSame(
            $prototype->id,
            $used,
            'A question must not be pointed at a prototype belonging to another course.'
        );
        $this->assertNotNull($used);
        $this->assertSame(
            $target,
            (int) $this->repo->get_or_fail($used)->courseid,
            "The question's prototype has to live in the course it was imported into."
        );
        // Its own copy, but with an identifier of its own: a second holder of
        // one identifier is what decision 40 forbids, so the copy is a
        // question type in its own right from the moment it is made.
        $this->assertCount(
            1,
            $this->repo->find_by_uuid($prototype->uuid),
            'The original must remain the only prototype with its identifier.'
        );
        $this->assertNotSame(
            $prototype->uuid,
            $this->repo->get_or_fail($used)->uuid,
            "The copy needs an identifier of its own."
        );
    }

    /**
     * An ancestor whose name is taken here is adopted, not refused.
     *
     * The author's first objection on 10 December: *if python3_scratchpad on
     * both courses had a parent without a uuid match but the same name, we'd
     * refuse the import?* We did. Now the same resolution order applies to
     * every layer, so the local parent is adopted and the incoming child is
     * built on top of it.
     */
    public function test_an_ancestor_name_taken_here_is_adopted_not_refused(): void {
        $parent = $this->repo->create(
            'shared_parent_name',
            $this->sourcecourseid,
            new override_set(['template' => 'INCOMING PARENT'], 'shared_parent_name')
        );
        $child = $this->repo->create(
            'incoming_leaf',
            $this->sourcecourseid,
            new override_set(['penaltyregime' => '10, 20, ...'], 'incoming_leaf'),
            $parent->id
        );
        $xml = $this->export($this->make_question($child->id, 'incoming_leaf'));
        [$xml] = $this->from_another_site($xml, [$child, $parent]);

        // The receiving course has its own parent of that name, and nothing
        // answering to the child at all.
        $target = (int) $this->getDataGenerator()->create_course()->id;
        $localparent = $this->repo->create(
            'shared_parent_name',
            $target,
            new override_set(['template' => 'LOCAL PARENT'], 'shared_parent_name')
        );

        [$imported] = $this->import($xml, $target);

        $leaf = $this->repo->find_by_name_for_course('incoming_leaf', $target);
        $this->assertNotNull($leaf, 'The child the file defined has to be created.');
        $this->assertSame($leaf->id, $this->prototypeid_of($imported));
        $this->assertSame(
            $localparent->id,
            $leaf->parentid(),
            "The created child must hang from the importer's own parent, not a copy of the file's."
        );
        $this->assertSame(
            'LOCAL PARENT',
            $this->repo->chain_for($leaf->id)->resolve()->get('template'),
            'And so resolve through the local chain.'
        );
        $this->assertCount(
            2,
            $this->own_prototypes($target),
            'Only the child is new: the parent was adopted.'
        );
    }

    /**
     * Where the question's own prototype is found here, the carried chain is
     * not looked at at all.
     *
     * The author's second objection: a site that has re-parented its own copy
     * of a type through an intermediate layer resolves to the same settings,
     * and was refused for a disagreement about a tree the question would not
     * be in. The file here carries an ancestor this site has never heard of --
     * which on its own is decision 34's missing-ancestor refusal -- and it
     * makes no difference, because nothing asks.
     */
    public function test_a_local_match_ignores_the_carried_chain(): void {
        $absent = $this->repo->create(
            'absent_ancestor',
            SITEID,
            new override_set(['template' => 'ANCESTOR TEMPLATE'], 'absent_ancestor'),
            null,
            '',
            '',
            true
        );
        $child = $this->repo->create(
            'relocated_type',
            $this->sourcecourseid,
            new override_set(['penaltyregime' => '10, 20, ...'], 'relocated_type'),
            $absent->id
        );
        $xml = $this->export($this->make_question($child->id, 'relocated_type'));
        // A built-in is named but never carried, so rewriting its uuid makes it
        // an ancestor the receiving site cannot find by any route.
        [$xml] = $this->from_another_site($xml, [$child, $absent]);

        // The receiving course's own copy of the type, hanging from nothing.
        $target = (int) $this->getDataGenerator()->create_course()->id;
        $local = $this->repo->create(
            'relocated_type',
            $target,
            new override_set(['penaltyregime' => '0, 0, 100'], 'relocated_type')
        );

        [$imported] = $this->import($xml, $target);

        $this->assertSame($local->id, $this->prototypeid_of($imported));
        $this->assertCount(
            1,
            $this->own_prototypes($target),
            'Nothing from the file should have been created.'
        );
        $this->assertStringNotContainsString(
            'absent_ancestor',
            $this->notifications(),
            'The ancestry of a chain the question is not in must not be reported.'
        );
    }

    /**
     * An ancestor that is neither in the file nor here refuses the import.
     *
     * The missing built-in case. Rooting the orphan instead would change what
     * every question beneath it resolves to, silently.
     */
    public function test_a_missing_ancestor_refuses_the_import(): void {
        $builtin = $this->repo->create(
            'absent_builtin',
            SITEID,
            new override_set(['template' => 'BUILT-IN TEMPLATE'], 'absent_builtin'),
            null,
            '',
            '',
            true
        );
        $child = $this->repo->create(
            'orphaned_child',
            $this->sourcecourseid,
            new override_set(['penaltyregime' => '10, 20, ...'], 'orphaned_child'),
            $builtin->id
        );
        $xml = $this->export($this->make_question($child->id, 'orphaned_child'));
        // The built-in is named but never carried, so rewriting its uuid is
        // enough to make it a built-in the receiving site has never heard of.
        [$xml] = $this->from_another_site($xml, [$child, $builtin]);

        $target = (int) $this->getDataGenerator()->create_course()->id;
        $this->import($xml, $target, true);

        $this->assertStringContainsString('orphaned_child', $this->notifications());
        $this->assertNull(
            $this->repo->find_by_name_for_course('orphaned_child', $target),
            'A refused import must write nothing at all.'
        );
    }

    /**
     * A local prototype of the same uuid but different settings warns.
     *
     * Not a refusal: the local one is used, and the importer is told, in both
     * directions. Version order carries no information about whether a
     * question will run, because that depends on the sandbox.
     */
    public function test_differing_settings_warn_but_import(): void {
        $prototype = $this->repo->create(
            'drifted_type',
            SITEID,
            new override_set(['template' => 'AS EXPORTED'], 'drifted_type')
        );
        $xml = $this->export($this->make_question($prototype->id, 'drifted_type'));

        // The site's own copy moves on, as a prototype author's would.
        $this->repo->save_new_version(
            $prototype,
            new override_set(['template' => 'AS IT IS NOW'], 'drifted_type'),
            $prototype->currentversion->parentid
        );

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $this->assertSame(
            $prototype->id,
            $this->prototypeid_of($imported),
            "The site's own prototype is used, so the question must point at it."
        );
        $messages = $this->notifications();
        $this->assertStringContainsString('drifted_type', $messages);
        $this->assertStringContainsString('bulk tester', $messages, 'The warning has to say what to do next.');
    }

    /**
     * A local copy whose support files alone differ warns too.
     *
     * By this warning's own criterion -- the settings a question actually
     * resolves from, which is why summary and documentation are left out of
     * it -- a support file counts: `python3_scratchpad` keeps nearly all of
     * its behaviour in its files, so a question arriving against a locally
     * drifted copy of it is the case the warning most needs to cover, and was
     * the one it was silent about.
     */
    public function test_differing_support_files_warn_but_import(): void {
        $prototype = $this->repo->create(
            'filebearing_type',
            SITEID,
            new override_set(['template' => 'UNCHANGED'], 'filebearing_type')
        );
        get_file_storage()->create_file_from_string([
            'contextid' => $this->repo->file_contextid($prototype),
            'component' => prototype_repository::COMPONENT,
            'filearea' => prototype_repository::FILEAREA,
            'itemid' => $prototype->currentversion->id,
            'filepath' => '/',
            'filename' => 'support.py',
        ], "AS EXPORTED\n");
        $xml = $this->export($this->make_question($prototype->id, 'filebearing_type'));

        // Only the support file moves on: the overrides are untouched, so this
        // is a difference the comparison can see only in the files.
        $moved = $this->repo->save_new_version(
            $prototype,
            new override_set(['template' => 'UNCHANGED'], 'filebearing_type'),
            $prototype->currentversion->parentid,
            '',
            '',
            '',
            []
        );
        get_file_storage()->create_file_from_string([
            'contextid' => $this->repo->file_contextid($moved),
            'component' => prototype_repository::COMPONENT,
            'filearea' => prototype_repository::FILEAREA,
            'itemid' => $moved->currentversion->id,
            'filepath' => '/',
            'filename' => 'support.py',
        ], "AS IT IS NOW\n");

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $this->assertSame(
            $prototype->id,
            $this->prototypeid_of($imported),
            "The site's own prototype is still the one used."
        );
        $this->assertStringContainsString('filebearing_type', $this->notifications());
    }

    /**
     * A prototype whose identifier is already on the site arrives as a type of
     * its own, with a fresh identifier.
     *
     * Decision 40: an identifier names one prototype per site. This is the
     * door that would otherwise create a second holder, because resolution
     * looks only in the scope being imported into and so cannot see a
     * prototype of that identifier in another course.
     */
    public function test_an_identifier_already_on_the_site_is_forked(): void {
        $prototype = $this->repo->create(
            'forked_type',
            $this->sourcecourseid,
            new override_set(['template' => 'SOURCE TEMPLATE'], 'forked_type')
        );
        $xml = $this->export($this->make_question($prototype->id, 'forked_type'));

        $target = (int) $this->getDataGenerator()->create_course()->id;
        [$imported] = $this->import($xml, $target);

        $used = $this->prototypeid_of($imported);
        $this->assertNotNull($used);
        $created = $this->repo->get_or_fail($used);
        $this->assertSame($target, (int) $created->courseid);
        $this->assertNotSame(
            $prototype->uuid,
            $created->uuid,
            'A second holder of one identifier is what the site-wide rule forbids.'
        );
        $this->assertCount(
            1,
            $this->repo->find_by_uuid($prototype->uuid),
            'The original must remain the only prototype with its identifier.'
        );
        $this->assertStringContainsString(
            'forked_type',
            $this->notifications(),
            'The author has to be told, since a later release will no longer reach the copy.'
        );
    }

    /**
     * The prototypes belonging to one course, and not the site's as well.
     *
     * `list_for_course()` is the library page's list, which is the course's own
     * plus every site prototype -- so counting it to show that an import
     * created nothing says nothing, and passes or fails on whether the fixture
     * happened to make a site prototype.
     *
     * @param int $courseid the course.
     * @return array its own prototypes.
     */
    private function own_prototypes(int $courseid): array {
        return array_filter(
            $this->repo->list_for_course($courseid),
            fn($prototype) => (int) $prototype->courseid === $courseid
        );
    }

    /**
     * Everything the notification queue has been told, as one string.
     *
     * @return string the queued messages.
     */
    private function notifications(): string {
        $messages = '';
        foreach (\core\notification::fetch() as $notification) {
            $messages .= $notification->get_message() . "\n";
        }

        return $messages;
    }

    /**
     * The same file, as though it came from a site this one has never met.
     *
     * Every uuid in it is replaced by a fresh one, which is what makes a file
     * exported from one course on this site behave like one from elsewhere.
     * Not needed to stop the import adopting the very prototype it came from:
     * resolution is scope-strict, so a source *course's* prototype is already
     * invisible to another course (see
     * test_another_courses_prototype_is_not_adopted). It is needed where the
     * prototype is at **site** scope, which every course can see, as
     * test_a_known_prototype_is_adopted_rather_than_duplicated relies on.
     *
     * @param string $xml the exported questions.
     * @param array $prototypes the prototypes whose uuids appear in it.
     * @return array{0: string, 1: array} the rewritten file, and old uuid to new.
     */
    private function from_another_site(string $xml, array $prototypes): array {
        $map = [];
        foreach ($prototypes as $prototype) {
            $map[$prototype->uuid] = \core\uuid::generate();
            $xml = str_replace($prototype->uuid, $map[$prototype->uuid], $xml);
        }

        return [$xml, $map];
    }

    /**
     * The prototype id recorded for an imported question.
     *
     * @param int $questionid the imported question, as the format reported it.
     * @return int|null the question's prototype id.
     */
    private function prototypeid_of(int $questionid): ?int {
        global $DB;

        $id = $DB->get_field('question_coderunner_options', 'prototypeid', ['questionid' => $questionid]);

        return $id === null || $id === false ? null : (int) $id;
    }

    /**
     * Import a file into a fresh category in the given course.
     *
     * The real import path: `importprocess()` parses, then saves each question
     * through `save_question_options()`, which is where the chain is resolved.
     *
     * @param string $xml the questions, without the surrounding quiz element.
     * @param int $courseid the course to import into.
     * @param bool $expectrefusal true if the import is expected to refuse.
     * @return array the ids of the questions the import created.
     */
    private function import(string $xml, int $courseid, bool $expectrefusal = false): array {
        $context = \context_course::instance($courseid);
        $category = $this->getDataGenerator()
            ->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => $context->id]);

        $file = make_request_directory() . '/import.xml';
        file_put_contents($file, "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<quiz>\n$xml</quiz>\n");

        $qformat = new \qformat_xml();
        $qformat->setCategory($category);
        $qformat->setContexts([$context]);
        $qformat->setCourse(get_course($courseid));
        $qformat->setFilename($file);
        $qformat->setRealfilename('import.xml');
        $qformat->setMatchgrades('error');
        $qformat->setCatfromfile(false);
        $qformat->setContextfromfile(false);
        $qformat->setStoponerror(true);
        $qformat->set_display_progress(false);

        // Buffered because the importer reports itself by echoing: a refused
        // import prints Moodle's own "no questions have been imported" line,
        // which PHPUnit counts as unexpected output from the test.
        $this->assertTrue($qformat->importpreprocess(), 'The import did not start.');
        ob_start();
        $imported = $qformat->importprocess();
        $finished = $imported ? $qformat->importpostprocess() : false;
        ob_end_clean();

        if ($expectrefusal) {
            $this->assertFalse($imported, 'The import should have been refused.');
            $this->assertGreaterThan(0, $qformat->importerrors, 'A refusal must be counted as an error.');

            return $qformat->questionids;
        }
        $this->assertTrue($imported, 'The import failed.');
        $this->assertTrue($finished, 'The import did not finish.');

        return $qformat->questionids;
    }

    /**
     * The Moodle XML for one question, as the export page produces it.
     *
     * @param int $questionid the question to export.
     * @return string the XML.
     */
    private function export(int $questionid): string {
        $questiondata = \question_bank::load_question_data($questionid);
        $questiondata->export_process = true;
        get_question_options($questiondata);
        $questiondata->qtype = 'coderunner';

        return (new \qformat_xml())->writequestion($questiondata);
    }

    /**
     * A CodeRunner question in the source bank, using the given prototype.
     *
     * @param int $prototypeid the prototype it uses.
     * @param string $name the prototype's name, as `coderunnertype` holds it.
     * @return int the question id.
     */
    private function make_question(int $prototypeid, string $name): int {
        global $DB;

        $question = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question(
            'coderunner',
            null,
            ['category' => $this->sourcecategoryid, 'name' => 'Travelling question']
        );
        $DB->update_record('question_coderunner_options', (object) [
            'id' => $DB->get_field('question_coderunner_options', 'id', ['questionid' => $question->id]),
            'prototypeid' => $prototypeid,
            'coderunnertype' => $name,
            'overrides' => '{}',
            'template' => null,
        ]);
        \question_bank::notify_question_edited($question->id);

        return (int) $question->id;
    }
}
