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
 * Finding the CodeRunner 5 prototype questions a migrated site no longer needs.
 *
 * @package   qtype_coderunner
 * @copyright 2026 Richard Lobb, The University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_coderunner\v6;

use local_coderunner_manager\prototype_repository;

/**
 * Which legacy prototype questions are safe to delete, and deleting them.
 *
 * **The migration leaves them behind on purpose.** It is additive: it snapshots
 * each CodeRunner 5 prototype question into the manager and changes nothing
 * about the question itself, so a fault found weeks later can be corrected and
 * the migration re-run from data that is still there (design section 10). What
 * is left is one dead question per prototype, rendering with the banner that
 * says it defines nothing. Design section 10 removes the support for them
 * altogether in 7.0; this is the tool for a site that is satisfied before then
 * and wants its question bank tidy. **Never automatic**, for the reason above.
 *
 * So the whole of this class is the question *may I*, and it has two halves.
 *
 * **Converted?** The manager must already hold a prototype of this name at this
 * question's scope, where scope is the course of its bank's context, or the
 * site for the front page's -- the rule `prototype_installer::scope_of()`
 * snapshotted by. If it does not, this question is the only copy of its
 * definition and deleting it would lose it. That covers the case where the
 * snapshot *skipped* one: a name already taken in the same scope is reported
 * and left alone rather than renamed, so an unconverted row here is a real
 * answer and not an accident of matching.
 *
 * **Still needed by name?** A question whose `prototypeid` is null has not been
 * converted, and the migration will find its prototype the way CodeRunner 5
 * did -- by name, among the contexts {@see \qtype_coderunner::prototype_contexts()}
 * gives for the question's own context. Delete the prototype question first and
 * that question can never be converted at all. This is the last caller of that
 * method, and it uses it exactly as the old resolver did, which is the point:
 * the set of contexts a question would search is the set of places where
 * deleting a prototype question could hurt it.
 *
 * Both halves are counted rather than merely tested, because an administrator
 * deciding whether to run this wants to see *why* a row is held back.
 */
class legacy_prototype_cleanup {
    /** @var int What CodeRunner 5 stored for a built-in prototype question. */
    const TYPE_BUILTIN = 1;

    /** @var int And for one an author wrote. */
    const TYPE_USER = 2;

    /**
     * Every legacy prototype question on the site, with its verdict.
     *
     * One row per question bank entry rather than per version: deleting the
     * question means deleting every version of it, and a table listing six
     * versions of one dead prototype question six times answers nothing.
     *
     * @return array rows, each an object with name, prototypetype, context and
     *      category names, the question ids to delete, how many versions that
     *      is, whether it was converted, how many questions still need it by
     *      name, and whether it may go.
     */
    public static function analyse(): array {
        global $DB;

        $rows = $DB->get_records_sql("
            SELECT q.id AS questionid,
                   qbe.id AS bankentryid,
                   qv.version,
                   qco.prototypetype,
                   qco.coderunnertype,
                   q.name AS questionname,
                   qc.contextid,
                   qc.name AS categoryname
              FROM {question_coderunner_options} qco
              JOIN {question} q ON qco.questionid = q.id
              JOIN {question_versions} qv ON qv.questionid = q.id
              JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
             WHERE qco.prototypetype <> 0
          ORDER BY qc.contextid, qco.coderunnertype, qv.version DESC");

        $converted = self::manager_prototypes();
        $needed = self::needed_by_name();

        $entries = [];
        foreach ($rows as $row) {
            $key = $row->bankentryid;
            if (!isset($entries[$key])) {
                $scope = self::scope_of($row->contextid);
                $isconverted = $scope !== null && isset($converted[$scope . '/' . $row->coderunnertype]);
                $entries[$key] = (object) [
                    'bankentryid' => (int) $key,
                    'name' => $row->coderunnertype,
                    'prototypetype' => (int) $row->prototypetype,
                    'questionname' => $row->questionname,
                    'contextid' => (int) $row->contextid,
                    'categoryname' => $row->categoryname,
                    'scope' => $scope,
                    'questionids' => [],
                    'converted' => $isconverted,
                    'neededby' => $needed[$row->contextid . '/' . $row->coderunnertype] ?? 0,
                ];
            }
            $entries[$key]->questionids[] = (int) $row->questionid;
        }

        foreach ($entries as $entry) {
            $entry->versions = count($entry->questionids);
            $entry->deletable = $entry->converted && $entry->neededby === 0;
        }

        return array_values($entries);
    }

    /**
     * Delete the ones that may go, and say what became of them.
     *
     * Through `question_delete_question()`, which is what makes this safe to
     * point at a question bank: it refuses to delete a question an activity
     * still uses and hides that version instead. A prototype question is never
     * attempted, so that should not arise -- but a prototype question dragged
     * into a quiz by mistake is exactly the kind of thing a real site has, and
     * the outcome is then *hidden* rather than gone, which is reported rather
     * than counted as a deletion.
     *
     * The analysis is redone here rather than taken from the caller: the page
     * that shows it and the button that acts on it are two requests, and a
     * question bank can change between them.
     *
     * @return array{deleted: int, hidden: int, entries: int} how many question
     *      versions went, how many core hid instead, and how many prototype
     *      questions that came to.
     */
    public static function delete_deletable(): array {
        global $CFG, $DB;

        require_once($CFG->libdir . '/questionlib.php');

        $done = ['deleted' => 0, 'hidden' => 0, 'entries' => 0];
        foreach (self::analyse() as $entry) {
            if (!$entry->deletable) {
                continue;
            }
            $done['entries']++;
            foreach ($entry->questionids as $questionid) {
                question_delete_question($questionid);
                // Gone, or hidden because something still uses it. Asked of
                // the database rather than assumed, since only core knows
                // which it chose.
                if ($DB->record_exists('question', ['id' => $questionid])) {
                    $done['hidden']++;
                } else {
                    $done['deleted']++;
                }
            }
        }

        return $done;
    }

    /**
     * Whether there is anything at all for this tool to do.
     *
     * @param array $rows as {@see analyse()} returns.
     * @return bool true if any row may be deleted.
     */
    public static function has_deletable(array $rows): bool {
        foreach ($rows as $row) {
            if ($row->deletable) {
                return true;
            }
        }

        return false;
    }

    /**
     * The manager's prototypes, keyed by scope and name.
     *
     * The same key the snapshot grouped by, so that *converted* here means
     * what *created* meant there.
     *
     * @return array "courseid/name" => true.
     */
    private static function manager_prototypes(): array {
        $keyed = [];
        foreach ((new prototype_repository())->all_prototypes() as $prototype) {
            $keyed[$prototype->courseid . '/' . $prototype->name] = true;
        }

        return $keyed;
    }

    /**
     * How many unconverted questions would still look for each prototype.
     *
     * Keyed by the *prototype question's* context and name, which is what the
     * caller has: for every question with no prototype id, the contexts it
     * would search are expanded and its type name counted against each. So a
     * prototype question is held back exactly when some question that cannot
     * yet resolve would have found it there.
     *
     * @return array "contextid/name" => count of questions.
     */
    private static function needed_by_name(): array {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/question/type/coderunner/questiontype.php');

        $unconverted = $DB->get_records_sql("
            SELECT q.id,
                   qco.coderunnertype,
                   qc.contextid
              FROM {question_coderunner_options} qco
              JOIN {question} q ON qco.questionid = q.id
              JOIN {question_versions} qv ON qv.questionid = q.id
              JOIN {question_bank_entries} qbe ON qbe.id = qv.questionbankentryid
              JOIN {question_categories} qc ON qc.id = qbe.questioncategoryid
             WHERE qco.prototypetype = 0
               AND qco.prototypeid IS NULL");

        $searched = [];
        $counts = [];
        foreach ($unconverted as $question) {
            if (!isset($searched[$question->contextid])) {
                $context = \context::instance_by_id($question->contextid, IGNORE_MISSING);
                $searched[$question->contextid] = $context
                    ? \qtype_coderunner::prototype_contexts($context)
                    : [];
            }
            foreach ($searched[$question->contextid] as $contextid) {
                $key = $contextid . '/' . $question->coderunnertype;
                $counts[$key] = ($counts[$key] ?? 0) + 1;
            }
        }

        return $counts;
    }

    /**
     * The course a bank context belongs to, as the snapshot decided it.
     *
     * @param int $contextid the question category's context.
     * @return int|null the course id, or null for a context outside any course.
     */
    private static function scope_of(int $contextid): ?int {
        $context = \context::instance_by_id($contextid, IGNORE_MISSING);
        if (!$context) {
            return null;
        }
        $coursecontext = $context->get_course_context(false);

        return $coursecontext ? (int) $coursecontext->instanceid : null;
    }
}
