<?php
// This file is part of CodeRunner - http://coderunner.org.nz/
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
 * Base testcase for coderunner tests.
 * A standard advanced_testcase but sets up config state in set-up.
 *
 * @package    qtype
 * @subpackage coderunner
 * @copyright  2013 Richard Lobb, University of Canterbury
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/question/type/coderunner/question.php');
/**
 * Base testcase for coderunner tests.
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
abstract class qtype_coderunner_testcase extends advanced_testcase {
    protected $hasfailed = false; // Set to true when a test fails.

    /** @var stdClass Holds question category.*/
    protected $category;


    protected function setUp(): void {
        parent::setUp();
        self::setup_test_sandbox_configuration();
        $this->resetAfterTest(true);
        $this->setAdminUser();
        ob_start();
        // The built-in prototypes, which every test question is built on. It
        // runs for each test rather than once: `resetAfterTest` rolls the
        // database back, so there is nothing for a static flag to remember --
        // the flag that used to stand here was never set to true, and so was
        // an optimisation in appearance only.
        (new \local_coderunner_manager\prototype_installer())->install_builtins();
        ob_end_clean();
        $generator = $this->getDataGenerator()->get_plugin_generator('core_question');
        $this->category = $generator->create_question_category([]);
    }

    /**
     * Plain form data equivalent to a question object.
     *
     * Several fixtures build a question with make_question() and then hand it
     * to save_question() as the editing form. Production never does that: the
     * form is always plain form data from moodleform, and the save path reads
     * its properties. That became visible once a question's settings stopped
     * being properties of qtype_coderunner_question and moved behind __get(),
     * because property_exists() on the form no longer finds them.
     *
     * @param object $question a question, usually from make_question().
     * @return \stdClass form data carrying the same values.
     */
    protected function form_data_from_question(object $question): \stdClass {
        $data = get_object_vars($question);
        if ($question instanceof \qtype_coderunner_question) {
            $data = array_merge($data, $question->field_values());
        }
        return (object) $data;
    }

    /**
     * Set up the the test sandbox configuration defined in the files
     * tests/fixtures/test-sandbox-config-dist.php and
     * tests/fixtures/test-sandbox-config.php.
     */
    public static function setup_test_sandbox_configuration(): void {
        global $CFG, $USER;

        $localconfig = $CFG->dirroot . '/question/type/coderunner/tests/fixtures/test-sandbox-config.php';
        if (is_readable($localconfig)) {
            require($localconfig);
        } else {
            self::markTestSkipped('tests/fixtures/test-sandbox-config.php must exist to define test configuration');
        }
        $USER->username  = 'tester';
        $USER->email     = 'tester@nowhere.com';
        $USER->firstname = 'Test';
        $USER->lastname  = 'User';
    }

    // Override base class method to set a flag, which can be tested
    // to conditionally skip later tests. See jobesendbox_test.
    // Name can't be made moodle-standards compliant as it's defined by phpunit.
    // $e is the exception to be thrown.
    protected function onnotsuccessfultest(Throwable $t): never {
        $this->hasfailed = true;
        throw $t;
    }

    public function test_dummy(): void {
        /* Present to avoid a warning about no testcases. */
    }

    // Check if language installed. If not, mark test skipped and don't
    // return (exception raised internally).
    protected function check_language_available($language): void {
        if (qtype_coderunner_sandbox::get_best_sandbox($language, true) === null) {
            $this->markTestSkipped(
                "$language is not installed on your server. Test skipped."
            );
        }
    }

    // Make and return a question, skipping the test if it can't be made.
    public function make_question($question) {
        try {
            $q = test_question_maker::make_question('coderunner', $question);
        } catch (qtype_coderunner_missing_question_type $ex) {
            $this->markTestSkipped("$question question unavailable: test skipped");
        }
        $q->contextid = $this->category->contextid;
        return $q;
    }

    // Check if a particular sandbox is enabled. Skip test if not.
    protected function check_sandbox_enabled($sandbox): void {
        if (!get_config('qtype_coderunner', $sandbox . '_enabled')) {
            $this->markTestSkipped("Sandbox $sandbox unavailable: test skipped");
        }
    }
}
