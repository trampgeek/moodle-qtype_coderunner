<?php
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
 * @package    moodlecore
 * @subpackage backup-moodle2
 * @copyright  &copy; 2012 Richard Lobb
 * @author     Richard Lobb richard.lobb@canterbury.ac.nz
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once($CFG->dirroot . '/question/type/coderunner/questiontype.php');

/**
 * Restore plugin class for coderunner questions.
 */
class restore_qtype_coderunner_plugin extends restore_qtype_plugin {
    /**
     * Returns the paths to be handled by the plugin at question level.
     */
    public function define_question_plugin_structure() {

        $paths = [];

        // Add options and testcases to the restore structure.
        $this->add_question_options($paths);
        $this->add_question_testcases($paths);

        return $paths; // And return the paths.
    }

    /*
     * Add the options to the restore structure.
     */
    private function add_question_options(&$paths) {
        // Check $paths is an array.
        if (!is_array($paths)) {
            throw new restore_step_exception('paths_must_be_array', $paths);
        }

        $elename = 'coderunner_options';
        $elepath = $this->get_pathfor('/coderunner_options/coderunner_option');  // We used get_recommended_name() so this works.
        $paths[] = new restore_path_element($elename, $elepath);
    }

    /*
     * Add the testcases to the restore structure.
     */
    private function add_question_testcases(&$paths) {
        // Check $paths is one array.
        if (!is_array($paths)) {
            throw new restore_step_exception('paths_must_be_array', $paths);
        }

        $elename = 'coderunner_testcases';
        $elepath = $this->get_pathfor('/coderunner_testcases/coderunner_testcase');
        $paths[] = new restore_path_element($elename, $elepath);
    }


    /*
     * Called during restore to process the testcases within the
     * backup element.
     */
    public function process_coderunner_testcases($data) {
        global $DB;

        $data = (object)$data;

        // Detect if the question is created or mapped.
        $oldquestionid   = $this->get_old_parentid('question');
        $newquestionid   = $this->get_new_parentid('question');
        $questioncreated = $this->get_mappingid('question_created', $oldquestionid) ? true : false;

        // If the question has been created by restore, insert the new testcase.
        if ($questioncreated) {
            $data->questionid = $newquestionid;
            // Insert record.
            $DB->insert_record("question_coderunner_tests", $data);
        }
        // Nothing to remap if the question already existed.
    }

    /*
     * Called during restore to process the options within the
     * backup element.
     */
    public function process_coderunner_options($data) {
        global $DB;

        $data = (object)$data;

        // Detect if the question is created or mapped.
        $oldquestionid   = $this->get_old_parentid('question');
        $newquestionid   = $this->get_new_parentid('question');
        $questioncreated = $this->get_mappingid('question_created', $oldquestionid) ? true : false;

        // If the question has been created by restore, we need to insert a new options record.
        if ($questioncreated) {
            $data->questionid = $newquestionid;

            // Convert pre-version 3.1 fields to post 3.1.
            if (
                isset($data->pertesttemplate) &&
                    trim($data->pertesttemplate ?? '') != '' &&
                    empty($data->enablecombinator) &&
                    $data->grader != 'CombinatorTemplateGrader'
            ) {
                $data->template = $data->pertesttemplate;
                $data->iscombinatortemplate = 0;
            }
            if (
                isset($data->combinatortemplate) &&
                    trim($data->combinatortemplate ?? '') != '' &&
                    ((isset($data->enablecombinator) &&
                    $data->enablecombinator == 1 ) ||
                            $data->grader == 'CombinatorTemplateGrader')
            ) {
                $data->template = $data->combinatortemplate;
                $data->iscombinatortemplate = 1;
            }
            if ($data->grader == 'CombinatorTemplateGrader') {
                $data->grader = 'TemplateGrader';
            }

            $this->record_prototype_reference($oldquestionid, $newquestionid, $data);
            self::set_v6_columns($data);

            // Carried by the backup to resolve the prototype, and not a column
            // of this table, so it goes no further.
            unset($data->prototypeuuid);

            // Insert the record.
            $DB->insert_record("question_coderunner_options", $data);
        }
        // Nothing to remap if the question already existed.
    }

    /**
     * @var string The item name a question's prototype reference is recorded
     *             under, for {@see after_restore_question()} to resolve.
     */
    const PROTOTYPE_REF_ITEM = 'qtype_coderunner_prototyperef';

    /**
     * Record what a question said its prototype was, for the after-restore stage.
     *
     * The question is written with a null `prototypeid` and the reference kept
     * here instead, because nothing can be resolved yet. **Within one question
     * the `qtype` element comes before `local`**, so a prototype at the question
     * attachment point -- a site-level one, or another course's -- is restored
     * *after* the question that needs it has been read; and a prototype at the
     * course attachment point is restored by a task that has not run. By
     * `after_restore_question()` both exist and both are mapped. Design
     * section 9 has the orderings in full.
     *
     * `restore_dbops::set_backup_ids_record()` rather than `set_mapping()`,
     * because only the low-level call takes the `info` payload and the
     * reference is three values rather than one id. Core's own parser
     * processors reach for it for the same reason.
     *
     * Nothing is recorded for a legacy prototype question: it is not a question
     * with a prototype, so it has no reference to resolve.
     *
     * @param int $oldquestionid the question's id in the backup.
     * @param int $newquestionid the question's id on this site.
     * @param \stdClass $data the options row as the backup described it.
     */
    protected function record_prototype_reference(
        int $oldquestionid,
        int $newquestionid,
        \stdClass $data
    ): void {
        if (($data->prototypetype ?? 0) != 0) {
            return;
        }

        \restore_dbops::set_backup_ids_record(
            $this->get_restoreid(),
            self::PROTOTYPE_REF_ITEM,
            $oldquestionid,
            $newquestionid,
            null,
            (object) [
                'prototypeid' => (int) ($data->prototypeid ?? 0),
                'uuid' => (string) ($data->prototypeuuid ?? ''),
                'coderunnertype' => (string) ($data->coderunnertype ?? ''),
            ]
        );
    }

    /**
     * Point this restore's questions at their prototypes.
     *
     * Launched by the final task, after every other task has run
     * (`restore_plan::execute_after_restore()`), so every prototype the backup
     * carried exists and is mapped, at both attachment points. This is the
     * stage design section 9 names, and why resolution is not attempted as each
     * question is read.
     *
     * Only the questions this restore created are considered, because only
     * those recorded a reference: a question matched to one already on the site
     * keeps that one's prototype, and a real site has hundreds of permanently
     * broken question versions -- 405 on the development site -- that a restore
     * has no business deciding anything about.
     *
     * @return void
     */
    public function after_restore_question() {
        global $DB;

        $references = $this->recorded_prototype_references();
        if (!$references) {
            return;
        }

        $context = \context_course::instance($this->get_task()->get_courseid());
        $linked = [];
        $unresolved = false;

        foreach ($references as $questionid => $reference) {
            $prototypeid = self::prototype_for_reference(
                $reference,
                $this->mapped_prototype_id($reference),
                $context
            );
            if ($prototypeid === null) {
                $unresolved = true;
                continue;
            }
            $DB->set_field(
                'question_coderunner_options',
                'prototypeid',
                $prototypeid,
                ['questionid' => $questionid]
            );
            $linked[] = $questionid;
        }

        // The rows were written straight to the table, so nothing has told core
        // these questions changed and any cached resolution still says broken.
        \qtype_coderunner\v6\question_cache::uncache($linked);

        if ($unresolved) {
            $this->request_prototype_sweep();
        }
    }

    /**
     * The references recorded during the walk, by this site's question id.
     *
     * Read back from `backup_ids_temp` rather than kept in a property, because
     * the instance that recorded them need not be the instance asking: the
     * table is keyed by the restore id, which every instance in the restore
     * shares. Core's own steps read it the same way, and decode `info` with the
     * same call.
     *
     * @return \stdClass[] reference objects, keyed by this site's question id.
     */
    protected function recorded_prototype_references(): array {
        global $DB;

        $rows = $DB->get_records('backup_ids_temp', [
            'backupid' => $this->get_restoreid(),
            'itemname' => self::PROTOTYPE_REF_ITEM,
        ]);

        $references = [];
        foreach ($rows as $row) {
            $references[(int) $row->newitemid] =
                (object) \backup_controller_dbops::decode_backup_temp_info($row->info);
        }
        return $references;
    }

    /**
     * What Moodle's id mapping says the backed-up prototype became here.
     *
     * The manager writes a mapping for every prototype it restores or adopts,
     * and `get_mappingid()` reads `backup_ids_temp` by restore id and item
     * name -- so this side needs no `annotate_ids()` of its own to use it. That
     * is why the question's `prototypeid` travels unannotated: it is a key into
     * the manager's mappings rather than an id for the framework to rewrite in
     * place, which it would not do anyway. Moodle remaps a field only where a
     * plugin asks it to, on both sides, because nothing else can know which
     * integers are foreign keys.
     *
     * @param \stdClass $reference the recorded reference.
     * @return int|null the local prototype id, or null if this restore carried
     *      no such prototype.
     */
    protected function mapped_prototype_id(\stdClass $reference): ?int {
        if ((int) ($reference->prototypeid ?? 0) === 0) {
            return null;
        }

        $mapped = $this->get_mappingid(
            \local_coderunner_manager\prototype_repository::BACKUP_ITEM,
            (int) $reference->prototypeid,
            false
        );
        return $mapped === false ? null : (int) $mapped;
    }

    /**
     * The prototype a restored question should point at.
     *
     * Three routes, tried in order, each for a case the one before it cannot
     * reach.
     *
     * **The id mapping**, for a prototype the backup carried -- which is every
     * prototype the backed-up course owns and every one its questions borrow,
     * both attachment points being written. It is what design section 9
     * specifies and it is authoritative: an identity rather than a description,
     * so it survives a name this restore had to suffix, which a name-based link
     * cannot. Nothing validates it against the uuid, because there is no
     * raw id here to doubt -- the manager wrote the mapping from the same
     * backup record this uuid was joined from.
     *
     * **The uuid**, for a prototype the backup deliberately did not carry: a
     * built-in, whose uuid is derived from its canonical name (decision 23) and
     * so is the same on every site. `find_one_by_uuid()` rather than a match
     * count, so that this picks the prototype the manager's own restore would
     * adopt -- the same function, the same scope tie-break, one answer.
     *
     * **The name**, for a backup carrying no reference at all. A pre-6.0 backup
     * is the case that needs it: it has no prototype records and no uuid, its
     * prototypes being prototype *questions* in the bank, so `coderunnertype`
     * is the only identifier in the file. It also catches a question that was
     * already broken where it was backed up from, which is what CodeRunner 5
     * did with every question and what the migration sweep still does.
     *
     * The name is reached from a uuid that matched nothing too. Dropping that
     * fall-through was proposed and rejected on 23 November: a prototype absent
     * from the target site is usually one whose canonical name is there under a
     * different identity, and the author's reading is that an edited site
     * prototype should only be tweaking memory limits and timeouts. The
     * exposure it leaves -- a cross-site restore finding an unrelated site
     * prototype of the same name -- is recorded as a known limitation under M5.
     *
     * A reference that resolves to nothing leaves the id null, so the question
     * reports itself broken at the point of use rather than grading against a
     * prototype that is not its own.
     *
     * Static, and taking the mapped id rather than looking it up, so that each
     * route can be tested on its own; `after_restore_question()` is the only
     * caller that has a restore to ask.
     *
     * @param \stdClass $reference the recorded reference: the backed-up
     *      prototype id, its uuid, and the question's type name.
     * @param int|null $mappedid what the id mapping said, or null where this
     *      restore carried no such prototype.
     * @param \context $context the context whose course resolves a name.
     * @return int|null the prototype's local id, or null if nothing matched.
     */
    public static function prototype_for_reference(
        \stdClass $reference,
        ?int $mappedid,
        \context $context
    ): ?int {
        $repository = new \local_coderunner_manager\prototype_repository();

        if ($mappedid !== null) {
            if ($repository->get($mappedid) === null) {
                // Impossible from any backup, however edited: the manager maps
                // a prototype it has just created or just found, so the row is
                // there. Reaching this means something deleted it mid-restore,
                // which no data can describe and no fallback should paper over.
                throw new \coding_exception(
                    'A restored prototype mapping points at no prototype',
                    "mapped prototype id {$mappedid}"
                );
            }
            return $mappedid;
        }

        $uuid = (string) ($reference->uuid ?? '');
        if ($uuid !== '') {
            $coursecontext = $context->get_course_context(false);
            $byuuid = $repository->find_one_by_uuid(
                $uuid,
                $coursecontext ? (int) $coursecontext->instanceid : 0
            );
            if ($byuuid !== null) {
                return (int) $byuuid->id;
            }
        }

        return (new qtype_coderunner())->resolve_prototype_id(
            (string) ($reference->coderunnertype ?? ''),
            $context
        );
    }

    /**
     * Ask for the prototype sweep, because a question did not resolve.
     *
     * A pre-6.0 backup carries its course's own prototype *questions*, and
     * those become prototypes in the manager only when the install task next
     * runs. Until then there is nothing of their name to resolve against, so
     * every question in the restored course that is built on one arrives
     * broken. The task fixes both halves in the right order -- it snapshots the
     * prototype questions, then sweeps the questions whose prototype id is
     * null -- but nothing was asking it to run: it is queued by the manager's
     * install and upgrade steps alone, so on a site that is not being upgraded
     * the restored course stayed broken indefinitely.
     *
     * Asked only when a question actually failed to resolve, so a restore whose
     * prototypes are all present queues nothing. Asked here rather than as each
     * question is written, which is where it used to be: during the walk
     * "unresolved" means only "not resolved yet", and for a course's own
     * prototypes it always did.
     *
     * @return void
     */
    protected function request_prototype_sweep(): void {
        \local_coderunner_manager\prototype_installer::queue_migration();
    }

    /**
     * Set the CodeRunner 6 columns on an options row being restored.
     *
     * **The prototype id is deliberately left null.** It is resolved in
     * `after_restore_question()`, where every prototype the backup carried
     * exists and is mapped: {@see record_prototype_reference()} for why nothing
     * can be resolved during the walk, and {@see prototype_for_reference()} for
     * the routes. Carrying the backed-up id over would be worse than writing
     * nothing, because it is the exporting site's own integer and points at
     * whatever holds that id here -- right by accident on the same site,
     * silently wrong across sites.
     *
     * **A pre-6.0 backup has no overrides document, and must be given one
     * here.** Its settings are in the CodeRunner 5 columns beside it, where
     * null means inherited, so the migration's own converter turns them into
     * one — the same code, per question, that the migration task runs in bulk.
     *
     * Leaving it for the task to find was the obvious alternative and is not
     * safe, because of what the half-converted state does in the meantime. A
     * null overrides document means *this question overrides nothing*, so
     * `resolve_inherited_fields()` overwrites every inherited column from the
     * chain, and the sixteen fields CodeRunner 5 read straight from the column
     * — the penalty regime, the answer box size, the attachment settings and
     * the rest — are replaced by the prototype's. The question renders and
     * grades perfectly well with the wrong settings, until something runs the
     * migration; and nothing does, on a site that is not being upgraded.
     * Converting here closes the window instead of shortening it.
     *
     * **An empty element is not a document.** Moodle backup writes a null
     * column as an empty element and the restore carries it through as `''`,
     * which `json_decode()` reads as nothing at all — the same trap the Moodle
     * XML importer set for the question form, where it was solved with an
     * explicit marker. So emptiness is tested rather than presence.
     *
     * @param \stdClass $data the options row, modified in place.
     */
    public static function set_v6_columns(\stdClass $data): void {
        if (($data->prototypetype ?? 0) != 0) {
            // A legacy prototype question is not a question with a prototype:
            // it has nothing to inherit and nothing to override, and the
            // prototype installer converts it into a prototype of its own when
            // it next runs. Same rule as set_prototype_reference().
            $data->prototypeid = null;
            $data->overrides = null;
            return;
        }

        $data->prototypeid = null;

        if (($data->overrides ?? '') === '') {
            $data->overrides = json_encode(
                \qtype_coderunner\v6\legacy_converter::question_overrides((array) $data)->to_array()
            );
        }
    }

    // Add the extra methods required by MDL-83541.
    // #[Override]  // This breaks the restore at run time if used with older versions of moodle so commented out.
    public static function convert_backup_to_questiondata(array $backupdata): stdClass {
        $questiondata = parent::convert_backup_to_questiondata($backupdata);
        $qtype = $questiondata->qtype;

        if (isset($backupdata["plugin_qtype_{$qtype}_question"]['coderunner_testcases'])) {
            $questiondata->options->testcases = [];
            foreach ($backupdata["plugin_qtype_{$qtype}_question"]['coderunner_testcases']['coderunner_testcase'] as $record) {
                $testcase = new stdClass();
                $fields = [ 'testcode', 'testtype', 'expected', 'useasexample', 'display',
                    'hiderestiffail', 'mark', 'stdin', 'extra'];
                foreach ($fields as $field) {
                    if (isset($record[$field])) {   // Old backups don't have testtype.
                        $testcase->$field = $record[$field];
                    }
                }
                $questiondata->options->testcases[] = $testcase;
            }
        }

        if (isset($backupdata["plugin_qtype_{$qtype}_question"]['coderunner_options'])) {
            $questiondata->options = (object) array_merge(
                (array) $questiondata->options,
                $backupdata["plugin_qtype_{$qtype}_question"]['coderunner_options']['coderunner_option'][0]
            );
        }

        return $questiondata;
    }

    // #[Override]  // This breaks the restore at run time if used with older versions of moodle so commented out.
    protected function define_excluded_identity_hash_fields(): array {
        return [
            '/answers',
            '/hints',
            '/prototype',
            '/options/customise',
            '/options/prototypeid',
            // The prototype's uuid travels in the backup so that a cross-site
            // restore can find the prototype, and is not a column, so the
            // database side of the comparison never has it. That makes it one
            // extra *value* on one side, and core reduces a question to a
            // sorted multiset of its values -- so leaving it in meant no 6.0
            // backup matched anything, and a restore copied every question in
            // it. That is the duplication bug this list exists to prevent, and
            // it was re-armed by adding the element. Excluded for the same
            // reason as prototypeid beside it: both are pointers at a
            // prototype rather than anything about the question, and
            // `coderunnertype` already carries the prototype's name as
            // content.
            '/options/prototypeuuid',
            // The overrides document is excluded for as long as the CodeRunner
            // 5 columns are still written, because those columns carry the same
            // content and this does not: a pre-6.0 backup has no overrides
            // element at all, so leaving it in the hash stops such a backup
            // matching anything and makes the restore copy every question in
            // it. That is the duplication bug that grew sites' question banks
            // exponentially before CodeRunner supplied a hash at all. It
            // returns, canonicalised, in phase 4, when the legacy columns go
            // and it becomes the only record of what a question overrides.
            '/options/overrides',
            '/options/templateparamsevald',
            '/options/testcases/id',
            '/options/testcases/questionid',
        ];
    }

    // #[Override]  // This breaks the restore at run time if used with older versions of moodle so commented out.
    public static function remove_excluded_question_data(stdClass $questiondata, array $excludefields = []): stdClass {
        if (isset($questiondata->options->customise)) {
            unset($questiondata->options->customise);
        }
        if (isset($questiondata->prototype)) {
            unset($questiondata->prototype);
        }
        if (isset($questiondata->answers)) {
            unset($questiondata->answers);
        }
        if (isset($questiondata->options->answers)) {
            unset($questiondata->options->answers);
        }
        if (isset($questiondata->hints)) {
            unset($questiondata->hints);
        }

        // Hack: convert all cases of allowmultiplestdins being false to null.
        if (isset($questiondata->options) && ! ($questiondata->options->allowmultiplestdins ?? null)) {
            $questiondata->options->allowmultiplestdins = null;
        }

        if (isset($questiondata->options->testcases)) {
            foreach ($questiondata->options->testcases as $testcase) {
                if (isset($testcase->id)) {
                    unset($testcase->id);
                }
                if (isset($testcase->questionid)) {
                    unset($testcase->questionid);
                }
            }
        }
        return parent::remove_excluded_question_data($questiondata, $excludefields);
    }
}
