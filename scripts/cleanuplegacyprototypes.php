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
 * Remove the CodeRunner 5 prototype questions a migrated site no longer needs.
 *
 * The page is its own dry run: the table of what would go is the page, and
 * nothing is deleted until the button under it is pressed. Which rows may go,
 * and why the others may not, is {@see legacy_prototype_cleanup}'s.
 *
 * @package   qtype_coderunner
 * @copyright 2026 Richard Lobb, The University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace qtype_coderunner;

use core_php_time_limit;
use html_table;
use html_writer;
use moodle_url;
use qtype_coderunner\v6\legacy_prototype_cleanup;

define('NO_OUTPUT_BUFFERING', true);

require_once(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/questionlib.php');

// Site administrators only. These questions are spread across every course's
// bank, so cleaning them up is an installation-wide act, and the management
// capability is declared at course level -- which governs where it can be
// overridden rather than what it may reach.
require_login();
$context = \context_system::instance();
require_capability('qtype/coderunner:management', $context);
if (!is_siteadmin()) {
    throw new \moodle_exception('nopermissions', 'error', '', 'clean up legacy prototype questions');
}

$confirm = optional_param('confirm', 0, PARAM_BOOL);

$url = new moodle_url('/question/type/coderunner/scripts/cleanuplegacyprototypes.php');
$managementurl = new moodle_url('/question/type/coderunner/management.php');

$PAGE->set_url($url);
$PAGE->set_context($context);
$PAGE->set_title(get_string('cleanuplegacy_title', 'qtype_coderunner'));
$PAGE->set_heading(get_string('cleanuplegacy_title', 'qtype_coderunner'));
$PAGE->navbar->add(get_string('cleanuplegacy_title', 'qtype_coderunner'));

if ($confirm) {
    require_sesskey();
    // A site with hundreds of them deletes hundreds of questions, each with
    // its own files and tags.
    core_php_time_limit::raise(600);

    $done = legacy_prototype_cleanup::delete_deletable();

    redirect(
        $url,
        $done['hidden'] > 0
            ? get_string('cleanuplegacy_donehidden', 'qtype_coderunner', (object) $done)
            : get_string('cleanuplegacy_done', 'qtype_coderunner', (object) $done),
        null,
        \core\output\notification::NOTIFY_SUCCESS
    );
}

$rows = legacy_prototype_cleanup::analyse();

echo $OUTPUT->header();
echo html_writer::tag('p', get_string('cleanuplegacy_intro', 'qtype_coderunner'));

if (!$rows) {
    echo $OUTPUT->notification(get_string('cleanuplegacy_none', 'qtype_coderunner'), 'notifysuccess');
    echo $OUTPUT->single_button($managementurl, get_string('back'), 'get');
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->attributes['class'] = 'table table-sm table-striped';
$table->head = [
    get_string('cleanuplegacy_type', 'qtype_coderunner'),
    get_string('cleanuplegacy_kind', 'qtype_coderunner'),
    get_string('cleanuplegacy_where', 'qtype_coderunner'),
    get_string('cleanuplegacy_versions', 'qtype_coderunner'),
    get_string('cleanuplegacy_verdict', 'qtype_coderunner'),
];

$deletable = 0;
$versions = 0;
foreach ($rows as $row) {
    if ($row->deletable) {
        $deletable++;
        $versions += $row->versions;
        $verdict = html_writer::tag('span', get_string('cleanuplegacy_willgo', 'qtype_coderunner'), [
            'class' => 'badge bg-success',
        ]);
    } else if (!$row->converted) {
        // Held back because this question is the only copy of its definition.
        $verdict = html_writer::tag('span', get_string('cleanuplegacy_unconverted', 'qtype_coderunner'), [
            'class' => 'badge bg-warning text-dark',
        ]);
    } else {
        $verdict = html_writer::tag('span', get_string(
            'cleanuplegacy_stillneeded',
            'qtype_coderunner',
            $row->neededby
        ), ['class' => 'badge bg-warning text-dark']);
    }

    $course = $row->scope
        ? format_string($DB->get_field('course', 'shortname', ['id' => $row->scope]))
        : get_string('cleanuplegacy_nocourse', 'qtype_coderunner');

    $table->data[] = [
        s($row->name),
        get_string(
            $row->prototypetype == legacy_prototype_cleanup::TYPE_BUILTIN
                ? 'cleanuplegacy_kindbuiltin'
                : 'cleanuplegacy_kinduser',
            'qtype_coderunner'
        ),
        s($course) . ' · ' . s($row->categoryname),
        $row->versions,
        $verdict,
    ];
}
echo html_writer::table($table);

if (!legacy_prototype_cleanup::has_deletable($rows)) {
    echo $OUTPUT->notification(get_string('cleanuplegacy_nonedeletable', 'qtype_coderunner'), 'notifymessage');
    echo $OUTPUT->single_button($managementurl, get_string('back'), 'get');
    echo $OUTPUT->footer();
    exit;
}

echo $OUTPUT->notification(
    get_string('cleanuplegacy_warning', 'qtype_coderunner', (object) [
        'prototypes' => $deletable,
        'versions' => $versions,
    ]),
    \core\output\notification::NOTIFY_WARNING
);

echo html_writer::div(
    $OUTPUT->single_button(
        new moodle_url($url, ['confirm' => 1, 'sesskey' => sesskey()]),
        get_string('cleanuplegacy_button', 'qtype_coderunner')
    ) . $OUTPUT->single_button($managementurl, get_string('cancel'), 'get'),
    'd-flex gap-2'
);

echo $OUTPUT->footer();
