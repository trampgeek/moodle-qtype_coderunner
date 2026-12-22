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
 * Capability definitions for the qtype_coderunner plugin.
 *
 * @package   qtype_coderunner
 * @category  access
 * @copyright 2022 Richard Lobb, University of Canterbury
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [
    // When reviewing questions, whether the hidden testcases are shown. Intended for teacher-like roles.
    'qtype/coderunner:viewhiddentestcases' => [
        'riskbitmask' => 0,
        'captype' => 'read',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes' => [
            'teacher' => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager' => CAP_ALLOW,
        ],
        'clonepermissionsfrom' => 'moodle/grade:viewhidden',
    ],

    // Who can access the CodeRunner management dashboard.
    //
    // Write, with the same risks as moodle/question:editall, because that is
    // what it actually permits: creating, editing, re-parenting and deleting
    // prototypes, and moving questions between them in bulk. A prototype's
    // template is Twig that runs against every question built on it, so the
    // exposure is at least that of editing the questions one by one. The name
    // says "dashboard", which is how this came to be declared read-only.
    'qtype/coderunner:management' => [
        'riskbitmask' => RISK_SPAM | RISK_XSS,
        'captype'     => 'write',
        'contextlevel' => CONTEXT_COURSE,
        'archetypes'  => [
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ],
    ],

    // Who can use the sandbox web service (and therefore use the ace_inline filter).
    'qtype/coderunner:sandboxwsaccess' => [
        'riskbitmask'  => 0, // No standard risks apply. Only potential DoS.
        'captype'      => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes'   => [
            'student'        => CAP_ALLOW,
            'teacher'        => CAP_ALLOW,
            'editingteacher' => CAP_ALLOW,
            'manager'        => CAP_ALLOW,
        ],
    ],
];
