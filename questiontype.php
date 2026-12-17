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
//
// ***************
// coderunner
// ***************
//
// CODERUNNER QUESTION TYPE CLASS
// The class for programming code questions.
// A coderunner question consists of a specification for a piece of program
// code, which might be a function or a complete program or
// just a fragment of code.
// The student's response must be source code that defines
// the specified function. The student's code is executed by
// a set of test cases, all of which must pass for the question
// to be marked correct. The code execution takes place in an external
// sandbox.
// In a typical use case each coderunner question will have its
// own submit button and students will keep submitting until
// they pass all tests, so that their mark will be based on
// the number of submissions and the penalty per wrong
// submissions.  However, there is the capability to allow per-test-case
// part marks by turning off the "all-or-nothing" checkbox when authoring the
// question.

/**
 * @package    qtype_coderunner
 * @copyright   &copy; 2012, 2013, 2014 Richard Lobb
 * @author       Richard Lobb richard.lobb@canterbury.ac.nz
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/engine/bank.php');
require_once($CFG->dirroot . '/lib/questionlib.php');

use core_question\local\bank\question_bank_helper;
use core_question\local\bank\question_edit_contexts;
use core_question\local\bank\question_version_status;

/**
 * qtype_coderunner extends the base question_type to coderunner-specific functionality.
 * A coderunner question requires an additional DB table
 * that contains the definitions for the testcases associated with a programming code
 * question. There are an arbitrary number of these, so they can't be handled
 * by adding columns to the standard question table.
 */
class qtype_coderunner extends question_type {
    /**
     * The provenance label for a question's own layer of its prototype chain.
     *
     * Used when the chain is built and again when it is asked which layer a
     * value came from, so the two cannot disagree.
     */
    const QUESTION_LAYER = 'question';

    /**
     * The form field by which the CodeRunner 6 question form says that it has
     * supplied the prototype reference and the overrides itself.
     *
     * Until M7 replaces the authoring form there are two kinds of save, and
     * they derive the two new columns in opposite directions. The CodeRunner 5
     * form, Moodle XML import and a legacy restore all arrive with a prototype
     * *name* and CodeRunner 5 columns, from which both new columns are
     * computed. The CodeRunner 6 form arrives with the new columns already
     * decided, and the legacy columns are written from them instead
     * (decision 26).
     *
     * A marker rather than a test for the columns' presence, because an
     * imported question carries the empty `prototypeid` and `overrides`
     * elements that export writes, and would otherwise be mistaken for a form
     * submission. It goes with the CodeRunner 5 form.
     */
    const OVERRIDES_SUPPLIED = 'overridessupplied';

    /**
     * Whether this question type can perform a frequency analysis of student
     * responses.
     *
     * If this method returns true, you must implement the get_possible_responses
     * method, and the question_definition class must implement the
     * classify_response method.
     *
     * @return bool whether this report can analyse all the student reponses
     * for things like the quiz statistics report.
     */
    public function can_analyse_responses() {
        return false;
    }

    /**
     * If your question type has a table that extends the question table, and
     * you want the base class to automatically save, backup and restore the extra fields,
     * override this method to return an array where the first element is the table name,
     * and the subsequent entries are the column names (apart from id and questionid).
     *
     * @return mixed array as above, or null to tell the base class to do nothing.
     */
    public function extra_question_fields() {
        return self::extra_question_fields_static();
    }

    // We need access to this list of extra question fields during quiz duplication
    // (when no actual question exists) so I make it static.
    public static function extra_question_fields_static() {
        return ['question_coderunner_options',
            'coderunnertype',
            'prototypetype',
            'allornothing',
            'penaltyregime',
            'precheck',
            'hidecheck',
            'showsource',
            'answerboxlines',
            'answerboxcolumns', // Defunct.
            'answerpreload',
            'globalextra',
            'useace',
            'resultcolumns',
            'template',
            'iscombinatortemplate',
            'allowmultiplestdins',
            'answer',
            'validateonsave',
            'testsplitterre',
            'language',
            'acelang',
            'sandbox',
            'grader',
            'cputimelimitsecs',
            'memlimitmb',
            'sandboxparams',
            'templateparams',
            'hoisttemplateparams',
            'extractcodefromjson',
            'templateparamslang',
            'templateparamsevalpertry',
            'templateparamsevald',
            'twigall',
            'uiplugin',
            'uiparameters',
            'attachments',
            'attachmentsrequired',
            'maxfilesize',
            'filenamesregex',
            'filenamesexplain',
            'displayfeedback',
            'giveupallowed',
            'prototypeextra',
            // CodeRunner 6: the question's prototype, and what it overrides of it.
            'prototypeid',
            'overrides',
        ];
    }

    /** A list of the extra question fields that are NOT inheritable from
     *  the prototype and so are not hidden in the usual authoring interface
     *  as 'customise' fields.
     * @return array of strings
     */
    public static function noninherited_fields() {
        return [
            'coderunnertype',
            'prototypetype',
            'allornothing',
            'penaltyregime',
            'precheck',
            'hidecheck',
            'showsource',
            'answerboxlines',
            'answerboxcolumns',
            'answerpreload',
            'globalextra',
            'answer',
            'validateonsave',
            'templateparams',
            'hoisttemplateparams',
            'extractcodefromjson',
            'templateparamslang',
            'templateparamsevalpertry',
            'templateparamsevald',
            'twigall',
            'uiparameters',
            'attachments',
            'attachmentsrequired',
            'maxfilesize',
            'filenamesregex',
            'filenamesexplain',
            'displayfeedback',
            'giveupallowed',
            // CodeRunner 6: a question's own prototype reference and overrides
            // are never inherited. Omitting them here would let
            // clean_question_form() null them and set_inherited_fields() copy
            // a prototype question's values over them.
            'prototypeid',
            'overrides',
        ];
    }

    /** A list of all fields in a question that are to be Twig expanded
     * when TwigAll is set. It excludes the template itself, which is
     * Twig expanded only when the question is run (as it needs a
     * student answer).
     * @return array A list of all fields to be Twig-expanded prior to rendering.
     */
    public static function twigablefields() {
        return [
            'questiontext',
            'generalfeedback',
            'answer',
            'answerpreload',
            'globalextra',
            'prototypeextra',
            'penaltyregime',
            'uiparameters',
        ];
    }

    public function response_file_areas() {
        return ['attachments'];
    }

    /**
     * If you use extra_question_fields, overload this function to return question id field name
     * in case you table use another name for this column.
     * [Don't really need this as we're returning the default value, but I
     * prefer to be explicit.]
     */
    public function questionid_column_name() {
        return 'questionid';
    }

    // Function to copy testcases from form fields into question->testcases.
    // If $validation true, we're just validating and need to add an extra
    // rownum attribute to the testcase to allow failed test case results
    // to be copied back to the form with a mouse click.
    private function copy_testcases_from_form(&$question, $validation) {
        $testcases = [];
        if (empty($question->testcode)) {
            $numtests = 0;  // Must be a combinator template grader with no tests.
        } else {
            $numtests = count($question->testcode);
            assert(count($question->expected) == $numtests);
        }
        for ($i = 0; $i < $numtests; $i++) {
            $testcode = $this->filter_crs($question->testcode[$i]);
            $stdin = $this->filter_crs($question->stdin[$i]);
            $expected = $this->filter_crs($question->expected[$i]);
            $extra = $this->filter_crs($question->extra[$i]);
            if (
                trim($testcode ?? '') === '' && trim($stdin ?? '') === '' &&
                    trim($expected ?? '') === '' && trim($extra ?? '') === ''
            ) {
                continue; // Ignore testcases with only whitespace in them.
            }
            $testcase = new stdClass();
            if ($validation) {
                $testcase->rownum = $i;  // The row number in the edit form - relevant only when validating.
            }
            $testcase->questionid = $question->id ?? 0;
            $testcase->testtype = $question->testtype[$i] ?? 0;
            $testcase->testcode = $testcode;
            $testcase->stdin = $stdin;
            $testcase->expected = $expected;
            $testcase->extra = $extra;
            $testcase->useasexample = $question->useasexample[$i] ?? 0;
            $testcase->display = $question->display[$i];
            $testcase->hiderestiffail = $question->hiderestiffail[$i] ?? 0;
            $testcase->mark = trim($question->mark[$i]) == '' ? 1.0 : floatval($question->mark[$i]);
            $testcase->ordering = intval($question->ordering[$i]);
            $testcases[] = $testcase;
        }

        usort($testcases, function ($tc1, $tc2) {
            if ($tc1->ordering === $tc2->ordering) {
                return 0;
            } else {
                return $tc1->ordering < $tc2->ordering ? -1 : 1;
            }
        });  // Sort by ordering field.

        $question->testcases = $testcases;
    }


    // Override save_question to record in $form if this is a new question or
    // not. Needed by save_question_options when saving prototypes.
    // Note that the $form parameter to save_question is passed through
    // to save_question_options as the $question parameter.
    public function save_question($question, $form) {
        $form->isnew = empty($question->id);
        return parent::save_question($question, $form);
    }


    // This override saves all the extra question data, including
    // the set of testcases and any datafiles to the database.
    public function save_question_options($question) {
        global $DB, $USER;

        // Tidy the form, handle inheritance from prototype.
        $this->clean_question_form($question);

        // Record the CodeRunner 6 prototype reference and overrides. This must
        // run after clean_question_form(), which is what makes the question's
        // columns mean "null is inherited" — exactly the input the converter
        // expects.
        $this->set_prototype_reference($question);

        parent::save_question_options($question);

        // Write test cases to DB, reusing old ones where possible.
        $testcasetable = "question_coderunner_tests";
        if (
            !$oldtestcases = $DB->get_records(
                $testcasetable,
                ['questionid' => $question->id],
                'id ASC'
            )
        ) {
            $oldtestcases = [];
        }

        foreach ($question->testcases as $tc) {
            if (($oldtestcase = array_shift($oldtestcases))) { // Existing testcase, so reuse it.
                $tc->id = $oldtestcase->id;
                $DB->update_record($testcasetable, $tc);
            } else {
                // A new testcase.
                $tc->questionid = $question->id;
                $DB->insert_record($testcasetable, $tc);
            }
        }

        // Delete old testcase records.
        foreach ($oldtestcases as $otc) {
            $DB->delete_records($testcasetable, ['id' => $otc->id]);
        }

        $this->notify_prototype_children_if_any($question);

        // Lastly, save any datafiles (support files + sample answer files).
        if ($USER->id) {
            // The id check is a hack to deal with phpunit initialisation, when no user exists.
            foreach (
                ['datafiles' => 'datafile',
                'sampleanswerattachments' => 'samplefile'] as $fileset => $filearea
            ) {
                if (isset($question->$fileset)) {
                    file_save_draft_area_files(
                        $question->$fileset,
                        $question->context->id,
                        'qtype_coderunner',
                        $filearea,
                        (int) $question->id,
                        $this->fileoptions
                    );
                }
            }
        }

        return true;
    }


    /**
     * Set a question's CodeRunner 6 prototype reference and overrides document
     * from its CodeRunner 5 columns.
     *
     * The CodeRunner 5 authoring form is still in use, so a saved question
     * arrives with a prototype *name* in `coderunnertype` and its inherited
     * fields nulled by clean_question_form(). Both new columns are derived from
     * that here, so that a question saved or created after the migration
     * resolves the same way a migrated one does. Without this, editing a
     * question would leave its overrides document describing the question as it
     * was before the edit.
     *
     * The rules deliberately match qtype_coderunner\v6\question_migrator: a
     * legacy prototype question is not itself resolved and keeps both columns
     * null, and a question whose prototype name cannot be resolved keeps its
     * overrides but gets a null prototype id, so that it is recorded as broken
     * rather than silently acquiring another prototype.
     *
     * @param object $question the question editing form, already cleaned.
     */
    public function set_prototype_reference($question) {
        // The form marks its own saves, and only a save that is not one can be
        // telling us about work the manager has not done yet: the form always
        // submits a prototype it picked from what exists.
        $fromform = !empty($question->{self::OVERRIDES_SUPPLIED});

        if ($question->prototypetype != 0) {
            // A legacy prototype question is not a question with a prototype.
            $question->prototypeid = null;
            $question->overrides = null;
            if (!$fromform) {
                // A prototype export file fed to Moodle's own question import
                // rather than the manager's, which is the obvious thing to try
                // (decision 36). It carries a uuid, so the prototype goes
                // straight into the manager and the question left behind is
                // cleanup rather than the authority.
                //
                // Otherwise it is a prototype waiting to be made -- a
                // CodeRunner 5 file, or a 6.0 one from before the uuid -- and
                // the sweep's snapshot_user_prototypes() pass is exactly what
                // turns it into one, by name.
                if (!$this->adopt_imported_prototype($question)) {
                    $this->request_prototype_sweep();
                }
            }
            return;
        }

        if ($fromform) {
            $this->set_legacy_columns($question);
            return;
        }

        $overrides = \qtype_coderunner\v6\legacy_converter::question_overrides((array) $question);
        $question->overrides = json_encode($overrides->to_array());
        $question->prototypeid = $this->resolve_imported_prototype($question);
        if ($question->prototypeid === null) {
            $this->request_prototype_sweep();
        }
    }

    /**
     * Put an imported prototype into the manager, where it belongs.
     *
     * **The question-import door (decision 36).** A prototype export is a
     * `<quiz>` of `<question>` elements, so Moodle's own question import
     * accepts it, and core offers no way to refuse a question and act instead:
     * `import_from_xml()` returning falsy means *not my type*, and the rows
     * are written before the question type is consulted (decision 34). So the
     * stray prototype questions are tolerated and the prototype itself is
     * taken from the payload here.
     *
     * **It never changes a prototype already here.** `adopt_or_create()`
     * adopts whatever this scope already has -- by identifier, or failing that
     * by name -- and writes nothing, so importing a library this site already
     * has is idempotent: no duplicate, no name clash, and no silent edit of
     * the recipient's own version. Adding incoming content as a
     * new version is the *manager's* import, which shows the author what will
     * change first -- this door has nobody to show it to.
     *
     * Nothing is said to whoever ran the import, deliberately: a question
     * type's only channel there is `$result->notice`, and `importprocess()`
     * returns from inside its own loop when that is set, abandoning the rest
     * of the file while reporting success.
     *
     * @param object $question the question being saved.
     * @return bool true if the payload was recognised and handled.
     */
    protected function adopt_imported_prototype($question): bool {
        $uuid = (string) ($question->prototypeuuid ?? '');
        if ($uuid === '') {
            return false;
        }

        $coursecontext = $this->question_context($question)->get_course_context(false);

        return \qtype_coderunner\v6\chain_transport::adopt_or_create(
            $uuid,
            $question->prototypechain ?? [],
            $coursecontext ? (int) $coursecontext->instanceid : SITEID,
            (string) ($question->coderunnertype ?? '')
        ) !== null;
    }

    /**
     * The prototype a question arriving from outside the form should use.
     *
     * By uuid first, which is what a CodeRunner 6 Moodle XML file carries and
     * is the only identifier that means the same thing on two sites, then by
     * name, then -- only if this scope has neither -- by creating what the file
     * defined, parents before children (decisions 32 and 37). All three live
     * in `adopt_or_create()`, which is handed the name for the second.
     *
     * The call below it is the CodeRunner 5 shape: a file carrying no uuid at
     * all, which resolves by name here as it always has. Null from
     * `adopt_or_create()` means the file named a prototype it did not define
     * and this scope does not have, and the caller then records the question as
     * broken and asks for the prototype sweep, exactly as before.
     *
     * @param object $question the question being saved.
     * @return int|null the prototype's local id, or null if there is none.
     */
    protected function resolve_imported_prototype($question): ?int {
        $context = $this->question_context($question);
        $uuid = (string) ($question->prototypeuuid ?? '');

        if ($uuid !== '') {
            $coursecontext = $context->get_course_context(false);
            $resolved = \qtype_coderunner\v6\chain_transport::adopt_or_create(
                $uuid,
                $question->prototypechain ?? [],
                $coursecontext ? (int) $coursecontext->instanceid : SITEID,
                (string) ($question->coderunnertype ?? '')
            );
            if ($resolved !== null) {
                return $resolved;
            }
        }

        return $this->resolve_prototype_id($question->coderunnertype, $context);
    }

    /** @var bool Whether this request has already asked for the prototype sweep. */
    protected bool $sweeprequested = false;

    /**
     * Ask for the prototype sweep, at most once per request.
     *
     * Importing a course's Moodle XML brings its prototype *questions* and the
     * questions built on them, usually in that order but not dependably so, and
     * neither half can be resolved until the manager has snapshotted the
     * prototypes. The sweep does both in the order they need: it installs the
     * built-ins, snapshots the prototype questions, then gives every question
     * its prototype id. Nothing was asking it to run after an import, so an
     * imported question stayed broken until something else — a plugin upgrade,
     * in practice — happened to queue the task.
     *
     * The same reasoning as the restore's own request, and the same shape: see
     * restore_qtype_coderunner_plugin::request_prototype_sweep().
     * `queue_migration_if_needed()` cannot serve here, because its query cannot
     * tell a question waiting for its prototype from one of the hundreds a real
     * site has that will never have one.
     *
     * Once per request because {@see question_bank::get_qtype()} hands out one
     * shared instance, so a 500-question import would otherwise make 500 calls.
     * Each would be harmless — `queue_adhoc_task()` is told to check for an
     * existing copy — so the flag saves queries rather than preventing a
     * duplicate.
     */
    protected function request_prototype_sweep(): void {
        if ($this->sweeprequested) {
            return;
        }
        $this->sweeprequested = true;
        \local_coderunner_manager\prototype_installer::queue_migration();
    }

    /**
     * Write a question's CodeRunner 5 columns from the prototype reference and
     * overrides the CodeRunner 6 form supplied.
     *
     * The form is the authority here: it submits the prototype it picked and
     * the overrides the author made, as `prototypeid` and an `overrides` JSON
     * document, and the legacy columns are derived from those rather than the
     * other way round. Decision 26 says why they are written at all: export,
     * backup and the verification script all still read them, and each would
     * be quietly wrong rather than loudly broken if they went stale.
     *
     * `coderunnertype` is set to the prototype's name, frozen at this moment,
     * which is what decision 18 requires of it: the portable identity a
     * restore or an import falls back on, and the verifier's "before" side.
     *
     * A question whose prototype cannot be resolved keeps the overrides it was
     * given and gets whatever columns they imply, with the rest left null. It
     * is broken either way, and the alternative — refusing the save — would
     * lose the author's work over a prototype they may be about to create.
     *
     * @param object $question the question editing form data, modified in place.
     */
    protected function set_legacy_columns($question) {
        $overrides = new \qtype_coderunner\v6\override_set(
            json_decode($question->overrides ?? '{}', true) ?: [],
            self::QUESTION_LAYER
        );
        $question->overrides = json_encode($overrides->to_array());
        $question->prototypeid = empty($question->prototypeid) ? null : (int) $question->prototypeid;

        $repository = new \local_coderunner_manager\prototype_repository();
        $resolved = null;
        if ($question->prototypeid !== null) {
            try {
                $resolved = $repository->chain_for($question->prototypeid, $overrides)->resolve();
                $question->coderunnertype = $repository->get_or_fail($question->prototypeid)->name;
            } catch (\Exception $e) {
                // A prototype deleted or re-parented into a cycle between the
                // form being shown and submitted. The question is broken, and
                // says so when it is next loaded.
                $resolved = null;
            }
        }

        if ($resolved === null) {
            // No chain to resolve against, so the question is the whole of it:
            // the author's own values, and the registry's defaults for
            // everything else. Those defaults are what any unset field resolves
            // to in any case, so this writes nothing that a working chain
            // would not have written for a field nobody has set.
            $resolved = (new \qtype_coderunner\v6\prototype_chain([$overrides]))->resolve();
        }

        $columns = \qtype_coderunner\v6\legacy_converter::question_columns($overrides, $resolved);
        foreach ($columns as $name => $value) {
            $question->$name = $value;
        }
    }

    /**
     * Blank the inherited fields of a question with no overrides document, by
     * comparing it against its CodeRunner 5 prototype question.
     *
     * The export path before decision 32, kept for the one kind of question
     * that still reaches it: one built by `tests/helper.php`, which makes its
     * questions from the CodeRunner 5 prototype *questions* that
     * `update_question_types()` installs and so gives them neither a prototype
     * id nor an overrides document. On a real site every question has a
     * document -- the migration wrote one for every row and the save path
     * writes one for every save -- so nothing in production comes here.
     *
     * It goes when the test helpers get real prototypes in the manager, which
     * the removal inventory records as one job with removing
     * `update_question_types()`. Until then, removing it would leave the
     * helpers' questions exporting every inherited value, which is what
     * `prototype_test::test_export()` exists to catch.
     *
     * @param object $questiontoexport the copy being exported, modified in place.
     * @param object $question the question as loaded, read for its values.
     */
    protected function blank_inherited_fields_from_prototype_question($questiontoexport, $question): void {
        global $COURSE;

        // An array of candidates comes back when a name is ambiguous, and null
        // when there is none, so only an object is usable here.
        $row = self::get_prototype(
            $question->options->coderunnertype,
            context_course::instance($COURSE->id)
        );
        if (!is_object($row)) {
            return;
        }

        $extrafields = $this->extra_question_fields();
        array_shift($extrafields); // Discard the table name.
        // The inherited field names are iterated rather than the prototype's
        // properties, because a question's settings are reached through
        // __get() and so are not properties to iterate over.
        foreach (array_diff($extrafields, $this->noninherited_fields()) as $field) {
            if ($question->options->$field === $row->$field) {
                $questiontoexport->options->$field = null;
            }
        }
    }

    /**
     * The manager prototype of the given name that the given context can see.
     *
     * Name-based lookup survives only at boundaries like this one — a save
     * through the old form, a legacy import, a restore that could not map an
     * id — and never on the run-time path, which resolves from the prototype
     * id alone.
     *
     * @param string $name the prototype name, from `coderunnertype`.
     * @param context $context the question's context.
     * @return int|null the prototype id, or null if the context cannot see one
     *      of that name.
     */
    public function resolve_prototype_id($name, $context) {
        $coursecontext = $context->get_course_context(false);
        if (!$coursecontext) {
            return null;
        }
        $repository = new \local_coderunner_manager\prototype_repository();
        $prototype = $repository->find_by_name_for_course($name, (int) $coursecontext->instanceid);
        return $prototype ? $prototype->id : null;
    }

    /**
     * Clean up the "question" (which is actually the question editing form)
     * ready for saving or for testing before saving ($isvalidation == true).
     * @param $question the question editing form
     * @param $isvalidation true if we're cleaning for validation rather than saving.
     */
    public function clean_question_form($question, $isvalidation = false) {
        $fields = $this->extra_question_fields();
        array_shift($fields); // Discard table name.
        $customised = isset($question->customise) && $question->customise;
        $isprototype = $question->prototypetype != 0;
        if (
            $customised && $question->prototypetype > 0 && !$isvalidation &&
                $question->coderunnertype != $question->typename
        ) {
            // Saving a new user-defined prototype.
            // Copy new type name into coderunnertype.
            $question->coderunnertype = $question->typename;
        }

        // If we're saving a new prototype, make sure its coderunnertype is
        // unique by appending a suitable suffix. This shouldn't happen via
        // question edit form, but could be a spurious import or a question
        // duplication mouse click.
        //
        // Asked of the prototype *manager*, which is where a type name's
        // uniqueness is enforced now (`prototype_repository::name_clash()`), and
        // not of the CodeRunner 5 prototype questions. Nothing creates those any
        // more -- `update_question_types()` is gone -- so the old lookup could
        // only ever answer "free", and it did worse than that: it reached
        // `prototype_contexts()`, which raises *no system-level question bank
        // found* on a site that has none, so a spurious import could fail with a
        // coding exception instead of being given a suffix.
        //
        // What the suffix still buys is the installer's conversion: a prototype
        // question arriving by import becomes a prototype when the installer next
        // runs, and one whose name is already taken would be suffixed then
        // instead. Doing it here keeps the name the author sees and the name the
        // prototype ends up with the same.
        if ($question->isnew && $isprototype && !$isvalidation) {
            $suffix = '';
            $type = $question->coderunnertype;
            while (true) {
                // Check for the existence of a prototype with this type name and suffix.
                $row = $this->resolve_prototype_id($type . $suffix, $question->context);
                if ($row === null) {
                    break;
                }
                $suffix = $suffix == '' ? '-1' : $suffix - 1;
                if ($suffix == '-9') {
                    throw new qtype_coderunner_exception('Too many templates with almost identical names');
                }
            }
            $question->coderunnertype = $type . $suffix;
        }

        // Set all inherited fields to null if the corresponding form
        // field is blank or if it's being saved with customise explicitly
        // turned off and it's not a prototype.
        $questioninherits = isset($question->customise) && !$question->customise && !$isprototype;
        foreach ($fields as $field) {
            $isinherited = !in_array($field, $this->noninherited_fields());
            $isblankstring = !isset($question->$field) ||
               (is_string($question->$field) && trim($question->$field ?? '') === '');
            if ($isinherited && ($isblankstring || $questioninherits)) {
                $question->$field = null;
            }
        }

        if (trim($question->sandbox ?? '') === 'DEFAULT') {
            $question->sandbox = null;
        }

        // Convert penalty regime string to generic form without '%'s and with
        // ', ' as a separator. Unless it's Twig when we just hope for the best.
        //
        // Nothing to tidy is skipped rather than tidied. The field arrives
        // here as **null** whenever the question inherits it -- that is what
        // the loop above means by "null is inherited", and a greyed control is
        // not submitted at all -- and every function in the block took that
        // null as a string, which PHP 8.1 deprecates and 8.5 says so about
        // loudly. There is no value in it either way: on a form save
        // set_legacy_columns() writes this column from the overrides document
        // afterwards, so what the tidying produced is discarded (the same
        // point legacy_converter::cast() makes about the sandbox menu's
        // DEFAULT, naming this line).
        $penaltyregime = (string) ($question->penaltyregime ?? '');
        if ($penaltyregime !== '' && !preg_match('/{{.*}}/', trim($penaltyregime))) {
            // It's not a Twig expression so do the tidying.
            $penaltyregime = str_replace('%', '', $penaltyregime);
            $penaltyregime = str_replace(',', ', ', $penaltyregime);
            $question->penaltyregime = preg_replace('/ *,? +/', ', ', $penaltyregime);
        }

        // Copy and clean testcases.
        if (!isset($question->testcases)) {
            $this->copy_testcases_from_form($question, $isvalidation);
        }
    }


    /**
     * Move all the files belonging to this question from one context to another.
     * Called during course restore.
     * Override superclass implementation in order to handle the extra data files and
     * sample answer files we have in CodeRunner questions.
     *
     * The feedbackfiles are stored in the course context so are not handled here,
     * but in the restore_qtype_coderunner_plugin.after_restore_question() method.
     * @param int $questionid the question being moved.
     * @param int $oldcontextid the context it is moving from.
     * @param int $newcontextid the context it is moving to.
     */
    public function move_files($questionid, $oldcontextid, $newcontextid) {
        parent::move_files($questionid, $oldcontextid, $newcontextid);
        $fs = get_file_storage();
        foreach (['datafile', 'samplefile'] as $filetype) {
            $fs->move_area_files_to_new_context(
                $oldcontextid,
                $newcontextid,
                'qtype_coderunner',
                $filetype,
                $questionid
            );
        }
    }

    // Load the question options (all the question extension fields and
    // testcases) from the database into the question.
    // The various fields are initialised by resolving the question's prototype
    // chain, with its own overrides winning.
    public function get_question_options($question) {
        global $DB;
        parent::get_question_options($question);
        $options =& $question->options;
        // Don't inherit fields, or record a chain, when exporting during quiz
        // duplication or backup restore: the identity hash is computed from
        // the question's own raw columns, and anything added here would enter
        // it.
        $exporting = $question->export_process ?? false;
        if ($options->prototypetype != 0) { // Question prototype?
            // Yes. It's 100% customised with nothing to inherit.
            $options->customise = true;
            if (!$exporting) {
                $this->record_own_chain_only($options);
            }
        } else if (!$exporting) {
            $this->resolve_inherited_fields($options);
        }

        // Add in any testcases.
        if (
            $testcases = $DB->get_records(
                'question_coderunner_tests',
                ['questionid' => $question->id],
                'id ASC'
            )
        ) {
            $options->testcases = array_values($testcases); // Reindex tests from zero.
        } else {
            $options->testcases = [];
        }

        return true;
    }

    /**
     * Resolve a question's inherited fields where the question object carries
     * its own options, which is what the authoring form and the test helpers
     * build.
     *
     * Both flatten a question's options onto the question itself rather than
     * holding an `options` object beside it, so they have nothing to pass as
     * the argument get_question_options() passes. Saying so here, once, is
     * better than every caller knowing it.
     *
     * @param object $question a question carrying its own option values.
     * @param array $versionoverrides a prototype version to read in place of a
     *      prototype's current one, keyed by prototype id. Re-resolving a
     *      question that is already loaded is the only safe way to see it
     *      against an unpublished draft: resolution normally happens inside
     *      get_question_options(), whose result core caches in
     *      `core/questiondata`, so resolving a draft there would hand it to
     *      every other reader. Passed through to
     *      prototype_repository::chain_for(), which is where the choice of
     *      version is actually made.
     */
    public function resolve_settings_in_place($question, array $versionoverrides = []) {
        $this->resolve_inherited_fields($question, $versionoverrides);
    }

    /**
     * Fill in a question's inherited field values by resolving its prototype
     * chain.
     *
     * This is the CodeRunner 6 run-time path. The question's `prototypeid` and
     * `overrides` are resolved through the prototype manager, and every
     * inherited field the chain produces is written into the options object, so
     * that everything downstream — the question object, the authoring form, the
     * renderer — sees the same flattened options it always has.
     *
     * `prototypeid` is the single authority on whether a question resolves. A
     * null one means broken, which is what the design specifies for a question
     * the migration could not resolve and what a missing prototype has always
     * looked like. The CodeRunner 5 name lookup is deliberately not consulted
     * as a fallback: a second resolution path is exactly what this release
     * removes. A question that does not resolve gets a chain of its own one
     * layer, by record_own_chain_only(), rather than no chain at all.
     *
     * Resolution is done here, inside get_question_options(), rather than on
     * the question object, because core caches this object in the
     * `core/questiondata` application cache. Resolving here means a question is
     * resolved once per cache lifetime instead of once per attempt.
     *
     * See resolve_settings_in_place() for the authoring form's way in, which
     * exists so that the form resolves through this same code rather than a
     * second implementation of it (decision 1's corollary: one resolution
     * path, not two).
     *
     * @param object $options the question's options, modified in place.
     * @param array $versionoverrides a prototype version to read in place of a
     *      prototype's current one, keyed by prototype id; see
     *      resolve_settings_in_place(). Empty on the run-time path, which must
     *      only ever see published versions.
     */
    protected function resolve_inherited_fields($options, array $versionoverrides = []) {
        $options->customise = false;

        if (empty($options->prototypeid)) {
            $this->record_own_chain_only($options);
            return;
        }

        $options->supportfileareas = [];

        try {
            $repository = new \local_coderunner_manager\prototype_repository();
            $chain = $repository->chain_for(
                $options->prototypeid,
                new \qtype_coderunner\v6\override_set(
                    json_decode($options->overrides ?? '{}', true) ?: [],
                    self::QUESTION_LAYER
                ),
                $versionoverrides
            );
            $settings = $chain->resolve();
        } catch (\Exception $e) {
            // Bad stored data: a missing prototype, or parent links that form a
            // cycle. Either way the question cannot resolve, so it is broken.
            //
            // Recorded, because the run-time path cannot tell otherwise. A
            // question that resolved has `prototype` null too -- it is nulled a
            // few lines below -- and its `prototypeid` is set exactly as this
            // one's is, so neither of those says whether the chain was found.
            // Without this, a question whose prototype has gone (its course
            // deleted, say) runs with its own layer and no template, and fails
            // obscurely instead of reporting itself broken.
            //
            // `initialise_question_instance()` copies every option onto the
            // question, so the flag reaches the run-time object with no
            // plumbing. It is never stored: save writes only the columns in
            // `extra_question_fields()`, and the identity hash is taken with
            // `export_process` set, which skips resolution altogether.
            $options->prototypeunresolved = 1;
            $this->record_own_chain_only($options);
            return;
        }

        foreach (\qtype_coderunner\v6\field_registry::all() as $name => $field) {
            if ($field->kind !== \qtype_coderunner\v6\field_kind::INHERITED || !$field->incolumn) {
                // Instance fields keep their own columns; collected fields are
                // merged per layer, not resolved to one value; and a field with
                // no column is not part of the options object.
                continue;
            }
            $options->$name = $settings->get($field);
        }

        // Whether to open the authoring form's customisation panel. Only the
        // fields CodeRunner 5 inherited are considered, because the migration
        // pins every other inheritable field on every question, so counting
        // those would report every question as customised.
        foreach (\qtype_coderunner\v6\legacy_converter::fields_inherited_in_v5() as $name) {
            if ($settings->source_of($name) === self::QUESTION_LAYER) {
                $options->customise = true;
                break;
            }
        }

        // Everything the collected fields need, resolved here so that the
        // attempt path can merge them without reading a prototype table
        // (decision 16). Template parameters have to be evaluated in each
        // layer's own language before they can be merged, and a layer's UI
        // parameters count only if that layer's UI plugin is the resolved one,
        // so each layer is recorded rather than reduced to a single value.
        $options->chainlayers = $this->chain_layers($chain);
        $options->supportfileareas = $repository->file_areas_for($options->prototypeid);
    }

    /**
     * Record a question whose chain is itself: one layer, inheriting nothing.
     *
     * Three kinds of question have no chain to resolve. A legacy prototype
     * question inherits nothing by definition. A question with no prototype id
     * is broken, and so is one whose stored chain cannot be resolved. All three
     * still have to be displayed, with their own template and UI parameters and
     * their own support files and nothing else, which is exactly what one layer
     * of their own says.
     *
     * Saying it, rather than leaving `chainlayers` null, is what keeps the
     * attempt path off the CodeRunner 5 prototype lookup: question.php falls
     * back on resolving a prototype by name whenever it finds no chain, and
     * that lookup is the second resolution path this release removes. The
     * fallback itself survives only for the test helpers, which build a
     * question without loading it; see the removal inventory in
     * docs/v6/coderunner6-code-checks-and-milestones.md.
     *
     * @param object $options the question's options, modified in place.
     */
    protected function record_own_chain_only($options) {
        $options->chainlayers = [[
            'source' => self::QUESTION_LAYER,
            'templateparams' => (string) ($options->templateparams ?? ''),
            // A null language is left as the empty string, which means "none",
            // because that is what CodeRunner 5 made of it for a question with
            // nothing to inherit. The registry default would be twig, and
            // would start rendering parameters that have never been rendered.
            'templateparamslang' => (string) ($options->templateparamslang ?? ''),
            'uiparameters' => $options->uiparameters ?? null,
            'uiplugin' => $options->uiplugin ?? null,
        ]];
        $options->supportfileareas = [];
    }

    /**
     * Each layer of a chain, with what it contributes to the collected fields.
     *
     * @param \qtype_coderunner\v6\prototype_chain $chain the resolved chain.
     * @return array list of layer descriptions, root first.
     */
    public function chain_layers($chain) {
        $layers = [];
        $uiplugin = null;

        foreach ($chain->layers() as $layer) {
            if ($layer->has('uiplugin')) {
                // The UI plugin in force at this point in the chain, which is
                // what decides whether this layer's UI parameters apply.
                $uiplugin = $layer->get('uiplugin');
            }
            $layers[] = [
                'source' => $layer->source,
                'templateparams' => $layer->has('templateparams') ? $layer->get('templateparams') : '',
                'templateparamslang' => $layer->has('templateparamslang')
                    ? $layer->get('templateparamslang')
                    : \qtype_coderunner\v6\field_registry::get('templateparamslang')->default,
                'uiparameters' => $layer->has('uiparameters') ? $layer->get('uiparameters') : null,
                'uiplugin' => $uiplugin,
            ];
        }
        return $layers;
    }

    /**
     * Add to the given target object all the inherited fields from the question's prototype
     * record that have not been overridden (i.e. that are null).
     * If the given prototype is null (a broken question) nothing happens.
     * If any of the inherited fields are modified (i.e. any of the extra fields not
     * in the noninheritedFields list), the 'customise' field is set.
     * This is used only to display the customisation panel during authoring.
     * @param object $target the target object whose fields are being set. It should
     * be either a qtype_coderunner_question object or its options field ($question->options).
     * @param string $prototype the prototype question. Null if non-existent or more than one (a broken question).
     */
    public function set_inherited_fields($target, $prototype) {
        $target->customise = false; // Starting assumption.

        if ($prototype === null || is_array($prototype)) {
            return;
        }

        $extrafields = $this->extra_question_fields();
        array_shift($extrafields); // Remove the extraneous qtype_coderunner_options entry.
        $inheritedfields = array_diff($extrafields, $this->noninherited_fields());
        foreach ($inheritedfields as $field) {
            $prototypevalue = $prototype->$field;
            if (
                isset($target->$field) &&
                    $target->$field !== null &&
                    $target->$field !== '' &&
                    $target->$field != $prototypevalue
            ) {
                    $target->customise = true; // An inherited field has been changed.
            } else {
                $target->$field = $prototypevalue; // Inherit the field value.
            }
        }

        if (!isset($target->sandbox)) {
            $target->sandbox = null;
        }

        if (!isset($target->grader)) {
            $target->grader = null;
        }

        if (!isset($target->sandboxparams) || trim($target->sandboxparams ?? '') === '') {
            $target->sandboxparams = null;
        }
    }

    /**
     * Get a given named prototype available in a given context.
     *
     * To be valid, the named prototype (a question of the specified type
     * and with prototypetype non zero) must be in a question category that's
     * available in the given current context.
     * Only the most recent version of the question prototype is returned.
     *
     * @param string $coderunnertype prototype name.
     * @param context $context a context.
     * @param boolean $checkexistenceonly if true the function returns true if
     * the prototype exists, rather than the prototype itself.
     * @return qtype_coderunner_question prototype the prototype for the given
     * question type in the given context or null if no prototype can be found
     * or if more than one prototype is found.
     */
    public static function get_prototype($coderunnertype, $context, $checkexistenceonly = false) {
        global $DB;
        $contextids = self::prototype_contexts($context);
        [$contextcondition, $params] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED, 'ctx');
        $params['coderunnertype'] = $coderunnertype;
        $params['hidden'] = question_version_status::QUESTION_STATUS_HIDDEN;
        $params['hidden2'] = question_version_status::QUESTION_STATUS_HIDDEN;

        // Hidden versions are excluded, both when finding the most recent
        // version of each prototype and when matching it, so that a prototype
        // deleted from the question bank (which merely hides it, if it is in
        // use) no longer counts as a duplicate. The redundant outer check
        // guards against sites with duplicate question_versions rows.
        $sql = "SELECT q.id, q.name, qc.name as category
                  FROM {question_coderunner_options} qco
                  JOIN {question} q ON qco.questionid = q.id
                  JOIN {question_versions} qv ON qv.questionid = q.id
                  JOIN {question_bank_entries} qbe ON qv.questionbankentryid = qbe.id
                  JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
                 WHERE (qv.version = (SELECT MAX(v.version)
                                        FROM {question_versions} v
                                        JOIN {question_bank_entries} be ON be.id = v.questionbankentryid
                                       WHERE be.id = qbe.id
                                         AND v.status <> :hidden)
                                     )
                   AND qv.status <> :hidden2
                   AND qco.prototypetype != 0
                   AND qc.contextid $contextcondition
                   AND qco.coderunnertype = :coderunnertype";

        $validprotoids = $DB->get_records_sql($sql, $params);
        if (count($validprotoids) !== 1) {
            return count($validprotoids) === 0 ? null : $validprotoids;  // If either no or too many prototypes are found.
        } else if ($checkexistenceonly) {
            return true;
        } else {
            $proto = reset($validprotoids);
            $prototype = question_bank::load_question($proto->id);
            self::update_question_text_maybe($prototype);
            return $prototype;
        }
    }


    /**
     * Return a list of the contexts in which accessible prototypes might exist.
     *
     * Public so that the prototype health report can search exactly the same
     * set of contexts as prototype resolution does at run time.
     *
     * @param context $context The context in which we're asking for prototypes.
     * @return array a list of contextids in which we'll look for prototypes.
     */
    public static function prototype_contexts($context) {
        // Get the course in which the context is located.
        $contextids = [];

        // A site may have no system-level question bank, and that is not an
        // error: it simply has no site-wide prototype questions, so there is
        // one fewer context to search. This used to throw, which was
        // defensible only while `update_question_types()` guaranteed the
        // bank existed -- it created one if there was none, as a side
        // effect of installing the prototype questions there. With that
        // gone nothing creates it, and the health report would have raised
        // a coding exception on any site that had never had one.
        $frontpageqbank = question_bank_helper::get_default_open_instance_system_type(get_site());
        if ($frontpageqbank !== null) {
            $contextids[] = $frontpageqbank->context->id;
        }
        $course = $context->get_course_context(false);
        if ($course) {
            $courseid = $course->instanceid;
            $allcaps = [];  // We don't want to restrict access to prototypes by students.
            $sharedbanks = question_bank_helper::get_activity_instances_with_shareable_questions([$courseid], [], $allcaps);
            $privatebanks = question_bank_helper::get_activity_instances_with_private_questions([$courseid], [], $allcaps);
            foreach (array_merge($sharedbanks, $privatebanks) as $bank) {
                // Moodle < 5.2 returns stdClass with contextid; 5.2+ returns formatted_bank with cminfo.
                $contextids[] = $bank->contextid ?? $bank->cminfo->context->id;
            }
        }

        // **Distinct, because for a question in the front page course the
        // site bank is also one of that course's banks** and so was added
        // twice. CodeRunner 5 never noticed: get_prototype() hands this list
        // to a single SQL `IN` clause and keys the result by question id, so a
        // repeat cost nothing. A caller that walks the list instead counts the
        // same prototype once per repeat -- which is how every question in the
        // front page course came to report "Missing or broken prototype"
        // after the 6.0 upgrade of coderunner.org.nz, the migration reading
        // one prototype seen twice as two of that name. Reported 30 November.
        return array_values(array_unique($contextids));
    }

    /**
     * Get the context for a question.
     *
     * @param stdClass $question a row from either the question or question_coderunner_options tables.
     * @return context the corresponding context id.
     */
    public static function question_context($question) {
        return context::instance_by_id(self::question_contextid($question));
    }

    /**
     * Get the context id for a question.
     *
     * @param stdClass $question a row from either the question or question_coderunner_options tables.
     * @return int the corresponding context id.
     */
    public static function question_contextid($question) {
        global $DB;

        if (is_array($question)) {
            return null; // Multiple prototypes can cause this.
        } else if (isset($question->contextid)) {
            return $question->contextid;
        } else {
            $questionid = isset($question->questionid) ? $question->questionid : $question->id;
            $sql = "SELECT contextid FROM {question_categories} qc
                        JOIN {question_bank_entries} qbe ON qbe.questioncategoryid = qc.id
                        JOIN {question_versions} qv ON qv.questionbankentryid = qbe.id
                        JOIN {question} q ON qv.questionid = q.id
                    WHERE q.id = ?";
            return $DB->get_field_sql($sql, [$questionid], MUST_EXIST);
        }
    }

    // For built-in prototypes, replace the question text (which is used for
    // in-line help in the question authoring form) with the appropriate
    // language string.
    protected static function update_question_text_maybe($prototype) {
        if ($prototype->prototypetype == 1) { // Built-in prototype.
            $stringname = 'qtype_' . $prototype->coderunnertype;
            $prototype->questiontext = get_string($stringname, 'qtype_coderunner');
        }
    }

    // Initialise the question_definition object from the questiondata
    // read from the database (probably a cached version of the question
    // object from the database enhanced by a call to get_question_options).
    // Only fields not explicitly listed in extra_question_fields (i.e. those
    // fields not from the question_coderunner_options table) need handling here.
    // All we do is flatten the question->options fields down into the
    // question itself, which will be all those fields of question->options
    // not already flattened down by the parent implementation.
    protected function initialise_question_instance(question_definition $question, $questiondata) {
        parent::initialise_question_instance($question, $questiondata);
        foreach ($questiondata->options as $field => $value) {
            if (!isset($question->$field)) {
                $question->$field = $value;
            }
        }
    }


    // Override default question deletion code to delete all the question's
    // testcases.
    // Includes a check if the question being deleted is a prototype. Currently
    // I don't have a good way to check if the prototype being deleted has
    // "children" in the current context. It's over to question authors to make
    // sure they don't delete in-use prototypes.
    // All I do when a prototype is deleted is invalidate cached child questions
    // so that at least their subsequent behaviour is consistent with the
    // missing prototype. This can occasionally be helpful, e.g. if a duplicate
    // prototype has somehow been created, and is then deleted again, the
    // child question will now function correctly.
    public function delete_question($questionid, $contextid) {
        global $DB;

        $question = $DB->get_record(
            'question_coderunner_options',
            ['questionid' => $questionid]
        );

        $this->notify_prototype_children_if_any($question);
        $success = $DB->delete_records(
            "question_coderunner_tests",
            ['questionid' => $questionid]
        );
        return $success && parent::delete_question($questionid, $contextid);
    }


    // Function to notify any children of a given question (if it is a
    // prototype) that the parent has been edited (or perhaps deleted).
    private function notify_prototype_children_if_any($question) {
        if ($question->prototypetype != 0) {
            // A CodeRunner 5 child is matched by name, which is all that tied
            // it to its prototype. The CodeRunner 6 equivalent, for a question
            // holding a prototype id, is
            // local_coderunner_manager\prototype_repository::notify_dependent_questions().
            \qtype_coderunner\v6\question_cache::uncache_matching(
                'prototypetype = 0 AND coderunnertype = ?',
                [$question->coderunnertype]
            );
        }
    }

    /******************** EDIT FORM OPTIONS ************************/

    /**
     * @return array the choices that should be offered for the number of attachments.
     */
    public function attachment_options() {
        return [
            0 => get_string('no'),
            1 => '1',
            2 => '2',
            3 => '3',
            -1 => get_string('unlimited'),
        ];
    }

    /**
     * @return array the choices that should be offered for the number of required attachments.
     */
    public function attachments_required_options() {
        return [
            0 => get_string('attachmentsoptional', 'qtype_coderunner'),
            1 => '1',
            2 => '2',
            3 => '3',
        ];
    }

    /**
     * @return array the options for maximum file size
     */
    public function attachment_filesize_max() {
        return [
            1024 => '1 kB',
            10240 => '10 kB',
            102400 => '100 kB',
            1048576 => '1 MB',
            10485760 => '10 MB',
            104857600 => '100 MB',
        ];
    }


    /******************** IMPORT/EXPORT FUNCTIONS ***************************/

    /*
     * Imports question from the Moodle XML format
     *
     * Overrides default since coderunner questions contain a list of testcases,
     * not a list of answers.
     *
     */
    public function import_from_xml(
        $data,
        $question,
        qformat_xml $format,
        $extra = null
    ) {

        if ($extra != null) {
            throw new coding_exception("coderunner:import_from_xml: unexpected 'extra' parameter");
        }

        $questiontype = $data['@']['type'];
        if ($questiontype != $this->name()) {
            return false;
        }

        $extraquestionfields = $this->extra_question_fields();
        if (!is_array($extraquestionfields)) {
            return false;
        }

        // Omit table name.
        array_shift($extraquestionfields);
        $qo = $format->import_headers($data);
        $qo->qtype = $questiontype;

        $newdefaults = [
            'allornothing' => 1,
            'precheck' => 0,
            'answerboxlines' => 15,
            'answerboxcolumns' => 90,
            'validateonsave' => 1,
            'answerpreload' => '',
            'globalextra' => '',
            'useace' => 1,
            'iscombinatortemplate' => null, // Probably unnecessary?
            'template' => null, // Probably unnecessary?
            'templateparamslang' => 'twig',
            'templateparamsevalpertry' => 0,
            'templateparamsevald' => null,
            'uiparameters' => null,
            'hidecheck' => 0,
            'attachments' => 0,
            'extractcodefromjson' => 1,
            'giveupallowed' => 0,
            // CodeRunner 6: absent from any export, since export_to_xml()
            // blanks both. They are defaulted here only so that a file
            // containing them cannot seed a stale value; the import goes on
            // through save_question_options(), which recomputes both from the
            // prototype name by calling set_prototype_reference().
            'prototypeid' => null,
            'overrides' => null,
        ];

        foreach ($extraquestionfields as $field) {
            if ($field === 'template'  && isset($data['#']['pertesttemplate'])) {
                // Import from pre-version 3.1.
                if ($format->getpath($data, ['#', 'enablecombinator', 0, '#'], 0) != 0) {
                    $qo->template = $format->getpath($data, ['#', 'combinatortemplate', 0, '#'], '');
                    $qo->iscombinatortemplate = 1;
                } else {
                    $qo->template = $format->getpath($data, ['#', 'pertesttemplate', 0, '#'], '');
                    $qo->iscombinatortemplate = 0;
                }
            } else {
                if ($field === 'iscombinatortemplate' && isset($qo->iscombinatortemplate)) {
                    continue; // Already loaded in the case of a legacy question.
                }
                if (array_key_exists($field, $newdefaults)) {
                    $default = $newdefaults[$field];
                } else {
                    $default = '';
                }
                $qo->$field = $format->getpath($data, ['#', $field, 0, '#'], $default);
            }
        }

        $qo->isnew = true;

        $qo->testcases = [];

        if (
            isset($data['#']['testcases'][0]['#']['testcase']) &&
                is_array($data['#']['testcases'][0]['#']['testcase'])
        ) {
            $testcases = $data['#']['testcases'][0]['#']['testcase'];
            foreach ($testcases as $testcase) {
                $tc = new stdClass();
                $tc->testcode = $testcase['#']['testcode'][0]['#']['text'][0]['#'];
                $tc->stdin = $testcase['#']['stdin'][0]['#']['text'][0]['#'];
                if (isset($testcase['#']['output'])) { // Handle old exports.
                    $tc->expected = $testcase['#']['output'][0]['#']['text'][0]['#'];
                } else {
                    $tc->expected = $testcase['#']['expected'][0]['#']['text'][0]['#'];
                }
                $tc->extra = $testcase['#']['extra'][0]['#']['text'][0]['#'];
                $tc->display = 'SHOW';
                $tc->mark = 1.0;
                if (isset($testcase['@']['mark'])) {
                    $tc->mark = floatval($testcase['@']['mark']);
                }
                if (isset($testcase['@']['hidden']) && $testcase['@']['hidden'] == "1") {
                    $tc->display = 'HIDE';  // Handle old-style export too.
                }
                if (isset($testcase['#']['display'])) {
                    $tc->display = $testcase['#']['display'][0]['#']['text'][0]['#'];
                }
                if (isset($testcase['@']['hiderestiffail'])) {
                    $tc->hiderestiffail = $testcase['@']['hiderestiffail'] == "1" ? 1 : 0;
                } else {
                    $tc->hiderestiffail = 0;
                }
                if (isset($testcase['@']['testtype'])) {
                    $tc->testtype = intval($testcase['@']['testtype']);
                } else {
                    $tc->testtype = 0;
                }
                $tc->useasexample = $testcase['@']['useasexample'] == "1" ? 1 : 0;
                $qo->testcases[] = $tc;
            }
        }

        // Import any support files.
        $datafiles = $format->getpath(
            $data,
            ['#', 'testcases', 0, '#', 'file'],
            []
        );
        if (is_array($datafiles)) { // Seems like a non-array does occur in some versions of PHP!
            $qo->datafiles = $format->import_files_as_draft($datafiles);
        }

        // Import any sample answer attachments.
        if (isset($data['#']['answerfiles'])) {
            $samplefiles = $format->getpath($data, ['#', 'answerfiles', 0, '#', 'file'], []);
            if (is_array($samplefiles)) {
                $qo->sampleanswerattachments = $format->import_files_as_draft($samplefiles);
            }
        }

        // The prototype's uuid, and whatever the file carries of its chain
        // (decision 32). Both ride on the question object because
        // save_question_options(), which resolves them against this site, is
        // given no format object to ask. Nothing is set for a CodeRunner 5
        // file, which names its prototype by name alone.
        $chain = \qtype_coderunner\v6\chain_transport::read_for($data, $format);
        if ($chain !== null) {
            $qo->prototypeuuid = $chain['uuid'];
            $qo->prototypechain = $chain['chain'];

            // What this site has to say about that chain (decision 34): a
            // refusal where the file cannot be honoured, a warning where a
            // local prototype of the same uuid holds different settings.
            // `qformat_default::error()` is protected, so the two halves of
            // what it does are raised separately: `importerrors` is public and
            // is what the stop-on-error gate reads, and a notification carries
            // the reason to whoever ran the import. The gate sits between the
            // parse and the first write, so a refusal saves nothing.
            $report = \qtype_coderunner\v6\chain_transport::import_report($qo, $format);
            foreach ($report['refusals'] as $refusal) {
                $format->importerrors++;
                \core\notification::error($refusal);
            }
            foreach ($report['warnings'] as $warning) {
                \core\notification::warning($warning);
            }
        }

        return $qo;
    }

    /*
     * Export question to the Moodle XML format
     *
     * We override the default method because we don't have 'answers' but
     * testcases.
     *
     */

    // Exporting is complicated by inheritance from the prototype.
    // To deal with this we re-read the prototype and include in the
    // export only the coderunner extra fields that are not inherited or that
    // are not equal in value to the field from the prototype.

    public function export_to_xml($question, qformat_xml $format, $extra = null) {
        if ($extra !== null) {
            throw new coding_exception("coderunner:export_to_xml: Unexpected parameter");
        }

        // Copy the question so we can modify it for export
        // (Just in case the original gets used elsewhere).
        // clone is shallow, so options has to be copied as well: without this
        // every "export only" change below is made to the caller's question
        // too, which matters now that resolution reads two of those columns.
        $questiontoexport = clone $question;
        $questiontoexport->options = clone $question->options;

        // The legacy columns are derived from the prototype chain, not read off
        // the row and not compared against a CodeRunner 5 prototype question
        // (decision 32). The same set_legacy_columns() that the save path uses,
        // so there is one derivation and export cannot drift from what save
        // writes -- and so that when the columns are dropped from the table in
        // phase 4, the export format does not move.
        //
        // What it replaces was wrong in two ways, not merely dated. It looked
        // the prototype up by name among CodeRunner 5 prototype *questions*, so
        // a question built on a prototype created in the manager -- which has no
        // such question -- found nothing and fell through to exporting the row
        // verbatim. And where it did find one, it nulled every field whose value
        // equalled the prototype's, including the fields CodeRunner 5 read
        // directly and 6 therefore pins on every question: those came back as
        // inherited on import, quietly taking the importing site's value in
        // place of the author's.
        //
        // Two questions are left alone. A legacy prototype question is not a
        // question with a prototype -- it has no overrides document and nothing
        // to inherit -- so deriving would null the very columns that are its
        // content. And a question with no document at all has nothing to derive
        // from, which on a 6.0 site means one the migration task has not swept
        // yet; its row is still the authority, and the CodeRunner 5 comparison
        // is still the right way to decide which of its columns are its own.
        $isquestion = $questiontoexport->options->prototypetype == 0;
        $hasdocument = ($questiontoexport->options->overrides ?? '') !== '';
        if ($isquestion && $hasdocument) {
            $this->set_legacy_columns($questiontoexport->options);
        } else if ($isquestion) {
            $this->blank_inherited_fields_from_prototype_question($questiontoexport, $question);
        }

        // Neither of the CodeRunner 6 columns belongs in a shareable file. The
        // prototype id means nothing anywhere but this site, and the overrides
        // document is derived from the question's own columns, which are
        // exported beside it. An import recomputes both from the prototype name
        // in coderunnertype, through set_prototype_reference(), so exporting
        // them would be at best redundant and at worst a local id that looks
        // meaningful. The elements are left in place but empty; M5 decides what
        // a portable prototype reference looks like (decision 18).
        $questiontoexport->options->prototypeid = null;
        $questiontoexport->options->overrides = null;

        $expout = parent::export_to_xml($questiontoexport, $format, $extra);

        $expout .= "    <testcases>\n";

        foreach ($question->options->testcases as $testcase) {
            $useasexample = $testcase->useasexample ? 1 : 0;
            $hiderestiffail = $testcase->hiderestiffail ? 1 : 0;
            $testtype = isset($testcase->testtype) ? $testcase->testtype : 0;
            $mark = sprintf("%.7f", $testcase->mark);
            $expout .= "      <testcase testtype=\"$testtype\" useasexample=\"$useasexample\"";
            $expout .= " hiderestiffail=\"$hiderestiffail\" mark=\"$mark\" >\n";
            foreach (['testcode', 'stdin', 'expected', 'extra', 'display'] as $field) {
                $exportedvalue = $format->writetext($testcase->$field, 4);
                $expout .= "      <{$field}>\n        {$exportedvalue}      </{$field}>\n";
            }
            $expout .= "    </testcase>\n";
        }

        // Add datafiles within the scope of the <testcases> element.
        $fs = get_file_storage();
        $contextid = $question->contextid;
        $datafiles = $fs->get_area_files(
            $contextid,
            'qtype_coderunner',
            'datafile',
            $question->id
        );
        $expout .= $format->write_files($datafiles);

        $expout .= "    </testcases>\n";

        // If there are any sample answer attachments, add them in a new
        // <answerfiles> element.
        $sampleanswerfiles = $fs->get_area_files(
            $contextid,
            'qtype_coderunner',
            'samplefile',
            $question->id
        );
        if (count($sampleanswerfiles) > 0) {
            $expout .= "    <answerfiles>\n";
            $expout .= $format->write_files($sampleanswerfiles);
            $expout .= "    </answerfiles>\n";
        }

        // The prototype's uuid, and its chain's definition if this is the first
        // question in the file to need it (decision 32). Read from $question
        // rather than the exported copy, whose prototype id has just been
        // blanked. Nothing is written for a question with no prototype.
        $expout .= \qtype_coderunner\v6\chain_transport::write_for($question, $format);

        return $expout;
    }


    /**
     * Utility func: remove all '\r' chars from $s.
     *
     * Trailing newlines are deliberately not trimmed. From 2014 until August
     * 2026 this function's comment claimed that they were, but the test
     * compared a one-character substr against '\n' in single quotes -- a
     * two-character string -- so the loop never ran once. Making the code
     * match the comment (093f6a1d) re-enabled a trim that nothing had relied
     * on for twelve years, and broke every question whose stdin ends in a
     * blank line to mark end of input.
     *
     * Nothing needs it. Every consumer that should ignore trailing whitespace
     * strips it at the point of use: the equality and near-equality graders
     * clean both sides, the regex grader rtrims the expected value, the result
     * table tidies and rtrims what it displays, and an all-blank column is
     * found with trim() rather than by storing a trimmed value. Trimming here
     * would change only what the sandbox is fed as stdin and what a template
     * or a custom grader sees -- the data an author means literally.
     *
     * @param string $s the text to filter.
     * @return string the text with every '\r' character removed.
     */
    private function filter_crs($s) {
        return str_replace("\r", "", $s);
    }
}
