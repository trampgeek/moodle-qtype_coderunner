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
 * Unit tests for deciding which legacy prototype questions may be deleted.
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

/**
 * Tests the one question this tool asks: may this prototype question go?
 *
 * Every case here is about saying **no** to that, because a wrong yes deletes
 * the only copy of a definition or strands a question that cannot yet resolve,
 * and neither can be undone from inside Moodle.
 */
#[\PHPUnit\Framework\Attributes\CoversClass(legacy_prototype_cleanup::class)]
#[\PHPUnit\Framework\Attributes\Group('qtype_coderunner')]
final class legacy_prototype_cleanup_test extends \advanced_testcase {
    /** @var prototype_repository the manager's repository. */
    private prototype_repository $repo;

    /** @var int the course whose bank holds the questions. */
    private int $courseid;

    /** @var int that course's question category. */
    private int $categoryid;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->setAdminUser();

        $this->repo = new prototype_repository();
        $this->courseid = (int) $this->getDataGenerator()->create_course()->id;
        $this->categoryid = (int) $this->getDataGenerator()
            ->get_plugin_generator('core_question')
            ->create_question_category(['contextid' => \context_course::instance($this->courseid)->id])
            ->id;
    }

    /**
     * A prototype question whose definition is in the manager may go.
     */
    public function test_a_converted_prototype_question_is_deletable(): void {
        $this->repo->create(
            'converted_type',
            $this->courseid,
            new override_set(['template' => 'T'], 'converted_type')
        );
        $this->make_prototype_question('converted_type');

        $rows = $this->rows_by_name();

        $this->assertArrayHasKey('converted_type', $rows);
        $this->assertTrue($rows['converted_type']->converted);
        $this->assertSame(0, $rows['converted_type']->neededby);
        $this->assertTrue($rows['converted_type']->deletable);
    }

    /**
     * One the manager does not hold is kept, because it is the only copy.
     *
     * This is the case a real site has: the snapshot runs on upgrade and is
     * create-only, so a prototype question written since the last upgrade has
     * not been converted yet. Deleting it would lose the definition, and the
     * next upgrade would have nothing to convert. Found on the development
     * site, where four of 120 were in exactly this state.
     */
    public function test_an_unconverted_prototype_question_is_kept(): void {
        $this->make_prototype_question('never_converted');

        $row = $this->rows_by_name()['never_converted'];

        $this->assertFalse($row->converted);
        $this->assertFalse($row->deletable);
    }

    /**
     * A prototype of the same name in another course does not count.
     *
     * Scope is part of the identity: the snapshot put each prototype question
     * at the scope of its own bank, so a prototype of that name belonging to
     * some other course is a different question type that happens to share a
     * name, and treating it as the conversion would delete a definition on the
     * strength of an unrelated one.
     */
    public function test_a_prototype_of_that_name_elsewhere_does_not_count(): void {
        $elsewhere = (int) $this->getDataGenerator()->create_course()->id;
        $this->repo->create('shared_name', $elsewhere, new override_set(['template' => 'T'], 'shared_name'));
        $this->make_prototype_question('shared_name');

        $row = $this->rows_by_name()['shared_name'];

        $this->assertFalse($row->converted, 'Another course\'s prototype is not this one\'s conversion.');
        $this->assertFalse($row->deletable);
    }

    /**
     * One a question still needs by name is kept, converted or not.
     *
     * A question with no prototype id has not been converted, and the
     * migration finds its prototype the way CodeRunner 5 did -- by name, among
     * the contexts `prototype_contexts()` gives. Delete the prototype question
     * and that question can never be converted at all.
     */
    public function test_a_prototype_question_a_question_still_needs_is_kept(): void {
        $this->repo->create('wanted_type', $this->courseid, new override_set(['template' => 'T'], 'wanted_type'));
        $this->make_prototype_question('wanted_type');
        $this->make_unconverted_question('wanted_type');

        $row = $this->rows_by_name()['wanted_type'];

        $this->assertTrue($row->converted, 'Its definition is in the manager.');
        $this->assertSame(1, $row->neededby, 'And a question still has to find it by name.');
        $this->assertFalse($row->deletable);
    }

    /**
     * Deleting takes every version of the question, and only the deletable.
     */
    public function test_deleting_removes_every_version_and_leaves_the_rest(): void {
        global $DB;

        $this->repo->create('goes', $this->courseid, new override_set(['template' => 'T'], 'goes'));
        $goes = $this->make_prototype_question('goes');
        $this->make_prototype_question('stays');

        // A second version of the one that may go, so the whole entry goes.
        // The generator rebuilds the form data from the question type's
        // defaults, which resets the two columns that make a question a
        // prototype, so they are stamped on again.
        $second = $this->getDataGenerator()->get_plugin_generator('core_question')->update_question($goes);
        $this->stamp_prototype($second->id, 'goes');

        $before = $this->rows_by_name();
        $this->assertSame(2, $before['goes']->versions, 'The fixture needs two versions to be worth anything.');

        $done = legacy_prototype_cleanup::delete_deletable();

        $this->assertSame(1, $done['entries']);
        $this->assertSame(2, $done['deleted'], 'Both versions should have gone.');
        $this->assertSame(0, $done['hidden']);
        $this->assertFalse($DB->record_exists('question', ['id' => $goes->id]));
        $this->assertFalse($DB->record_exists('question', ['id' => $second->id]));

        $after = $this->rows_by_name();
        $this->assertArrayNotHasKey('goes', $after);
        $this->assertArrayHasKey('stays', $after, 'An unconverted one must survive the pass.');
    }

    /**
     * Nothing to do is not an error.
     */
    public function test_a_site_with_no_prototype_questions_analyses_to_nothing(): void {
        $this->assertSame([], legacy_prototype_cleanup::analyse());
        $this->assertFalse(legacy_prototype_cleanup::has_deletable([]));
        $this->assertSame(
            ['deleted' => 0, 'hidden' => 0, 'entries' => 0],
            legacy_prototype_cleanup::delete_deletable()
        );
    }

    /**
     * The analysis, keyed by the prototype name it is about.
     *
     * @return array name => row.
     */
    private function rows_by_name(): array {
        $rows = [];
        foreach (legacy_prototype_cleanup::analyse() as $row) {
            $rows[$row->name] = $row;
        }

        return $rows;
    }

    /**
     * A CodeRunner 5 prototype question of the given type name.
     *
     * @param string $name the type it defines.
     * @return \stdClass the question.
     */
    private function make_prototype_question(string $name): \stdClass {
        $question = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question(
            'coderunner',
            null,
            ['category' => $this->categoryid, 'name' => "PROTOTYPE_$name"]
        );
        $this->stamp_prototype($question->id, $name);

        return $question;
    }

    /**
     * Make one question version a CodeRunner 5 prototype question.
     *
     * @param int $questionid the question version.
     * @param string $name the type it defines.
     */
    private function stamp_prototype(int $questionid, string $name): void {
        global $DB;

        $DB->set_field('question_coderunner_options', 'prototypetype',
            legacy_prototype_cleanup::TYPE_USER, ['questionid' => $questionid]);
        $DB->set_field('question_coderunner_options', 'coderunnertype', $name,
            ['questionid' => $questionid]);
    }

    /**
     * A question the migration has not reached: no prototype id, a type name.
     *
     * @param string $name the type it asks for.
     * @return \stdClass the question.
     */
    private function make_unconverted_question(string $name): \stdClass {
        global $DB;

        $question = $this->getDataGenerator()->get_plugin_generator('core_question')->create_question(
            'coderunner',
            null,
            ['category' => $this->categoryid, 'name' => "Needs $name"]
        );
        $DB->set_field('question_coderunner_options', 'prototypeid', null, ['questionid' => $question->id]);
        $DB->set_field('question_coderunner_options', 'coderunnertype', $name, ['questionid' => $question->id]);

        return $question;
    }
}
