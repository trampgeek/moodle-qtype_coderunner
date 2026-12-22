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
 * Strings for component 'qtype_coderunner', language 'en', branch 'MOODLE_40_STABLE'
 *
 * @package   qtype_coderunner
 * @copyright Richard Lobb 2012-2023
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['aborted'] = 'Testing was aborted due to error.';
$string['ace_aria_label'] = 'Code editor - Enter your code here.';
$string['ace_gapfillerui_line_height_descr'] = 'The line spacing, in pixels, used by the editor; it also determines the height of the answer box, in conjunction with the box\'s "rows" setting. The default value is that used by the Ace editor normally, but a larger value, e.g. 22, can be used to give a less cramped appearance.';
$string['ace_gapfillerui_ui_source_descr'] = '"globalextra" to take the code to display from the globalextra field or "test0" to take it from the testcode field of the first test';
$string['ace_ui_notready'] = 'Ace editor not ready. Perhaps reload page?';
$string['aceui_auto_switch_light_dark_descr'] = 'Allow a browser or OS preference for dark themes to override a preset Ace light theme.';
$string['aceui_live_autocompletion_descr'] = 'Enable the Ace editor\'s live autocompletion mode.';
$string['aceui_font_size_descr'] = 'Ace editor font size.';
$string['aceui_import_from_scratchpad_descr'] = 'True to allow the Ace editor to receive the JSON-format answer used by the scratchpad UI and extract the answer code from it. Facilitates switching UIs. Leave true unless you want Ace to edit JSON objects with an "answer_code" key.';
$string['aceui_theme_descr'] = 'Ace editor theme. Default is the light theme "textmate". An alternative dark theme is "tomorrow_night". Light theme be overridden by user preferences - see auto_switch_dark.';
$string['addingcoderunner'] = 'Adding a new CodeRunner Question';
$string['allok'] = 'Passed all tests! ';
$string['allornone'] = 'Test code must be provided either for all testcases or for none.';
$string['allornothing'] = 'All-or-nothing grading';
$string['allornothing_help'] = '‘Yes’ to award marks only if every test case passes. ‘No’ to award the sum of the marks of the test cases that do pass, as a fraction of the total marks of all of them.

Per-test-case marks can be set only when this is ‘No’. With ‘Yes’ every test counts alike, since all need to be correct for the question to earn marks.

Set it to ‘No’ if the Grader is a template grader that awards part marks to a test case.';
$string['allowattachments'] = 'Allow attachments';
$string['allowattachments_help'] = 'Whether to allow students to add attachments to their submissions and, if so, how many. Attachments are copied into the runtime working directory and a comma-separated list of the names of the attachments is provided  to the template in the Twig variable {{ ATTACHMENTS }}. Warning: allowing attachments could have performance or disk-space implications for the Moodle and Jobe servers with large classes and/or large attachments. The Moodle server, and Jobe servers prior to February 2019, store all attachments indefinitely.';
$string['allowedfilenamesregex'] = 'Allowed file names (regular expression)';
$string['allowmultiplestdins'] = 'Allow multiple stdins';
$string['allowmultiplestdins_help'] = 'True to pass all testcases to the Twig TESTCASES variable when using a combinator grader even when one or more of the test cases has a non-empty stdin. Normally each test is run separately in that case. Useful only when using a combinator template grader that can run each test with its own stdin separately.';
$string['answer'] = 'Sample answer';
$string['answerprompt'] = 'Answer:';
$string['answer_help'] = 'A sample answer can be entered here and used for checking by the question author and optionally shown to students during review. It is also used by the bulk tester script. The correctness of a non-empty answer is checked when saving unless \'Validate on save\' is unchecked';
$string['answerunchanged'] = 'You must complete or edit the preloaded answer.';
$string['answerrequired'] = 'Please provide a non-empty answer';
$string['answertooshort'] = 'Answer too short. Must be at least {$a} characters.';
$string['atleastonetest'] = 'You must provide at least one test case for this question.';
$string['ace-language'] = 'Ace language';
$string['ace-language_help'] = 'The language used by the Ace UI plugin for syntax colouring. Defaults to the same as the sandbox language but can be set to a different value when the student is writing code in one language but the template that runs it is written in a different language (the sandbox language).

A question that students may answer in more than one language is made by setting *Ace language* to a comma-separated list of languages, for example "C,C++,Java\*,Python3". Students are then given a drop-down menu to select the language their answer is written in. If exactly one of the languages has an asterisk (\'\*\') appended, that language is the default and is the initial state of the menu; with no default the menu starts empty and the student must choose. Such a question needs a template that uses the {{ANSWER\_LANGUAGE}} template variable to control how to execute the student code — see the built-in sample multilanguage question type. The {{ANSWER\_LANGUAGE}} variable is defined <i>only</i> for multilanguage questions.

If the author supplies a sample answer to a multilanguage question, it must be written in the default language, if there is one, or in the first of the allowed languages otherwise.';
$string['advanced_customisation'] = 'Advanced customisation';
$string['answer'] = 'Answer';
$string['answerboxlines'] = 'Student answer rows';
$string['answerboxlines_help'] = 'The number of rows to allow for the student\'s answer box. This sets the minimum height of the *Student answer UI* element — the Ace editor, for instance — that occupies it. The width fits the window. If the answer overflows the box vertically or horizontally, scrollbars appear.';
$string['answerpreload'] = 'Answer box preload';
$string['answerpreload_help'] = 'Text supplied here will be preloaded into the student\'s answer box.';
$string['asolutionis'] = 'Show/hide question author\'s solution:';
$string['attachmentoptions'] = 'Attachment options';

$string['attachmentsoptional'] = 'Attachments are optional';
$string['attachmentsrequired'] = 'Require attachments';
$string['attachmentsrequired_help'] = 'This option specifies the minimum number of attachments required for a response to be graded.';

$string['autotagbycategorytitle'] = 'CodeRunner autotag by category';
$string['autotagbycategoryindextitle'] = 'CodeRunner question autotagger';

$string['badacelangstring'] = 'Bad Ace-language string';
$string['badcputime'] = 'CPU time limit must be left blank or must be an integer greater than zero';
$string['bad_dotdotdot'] = 'Misuse of \'...\'. Must be at end, after two increasing numeric penalties';
$string['bademptyprecheck'] = 'Precheck failed with the following unexpected output.';
$string['bad_empty_splitter'] = 'Test splitter cannot be empty when using a combinator template';
$string['badfilenamesregex'] = 'Invalid regular expression';
$string['badfiles'] = 'Disallowed file name(s): {$a}';
$string['badjsonfunc'] = 'Unknown JSON embedded func ({$a->func})';
$string['badjson'] = 'Bad JSON output from combinator grader. Output was: {$a->output}';
$string['badmemlimit'] = 'Memory limit must either be left blank or must be a non-negative integer';
$string['bad_new_prototype_name'] = 'Illegal name for new prototype: already in use';
$string['badpenalties'] = 'Penalty regime must be a comma separated list of numbers in the range [0, 100]';
$string['badquestion'] = 'Error in question';
$string['badrandomintarg'] = 'Bad argument to JSON @randomint function';
$string['badrandompickarg'] = 'Bad argument to JSON @randompic function';
$string['badresultstable'] = 'Bad test results table. Should be a list of lists.';
$string['badsandboxparams'] = '\'Other\' field (sandbox params) must be either blank or a valid JSON record';
$string['badtemplateparams'] = 'Template parameters must evaluate to blank or a valid JSON record. Got: <pre class="templateparamserror">{$a}</pre>';
$string['baduiparams'] = 'UI parameters must be blank or a valid JSON record.';
$string['brokencombinator'] = 'Expected {$a->numtests} test results, got {$a->numresults}. Perhaps excessive output or error in question?';
$string['brokentemplategrader'] = 'Bad output from grader: {$a->output}. Your program execution may have aborted (e.g. a timeout or memory limit exceeded).';
$string['browsequestions'] = 'Browse questions';
$string['bulkquestiontester'] = 'The <a href="{$a->link}">bulk tester script</a> tests that the sample answers for all questions in the current context are marked right. Useful only once some questions with sample answers have been added; the initial install has none.';
$string['bulktestallincontext'] = 'Test all';
$string['bulktestcontinuefromhere'] = 'Run again or resume, starting from here';
$string['bulktestindextitle'] = 'CodeRunner bulk testing';
$string['bulktestrun'] = 'Run all the question tests for all the questions in the system (slow, admin only)';
$string['bulktesttitle'] = 'Testing questions in {$a}';
$string['bulktestalltitle'] = 'Testing ALL questions in site.';

$string['cannotrunprototype'] = 'This is a prototype and cannot be run. If you wish to use this prototype, create a new question and set this question type.';
$string['coderunnercategories'] = 'Categories with CodeRunner questions';
$string['coderunnercontexts'] = 'Contexts with CodeRunner questions';
$string['coderunner'] = 'Program Code';

$string['coderunner_install_testsuite_title'] = 'A test suite for CodeRunner sample answers';
$string['coderunner_install_testsuite_title_desc'] = 'The <a href="{$a->link}">sample-answer-test script</a> verifies that the questions with sample answers are performing correctly.';
$string['coderunner_install_testsuite_intro'] = 'This page allows you to test that the CodeRunner questions with sample answers are functioning correctly.';
$string['coderunner_install_testsuite_failures'] = 'Tests that failed';
$string['coderunner_install_testsuite_noanswer'] = 'Questions without sample answers';

$string['coderunner:sandboxwsaccess'] = 'Allow access to the Jobe sandbox via web services';
$string['coderunner:viewhiddentestcases'] = 'See hidden testcases when reviewing questions';
$string['coderunner_help'] = 'In response to a question, which is a specification for a program fragment, function or whole program, the respondent enters source code in a specified computer language that satisfies the specification.';
$string['coderunner_link'] = 'question/type/coderunner';
$string['coderunnersettings'] = 'CodeRunner settings';
$string['coderunnersummary'] = 'Answer is program code that is executed in the context of a set of test cases to determine its correctness.';
$string['coderunnertype'] = 'Question type';
$string['coderunnertype_help'] = 'Select the programming language and question type. Once a type has been selected, details can be seen in the Question type details panel below.

Where a second menu is offered, it chooses whose prototypes the question type menu lists: this course and the site prototypes, or another course. Only courses in which you may manage CodeRunner questions, and which have prototypes of their own, are listed.

Building a question on another course\'s prototype ties the two together: the question follows later changes to that prototype, and the prototype cannot be deleted while the question uses it.';
$string['coderunnerwssettings'] = 'Sandbox web-service settings';
$string['columncontrols'] = 'Result table';
$string['columncontrols_help'] = 'The checkboxes select which columns of the results table should be displayed to the student after submission';

$string['confirmreset'] = 'Discard all your work on this question and reset answer box to original preloaded value?';
$string['corruptuiparams'] = 'The UI parameters for this question or its prototype are broken. Proceed with caution.';
$string['cputime'] = 'TimeLimit (secs)';
$string['cputime_help'] = 'The maximum CPU time in seconds that any one sandbox run of this question may use. Leave it blank for the sandbox\'s own default, typically 5 seconds. A resource-hungry program may need more; a tighter value makes a student\'s runaway loop fail sooner.';
$string['customisationcontrols'] = 'Customisation';
$string['customise'] = 'Customise';
$string['customisation'] = 'Customisation';

$string['datafiles'] = 'Support files';
$string['datafiles_help'] = 'Any files uploaded here will be added to the working directory when the expanded template program is executed. This allows large data or support files to be conveniently added.';
$string['default_penalty_regime'] = 'Default penalty regime';
$string['default_penalty_regime_desc'] = 'The default penalty regime to apply to new questions, consisting of a comma separated list of penalty percentages, optionally ending in ", ..." to signify an on-going arithmetic progression.';

$string['display'] = 'Display';
$string['downloadquizattempts'] = 'Download quiz attempts';
$string['downloadquizattemptshelp'] = 'Click the appropriate course and/or download button
        for the course and quiz you wish to download. Numbers in parentheses
        after courses are the number of quizzes in the course with at least
        one submission. The numbers in parentheses after the quiz name
        are the numbers of submissions.';
$string['duplicateprototype'] = 'This question was defined to be of type \'{$a->crtype}\' but the prototype is non-unique in the following questions: {$a->outputstring} Please remove all but one instance, or select another question type.';
$string['editingcoderunner'] = 'Editing a CodeRunner Question';
$string['empty_new_prototype_name'] = 'New question type name cannot be empty';
$string['emptypenaltyregime'] = 'Penalty regime must be defined (since version 3.1)';
$string['emptysandboxlanguage'] = 'Sandbox language cannot be empty when creating a prototype.';
$string['enable'] = 'Enable';
$string['enablecombinator'] = 'Enable combinator';
$string['enable_diff_check'] = 'Enable \'Show differences\' button';
$string['enable_diff_check_desc'] = 'Present students with a \'Show differences\' button if their answer is wrong and an exact-match validator is being used';
$string['enable_sandbox_desc'] = 'Permit use of the specified sandbox for running student submissions';
$string['enter_to_submit'] = 'Press Enter to submit...';
$string['equalitygrader'] = 'Exact match';
$string['error_loading_prototype'] = 'Error loading prototype. Network problems or server down, perhaps?';
$string['error_loading_ui_descr'] = 'Error loading UI description. Network problems or server down, perhaps?';
$string['erroroninit'] = '**** ERROR WHEN INITIALISING QUESTION ****<br>{$a->error}<br>';
$string['errorstring-ok'] = 'OK';
$string['errorstring-autherror'] = 'Unauthorised to use sandbox';
$string['errorstring-blocked-url'] = 'The URL is blocked. Check the Jobe URL and Moodle\'s HTTP security settings.';
$string['errorstring-duplicate-name'] = 'Rename class name; this name conflicts with support files for this question.';
$string['errorstring-jobe400'] = 'Error from Jobe sandbox server: ';
$string['errorstring-jobe-failed'] = 'Jobe server request failed. ';
$string['errorstring-overload'] = 'Job could not be run due to server overload. Perhaps try again shortly?';
$string['errorstring-pastenotfound'] = 'Requesting status of non-existent job';
$string['errorstring-wronglangid'] = 'Non-existent language requested';
$string['errorstring-accessdenied'] = 'Access to sandbox denied';
$string['errorstring-submissionlimitexceeded'] = 'Sandbox submission limit reached';
$string['errorstring-submissionfailed'] = 'Submission to sandbox failed';
$string['errorstring-unknown'] = 'Unexpected error while executing your code. The sandbox server may be down or overloaded. Perhaps try again shortly?';

// Webservice errors for output display area.
$string['error_access_denied'] = 'Sandbox server access denied';
$string['error_excessive_output'] = 'Excessive output';
$string['error_json_params'] = 'Params set are not in correct JSON format';
$string['error_jobe_unknown'] = 'Unknown error from Jobe server';
$string['error_memory_limit'] = 'Memory limit exceeded';
$string['error_sandbox_server_overload'] = 'Jobe server overload';
$string['error_submission_limit_reached'] = 'Jobe sandbox submission limit reached';
$string['error_timeout'] = 'Time limit exceeded';
$string['error_unknown_language'] = 'Unknown language requested';
$string['error_unknown_runtime'] = 'Unknown runtime error';

$string['event_sandboxwebserviceexec'] = 'CR sandbox exec';
$string['event_sandboxwebserviceexec_desc'] = 'A job was executed via the CodeRunner sandbox web service.';

$string['exit_fullscreen'] = 'Exit full screen';
$string['expand'] = 'Expand';
$string['expandtitle'] = 'Show question categories';
$string['expected'] = 'Expected output';
$string['expectedcolhdr'] = 'Expected';
$string['expected_help'] = 'The expected output from the test. Seen by the template as {{TEST.expected}}.';
$string['exportthisquestion'] = 'Export this question';
$string['exportthisquestion_help'] = 'This will create a Moodle XML export file containing just this one question. One example of when this is useful if you think this question demonstrates a bug in CodeRunner that you would like to report to the developers.';
$string['extra'] = 'Extra template data';
$string['extra_help'] = 'A sometimes-useful extra text field for use by the template, accessed as {{TEST.extra}}';
$string['extractcodefromjson'] = "Ace/Scratchpad compliant";
$string['extractcodefromjson_help'] = 'True to allow seamless switching of the UI plugin between Ace and the Scratchpad UI. Should always be True except in the rare situation that the text edited by Ace is JSON with an ‘answer_code’ key, which would otherwise be interpreted to mean the response came from the Scratchpad UI.';

$string['fail'] = 'Fail';
$string['fails'] = 'failures';
$string['failedhidden'] = 'Your code failed one or more hidden tests.';
$string['failedntests'] = 'Failed {$a->numerrors} test(s)';
$string['failedtesting'] = 'Failed testing.';
$string['feedback'] = 'Feedback';
$string['feedback_quiz'] = 'Set by quiz';
$string['feedback_show'] = 'Force show';
$string['feedback_hide'] = 'Force hide';
$string['feedback_help'] = 'Whether the student sees the results table after a submission.

* *Set by quiz* - the quiz\'s review options decide, specifically its ‘Specific feedback’ setting.
* *Force show* - always shown, whatever the quiz says.
* *Force hide* - never shown, whatever the quiz says.';
$string['fileheader'] = 'Support files';
$string['filenamesexplain'] = 'Description';
$string['filenamesexplain_help'] = 'A message shown to the student saying what file or files the question expects them to attach. Leave it empty to show the *Regular expression* itself instead (useful only to students who understand regular expressions).

With both this and the *Regular expression* empty, no check is made on attached file names beyond the restrictions that always apply.';
$string['filenamesregex'] = 'Regular expression';
$string['filenamesregex_help'] = 'A PHP (Perl) regular expression that the name of every file a student attaches must match. For example <code>.+\\\\.cpp</code> allows any C++ file, and <code>(?!Prog)\\\\.java</code> any Java file except <code>Prog.java</code>. Leave it empty to accept any name.

Whatever this says, a file name may contain only alphanumeric characters, underscore, hyphen and period, may not begin with a double underscore, and may not be the name of one of the question\'s support files.';
$string['filloutoneanswer'] = 'You must enter source code that satisfies the specification. The code you enter will be executed to determine its correctness and a grade awarded accordingly.';
$string['firstfailure'] = 'First failing test case: {$a}';
$string['forexample'] = 'For example';

$string['fullscreen'] = 'Full screen';
$string['gapfillerui_delimiters_descr'] = 'A 2-element array of the strings used to open and close the gap description';
$string['gapfillerui_ui_source_descr'] = '"globalextra" to take the HTML to display from the globalextra field or "test0" to take it from the testcode field of the first test';
$string['gapfillerui_sync_interval_secs_descr'] = 'The time interval in seconds between calls to sync the UI contents back to the question answer. 0 for no such auto-syncing.';

$string['giveup'] = 'Stop button';
$string['giveup_aftermaxmarks'] = 'Available once mark cannot be improved';
$string['giveup_always'] = 'Always available';
$string['giveup_help'] = 'Whether the student gets a *Stop and read final feedback* button, which ends their work on the question and shows the general feedback in place of further attempts.

* *Never available* - no such button.
* *Available once mark cannot be improved* - the button appears only when the penalty regime means a further submission could not raise the student\'s mark.
* *Always available* - the button is there from the first attempt.';
$string['giveup_never'] = 'Never available';

$string['globalextra'] = 'Global extra';
$string['globalextra_help'] = 'A field of text for general-purpose use by template authors, like the extra field of each test case, but global to all tests. Available to the template author as {{ QUESTION.globalextra }}.';
$string['graphhelp'] = '- Double click at a blank space to create a new node/state.
- Click on a link/node then press the Delete key to remove it (or function-delete on a Mac).
- Double click an existing node to "mark" it e.g. as an accept state for Finite State Machines
  (FSMs). Double click again to unmark it.
- Click and drag to move a node.
- Alt click (or Ctrl Alt click) and drag to move a (sub)graph.
- Shift click inside one node and drag to another to create a link.
- Shift click on a blank space, drag to a node to create a start link (FSMs only).
- Click and drag a link to alter its curve.
- Click on a link/node to edit its text.
- Click in link text and drag to move it.
- Typing _ followed by a digit makes that digit a subscript.
- Typing \\epsilon creates an epsilon character (and similarly for \\alpha, \\beta etc).
- Ctrl+z to undo and Ctrl+y or Ctrl+Shift+z to redo.';
$string['goodemptyprecheck'] = 'Passed';
$string['gotcolhdr'] = 'Got';
$string['grader'] = 'Grader';
$string['grader_help'] = 'How the output of a run is marked.

* *Exact match* - the output from each test case must equal the expected value exactly. Trailing white space is stripped from every line, and trailing blank lines are dropped, before the comparison.
* *Nearly exact match* - as above, but runs of spaces and tabs are collapsed to a single space, blank lines are dropped and both strings are lower-cased.
* *Regular expression* - the expected output is read as a regular expression, without PERL-style delimiters, and the test passes if a match is found anywhere in the output. For example, an expected value of <code>ab.*z</code> matches any output holding ‘ab’ with a ‘z’ somewhere after it. Begin and end the expression with <code>\\A</code> and <code>\\Z</code> to require it to match the whole output. Matching uses the MULTILINE and DOTALL options.
* *Template grader* - the template tests *and* grades the answer, and the program\'s only output is a JSON record giving the result. What that record must contain differs between a per-test template and a combinator, and is set out in <a href="https://trampgeek.github.io/moodle-qtype_coderunner/6.x/#grading-with-templates">the documentation</a>.

With a combinator template grader the Result columns field has no effect: the grading program formats the result table itself.';
$string['grading'] = 'Grading';
$string['graph_ui_invalidserialisation'] = 'GraphUI: invalid serialisation';
$string['graphui_isfsm_descr'] = 'True if the graph represents a Finite State Machine, in which case it can contain an incoming edge from nowhere (the start edge) and can have \'accept\' nodes';
$string['graphui_isdirected_descr'] = 'True if edges are directed';
$string['graphui_noderadius_descr'] = 'The radius of a node in pixels';
$string['graphui_fontsize_descr'] = 'The font size in points used for node and edge labels.';
$string['graphui_helpmenutext_descr'] = 'Text which if non-empty replaces the standard help menu text defined in the CodeRunner language strings';
$string['graphui_textoffset_descr'] = 'The offset in pixels of a link label from its link (deprecated - use dragging instead).';
$string['graphui_locknodepositions_descr'] = 'If true, prevents the user from moving nodes. Useful when the answer box is preloaded with a graph that the student has to annotate by changing node or edge labels or by adding/removing edges. Note, though that nodes can still be added and deleted. See locknodeset.';
$string['graphui_locknodeset_descr'] = 'If true, prevents the the user from adding or deleting nodes or toggling node types to/from acceptors.';
$string['graphui_locknodelabels_descr'] = 'If true, prevent the user from editing node labels. This will also prevent any new nodes having non-empty labels';
$string['graphui_lockedgepositions_descr'] = 'If true prevents the user from dragging edges to change their curvature. Possibly useful if the answer box is preloaded with a graph that the student has to annotate by changing node or edge labels or by adding/removing edges. Also ensures that edges added by a student are straight, e.g. to draw a polygon on a set of given points. Note, though that edges can still be added and deleted. See lockedgeset.';
$string['graphui_lockedgeset_descr'] = 'If true prevents the user from adding or deleting edges.';
$string['graphui_lockedgelabels_descr'] = 'True to prevent the user from editing edge labels. This also prevents any new edges from having labels.';
$string['hidden'] = 'Hidden';
$string['hidecheck'] = 'Hide check';
$string['hidecheck_help'] = '‘Yes’ to take the Check button away, leaving the student no way to submit the question for grading from within the question itself; their answer is saved and graded when the attempt is submitted. This is for Deferred feedback and similar quiz behaviours, where grading on demand is not wanted.

Hiding Check while Precheck is enabled leaves the student a Precheck button and nothing else; the question author can use this to provide students with a limited sanity check on their answer during tests and exams.';
$string['hidedetails'] = 'Hide details';
$string['hidedifferences'] = 'Hide differences';
$string['HIDE'] = 'Hide';
$string['HIDE_IF_FAIL'] = 'Hide if fail';
$string['HIDE_IF_SUCCEED'] = 'Hide if succeed';
$string['hiderestiffail'] = 'Hide rest if fail';
$string['hoisttemplateparams'] = 'Hoist template parameters';
$string['hoisttemplateparams_help'] = 'In early CodeRunner versions, the template parameters were provided to the Twig environment only via the
QUESTION variable, as an array QUESTION.parameters. If Hoist Template Parameters is true, however
(the normal case nowadays) each individual element of the QUESTION.parameters array is added to
the Twig environment, so you can refer to it as <code>{{ my_param }}</code> rather than <code>{{ QUESTION.parameters["my_param"] }}</code>.';
$string['howtogetmore'] = 'For more detailed information, save the question with \'Validate on save\' unchecked and test manually';
$string['htmlui_html_src_descr'] = "Sets the source for the HTML code. Must be either 'globalextra' or 'prototypeextra'.";
$string['htmlui_sync_interval_secs_descr'] = 'The time interval in seconds between calls to sync the UI contents back to the question answer. 0 for no such auto-syncing.';
$string['htmlui_enable_in_editor_descr'] = 'If true, use the UI to display the sample answer and answer preload within the question editing form, rather than the serialised version. Set this to false if using Twig in the HTML src field.';
$string['htmluiloadfail'] = 'The HTML UI plugin failed to initialise. Probably the JSON state string is invalid.';

$string['illegaluiparamname'] = 'The following are not valid parameters for the {$a->uiname} UI: ';
$string['iscombinatortemplate'] = 'Is combinator';
$string['ideone_user'] = 'Ideone server user';
$string['ideone_user_desc'] = 'The login name to use when connecting to the deprecated Ideone server (if the ideone sandbox is enabled)';
$string['ideone_pass'] = 'Ideone server password';
$string['ideone_pass_desc'] = 'The password to use when connecting to the deprecated Ideone server (if the ideone sandbox is enabled)';
$string['illegalformat'] = 'Illegal format ({$a->format}) in columnformats';
$string['importedprototypecommit'] = 'Created by a question import.';
$string['importmissingprototype'] = 'This question uses the CodeRunner question type "{$a}", which this site does not have and the file does not define. Import the question type first, or ask for an export that includes it.';
$string['importedprototypeversion'] = 'Imported from a prototype file.';
$string['importprototypeforked'] = 'The CodeRunner question type "{$a->name}" in the file has the same identifier as "{$a->holder}", which is already on this site, and an identifier names one question type per site. The file\'s copy has therefore been added as a question type of its own, with a new identifier, so a later release of "{$a->holder}" will no longer update it.';
$string['importprototypebyname'] = 'The CodeRunner question type "{$a->name}" already on this site was used, matched by name: the file\'s copy has a different identifier ({$a->incoming}) from yours ({$a->local}), which is usual where each site set the type up for itself. The imported questions now use your copy. If the two are not really the same question type, rename one of them and import again.';
$string['importprototypediffers'] = 'The CodeRunner question type "{$a->name}" already on this site was used, not the one in the file: version {$a->localversion} here, version {$a->fileversion} in the file, and their settings differ. Version order says nothing about whether a question will run, since that depends on your sandbox, so run the bulk tester on the imported questions to find out.';
$string['importprototypeisstock'] = 'The file holds a prototype that matches {$a}, which is CodeRunner\'s own copy of a built-in question type and was kept when that built-in was split. Further edits or imports of the stock prototype are not allowed, because later CodeRunner releases go on updating it. Import the file into the prototype that inherits from it instead.';
$string['importprototypenoancestor'] = 'The CodeRunner question type "{$a->name}" in the file is derived from a question type (identifier {$a->parent}) that is neither in the file nor on this site. Import that one first: attaching "{$a->name}" elsewhere would change what every question beneath it resolves to.';
$string['legacyprototypeunmergeableparams'] = 'This question type cannot be exported for CodeRunner 5. More than one level of its chain sets template parameters, so they have to be combined into the one set a CodeRunner 5 question type holds -- but "{$a->source}" writes its parameters in {$a->lang}, which has to be evaluated before it is JSON, and an export cannot evaluate it. Combining is only possible where every level\'s parameters are already JSON, with the language set to None. Move the parameters to a single level, or make them all plain JSON.';
$string['legacyprototypename'] = 'PROTOTYPE_{$a}';
$string['inputcolhdr'] = 'Input';
$string['insufficientattachments'] = 'Not enough attachments, {$a} required.';
$string['is_prototype'] = 'Use as prototype';

$string['jobe_apikey'] = 'Jobe API-key';
$string['jobe_apikey_desc'] = 'The API key to be included in all REST requests to the Jobe server (if required). Max 40 chars. Leave blank to omit the API Key from requests';
$string['jobe_host'] = 'Jobe server';
$string['jobe_host_desc'] = 'The host name of the Jobe server plus the port number if other than port 80, e.g. jobe.somewhere.edu:4010. The URL for the Jobe request is obtained by default by prefixing this string with http:// and appending /jobe/index.php/restapi/<REST_METHOD>. You may either specify the https:// protocol in front of the host name (e.g. https://jobe.somewhere.edu) if the Jobe server is set behind a reverse proxy which act as an SSL termination. Multiple jobe servers, separated by a semicolon, are possible for handling higher loads: one is chosen at random.';
$string['jobe_host_ws'] = 'Forced Jobe server for web services';
$string['jobe_host_ws_desc'] = 'Only used when "Web-service Jobe server mode" (above) is set to Forced. One or more
    Jobe servers, separated by a semicolon (one is chosen at random for each request), that will always be used for
    every sandbox web-service call, regardless of what any caller requests.';
$string['jobe_warning_html'] = "<p style='background-color:yellow'>Run using the University of Canterbury's Jobe server. This is for initial testing only. Please set up your own Jobe server as soon as possible. See <a href='https://github.com/trampgeek/moodle-qtype_coderunner/blob/master/Readme.md#sandbox-configuration' target='_blank'>here</a>.</p>";
$string['jobe_canterbury_html'] = "<p style='color:gray; font-style:italic; font-size:smaller'>Run on the University of Canterbury's Jobe server.</p>";

$string['language'] = 'Sandbox language';
$string['language_help'] = 'The computer language in which the question\'s template code is written, and hence the language of the program that Jobe compiles or interprets on each run. It comes from the question type\'s prototype and should seldom need changing on a question; tweak it at your peril.

It is not necessarily the language the student writes in. Where a template written in one language runs student code written in another — a Python template that preprocesses a student\'s C program and then runs it in a subprocess, say — this is the template\'s language, and *Ace language* is the student\'s.';
$string['languageselectlabel'] = 'Language';
$string['legacyuiparams'] = 'UI parameters can no longer be defined within the template parameters field. Please move the following to the UI parameters field instead: ';
$string['legacyuiparams2'] = 'UI parameters can no longer be defined within the template parameters field. Please move the following to the UI parameters field instead, removing the \'{$a->uiname}_\' prefix: ';
$string['listprototypeduplicates'] = 'Question ID: {$a->id} <ul><li>Name: {$a->name}</li><li>Category: {$a->category}</li></ul>';
$string['mark'] = 'Mark';
$string['marking'] = 'Mark allocation';
$string['maxfilesize'] = 'Max allowed file size (bytes)';
$string['maxfilesize_help'] = 'Select the maximum file upload size (bytes). Allowing large file uploads with large classes can impact performance and and disk space on both Moodle and Jobe servers.';
$string['memorylimit'] = 'MemLimit (MB)';
$string['memorylimit_help'] = 'The maximum memory in megabytes that any one sandbox run of this question may use, counting everything the run needs — libraries, interpreters, virtual machines and all. Leave it blank for the sandbox\'s own default, which depends on the language. Enter 0 for no limit at all.';
$string['coderunner:management'] = 'Access CodeRunner management dashboard';
$string['mgmt_navlink'] = 'CodeRunner management';
$string['mgmt_needs_courseid'] = 'This page must be accessed via the CodeRunner management link in your course navigation, not directly by URL. Please go to your course and use the link from there.';
$string['mgmt_cat_analytics_desc'] = 'Tools for analysing student engagement and quiz performance.';
$string['mgmt_cat_analytics_title'] = 'Analytics';
$string['mgmt_cat_dataexport_desc'] = 'Tools for exporting quiz attempt data for analysis and research.';
$string['mgmt_cat_dataexport_title'] = 'Data Export';
$string['mgmt_cat_maintenance_desc'] = 'Tools for maintaining question banks and database integrity.';
$string['mgmt_cat_maintenance_title'] = 'Maintenance';
$string['mgmt_cat_prototype_desc'] = 'Tools for managing and analyzing CodeRunner question prototypes.';
$string['mgmt_cat_prototype_title'] = 'Prototype Management';
$string['mgmt_cat_testing_desc'] = 'Tools for testing questions and browsing question banks.';
$string['mgmt_cat_testing_title'] = 'Testing & Validation';
$string['mgmt_intro'] = 'Central access point for CodeRunner administration and management tools. Select a category below to access the tools you need.';
$string['mgmt_open_tool'] = 'Open Tool →';
$string['mgmt_page_heading'] = 'CodeRunner Management Dashboard';
$string['mgmt_page_title'] = 'CodeRunner Management';
$string['mgmt_tool_analytics_studenttime_desc'] = 'Estimate time-on-server for each student in a course, based on Moodle log events. Student is assumed to be inactive when the inter-hit time exceeds the given idle-gap threshold. Filter by activity, group, and date range. ';
$string['mgmt_tool_analytics_studenttime_title'] = 'Student time-on-server';
$string['mgmt_tool_analytics_quiztrajectory_desc'] = 'Visualise student score on a selected quiz over time. Meaningful only for Adaptive behaviour quizzes. Vertical dotted lines show when the student took a break of longer than the given idle-gap threshold.';
$string['mgmt_tool_analytics_quiztrajectory_title'] = 'Quiz Score Trajectory';
$string['mgmt_tool_bulktester_desc'] = 'Test multiple CodeRunner questions in bulk to verify they work correctly. Run all tests for selected subsets of questions and see detailed results.';
$string['mgmt_tool_bulktester_title'] = 'Bulk Tester';
$string['mgmt_tool_cachepurge_desc'] = 'Clear the CodeRunner job runs cache for selected courses or contexts. Reduces disk space usage. Required after updates to Jobe servers that might alter run results.';
$string['mgmt_tool_cachepurge_title'] = 'Runs-cache Purge';
$string['mgmt_tool_deleteold_desc'] = 'Clean up bloated question banks by deleting old question versions, keeping only the most recent version of each question (plus any others explicitly in use by quizzes). Works for all question types. Administrator use only.';
$string['mgmt_tool_deleteold_title'] = 'Delete Old Question Versions';
$string['mgmt_tool_downloadattempts_anon_desc'] = 'Export anonymized quiz attempt data for research purposes. Removes personally identifiable information for use in studies subject to ethics approval.';
$string['mgmt_tool_downloadattempts_anon_title'] = 'Download Quiz Attempts (Anonymized)';
$string['mgmt_tool_downloadattempts_desc'] = 'Export quiz attempt data for analysis. Download student submissions, code responses, and results in various formats for grading review and analysis.';
$string['mgmt_tool_downloadattempts_title'] = 'Download Quiz Attempts';
$string['mgmt_tool_prunehistory_desc'] = 'Trim prototype change histories back to their most recent versions, across every course. Each prototype keeps its published version and any unpublished draft whatever happens. Shows what it would remove before removing anything.';
$string['mgmt_tool_prunehistory_desc_course'] = 'Trim the change histories of the question types this course owns back to their most recent versions. Each type keeps its published version and any unpublished draft whatever happens, and site-wide types are not touched. Shows what it would remove before removing anything.';
$string['mgmt_tool_prunehistory_title'] = 'Prune Prototype History';
$string['cleanuplegacy_button'] = 'Delete these prototype questions';
$string['cleanuplegacy_done'] = 'Deleted {$a->entries} legacy prototype question(s), {$a->deleted} version(s) in all.';
$string['cleanuplegacy_donehidden'] = 'Deleted {$a->deleted} version(s) of {$a->entries} legacy prototype question(s). {$a->hidden} version(s) could not be deleted because a quiz or other activity still refers to them, and have been hidden instead.';
$string['cleanuplegacy_intro'] = 'The upgrade to CodeRunner 6 copied every prototype question into the prototype manager and left the questions themselves alone, so that the upgrade could be re-run if a fault turned up. Once you are satisfied it worked, this removes the ones that are no longer needed. Nothing is deleted until you press the button below, and a prototype question is only offered for deletion when the manager already holds its definition and no question still needs to find it by name.';
$string['cleanuplegacy_kind'] = 'Kind';
$string['cleanuplegacy_kindbuiltin'] = 'Built-in';
$string['cleanuplegacy_kinduser'] = 'Author\'s own';
$string['cleanuplegacy_nocourse'] = 'Outside any course';
$string['cleanuplegacy_none'] = 'This site has no CodeRunner 5 prototype questions left. There is nothing to clean up.';
$string['cleanuplegacy_nonedeletable'] = 'None of these can be deleted yet, for the reasons given above. An unconverted prototype question is copied into the manager by the next CodeRunner upgrade, after which it can be removed here.';
$string['cleanuplegacy_stillneeded'] = 'Needed by {$a} question(s)';
$string['cleanuplegacy_title'] = 'Clean up legacy prototype questions';
$string['cleanuplegacy_type'] = 'Question type';
$string['cleanuplegacy_unconverted'] = 'Not in the manager';
$string['cleanuplegacy_verdict'] = 'What will happen';
$string['cleanuplegacy_versions'] = 'Versions';
$string['cleanuplegacy_warning'] = 'This will permanently delete {$a->prototypes} prototype question(s), {$a->versions} version(s) in all. The prototypes themselves are in the prototype manager and are not touched. It cannot be undone, so take a backup first if you are at all unsure.';
$string['cleanuplegacy_where'] = 'Where';
$string['cleanuplegacy_willgo'] = 'Will be deleted';
$string['mgmt_tool_cleanuplegacy_desc'] = 'Remove the CodeRunner 5 prototype questions left behind by the upgrade to CodeRunner 6, once their definitions are safely in the prototype manager. Shows what it would remove before removing anything.';
$string['mgmt_tool_cleanuplegacy_title'] = 'Clean Up Legacy Prototypes';
$string['mgmt_tool_prototypehealth_desc'] = 'Check that every CodeRunner question in a course can find exactly one prototype. Lists questions whose prototype is missing or ambiguous, prototypes whose name clashes with a site prototype, and prototypes with a global extra field that has no effect.';
$string['mgmt_tool_prototypehealth_title'] = 'Prototype Health Report';
$string['mgmt_tool_prototypemanager_desc'] = 'Create and edit the prototypes that questions inherit their settings from, and see what depends on each one.';
$string['mgmt_tool_prototypemanager_title'] = 'Prototype manager';
$string['mgmt_tool_questionbrowser_desc'] = 'Browse and search through CodeRunner questions. View question text, answer, tags and quiz usage. Preview questions or edit them in the question bank. Useful for finding and reviewing questions.';
$string['mgmt_tool_questionbrowser_title'] = 'CodeRunner Question Browser';
$string['missinganswers'] = 'missing answers';
$string['missingorbadfraction'] = 'Bad or missing fraction in output from template grader. Output was: {$a->output}';
$string['missingoutput'] = 'You must supply the expected output from this test case.';
$string['missingprototype'] = 'This question was defined to be of type \'{$a->crtype}\' but the prototype does not exist, or is unavailable in this context. There are two ways out. Cancel, and create or install a question type called \'{$a->crtype}\' in the prototype manager: every question waiting for that name is then repaired automatically, this one included. Or, if the name recorded is simply wrong, choose below the question type this question should use and save.';
$string['missingprototypenosave'] = 'This question asks for the question type \'{$a->crtype}\', which does not exist here, and no replacement has been chosen. Saving now would record whichever type this form happens to show, which is not a choice you made. Choose the question type this question should use, or Cancel and (re)install \'{$a->crtype}\'.';
$string['missingprototypes'] = 'Missing prototypes';
$string['missingprototypewhenrunning'] = 'Broken question (missing or duplicate prototype \'{$a->crtype}\'). Cannot be run.';
$string['missinguiparams'] = 'The following UI parameters are required but not defined: ';
$string['multipledefaults'] = 'At most one language can be selected as default';
$string['multipleprototypes'] = 'Multiple prototypes found for \'{$a->crtype}\'';
$string['mustrequirefewer'] = 'You cannot require more attachments than you allow.';

$string['nearequalitygrader'] = 'Nearly exact match';
$string['nodetailsavailable'] = 'Select a question type to see detailed help.';
$string['nouiparameters'] = 'The {$a->uiname} UI does not take parameters.';
$string['noqtype'] = 'No question type selected';
$string['nolanguage'] = 'Please select language first';
$string['morehidden'] = 'Some hidden test cases failed, too.';
$string['noerrorsallowed'] = 'Your code must pass all tests to earn any marks. Try again.';
$string['nonnumericmark'] = 'Non-numeric mark';
$string['nosampleanswer'] = 'No sample answer';
$string['nooutput'] = '< No output! >';
$string['negativeorzeromark'] = 'Mark must be greater than zero';

$string['options'] = 'Options';
$string['ordering'] = 'Ordering';
$string['bulktestoverallresults'] = 'Overall results';
$string['overloadoninit'] = 'Sandbox server overload prevented question initialisation';

// Output Display Area Errors (Used in Scratchpad UI) for displaying code output. See outputdisplayarea.js.
$string['outputdisplayarea_invalid_mode'] = 'Invalid output display mode:';
$string['outputdisplayarea_invalid_json'] = 'Error parsing JSON. Output from wrapper:';
$string['outputdisplayarea_missing_json_fields'] = 'Output display JSON is missing required fields:';
$string['outputdisplayarea_missing_image_extension'] = 'Cannot display image, include file extension in filename:';

$string['passes'] = 'passes';
$string['penaltyregime'] = '(penalty regime: {$a} %)';
$string['penaltyregimelabel'] = 'Penalty regime';
$string['penaltyregimelabel_help'] = 'A comma-separated list of penalties, each a percentage, applied to successive submissions. They are absolute, not cumulative: the third number is the penalty on a third submission, not an amount added to the second.

As a special case the last entry may be ‘...’, meaning “carry the previous two penalties on as an arithmetic progression up to 100”. So <code>0,5,10,30,...</code> is the same as <code>0,5,10,30,50,70,90,100</code>. If a student submits more often than there are penalties, the last one applies to every further submission. Spaces may be used in place of commas.

Enter ‘0’ for no penalty on any submission. The regime is ignored altogether when the quiz runs with the ‘Adaptive (no penalties)’ behaviour.

The site default value is defined in the CodeRunner prototype manager’s ‘Site defaults’ prototype, and can be customised by a Moodle administrator.';
$string['pass'] = 'Pass';
$string['pluginname'] = 'CodeRunner';
$string['pluginnameadding'] = 'Adding a CodeRunner question';
$string['pluginnameediting'] = 'Editing a CodeRunner question';
$string['pluginnamesummary'] = 'CodeRunner: runs student-submitted code in a sandbox';
$string['pluginname_help'] = 'Use the \'Question type\' combo box to select the
computer language and question type that will be used to run the student\'s submission.
Specify the problem that the student must write code for, then define
a set of tests to be run on the student\'s submission';
$string['pluginname_link'] = 'question/type/coderunner';
$string['precheck'] = 'Precheck';
$string['precheck_disabled'] = 'Disabled';
$string['precheck_empty'] = 'Empty';
$string['precheck_examples'] = 'Examples';
$string['precheck_selected'] = 'Selected';
$string['precheck_all'] = 'All';
$string['precheck_help'] = 'Whether students get a Precheck button beside Check, giving them a penalty-free run against some of the question\'s test cases, and if so which cases that run uses. The template code can control how to behave when precheck is clicked via the Twig <code>IS_PRECHECK</code> variable, but the default behaviour of the built-in question types is as follows:

* *Disabled* - no Precheck button.
* *Empty* - checks with a single run of the per-test template with every test case field (testcode, stdin, expected and the rest) empty. Any output at all counts as a failure. For many question types, this behaves as a syntax check. But use with caution: a question type that produces output of its own, such as a write-a-program question, will fail a precheck it ought to pass.
* *Examples* - checks using only those test cases for which ‘Use as example’ is checked.
* *Selected* - checks using only the testcases selected by the author using an additional UI element present in each test case when this option is used.
* *All* - checks using every test case.';
$string['precheck_only'] = 'Precheck only';
$string['precheckingemptyset'] = 'Prechecking examples, but there aren\'t any!';
$string['precheckreload'] = 'Update the form for the chosen precheck setting';
$string['privacy:metadata'] = 'The CodeRunner question type plugin does not store any personal data.';
$string['prototypecontrols'] = 'Prototyping';
$string['prototypeexists'] = 'This is a prototype; cannot change question type.';
$string['prototypeextra'] = 'Prototype extra';
$string['prototypeextra_help'] = 'A field of text for general-purpose use by question type authors, like global extra, but part of the prototype state. Available to the template author as {{ QUESTION.prototypeextra }}.';

// The mark beside a field whose value really differs from what it would
// inherit, and the legend that explains it.
$string['fieldchanged'] = 'This setting is changed here';
$string['fieldchangedlegend'] = 'Marks a setting changed here. The rest are set here too, but hold the value they would inherit anyway.';

// The two JSON documents that merge with the documents above them rather than
// replacing them, which is why they are offered with no Inherit control: the
// label says the value merges, and the note says what it merges with.
$string['mergeswith'] = 'Merges with: {$a}';
$string['mergeswithlayers'] = 'Merges with the values set by {$a}';
$string['mergeswithparent'] = '(merges with parent)';

// The box that says a field takes its value from the prototype chain, and the
// note beside it saying what that value is. "Parent" rather than "Inherited",
// so that the note does not read as a second answer to the question the box
// asks.
$string['inheritthisfield'] = 'Inherit';
$string['parentvalue'] = 'Parent: {$a}';
$string['parentvaluefrom'] = 'Parent: {$a->value} (from {$a->source})';
$string['parentnotset'] = 'Parent: not set';

// What an inherited field's note says, when the layer supplying it is not one
// the author would go and edit.
$string['inheritedvalue'] = 'Inherited';

// The authoring forms' sections, shared by the question form and the prototype
// editor through form_section::label().
$string['sectionextras'] = 'Extras';
$string['sectionfiles'] = 'Support files';
$string['sectiongrading'] = 'Grading and penalties';
$string['sectionparameters'] = 'Template parameters';
$string['sectionquestion'] = 'Answer';
$string['sectionsandbox'] = 'Sandbox, languages and limits';
$string['sectiontemplate'] = 'Template and result table';
$string['sectiontestcasefields'] = 'Test case fields';
$string['sectionui'] = 'User interface and attachments';
$string['sectionchanged'] = '{$a} changed';

// The question form's prototype picker.
$string['prototypereload'] = 'Update the form for this question type';
$string['prototypenotallowed'] = 'You do not have permission to build a question on that course\'s prototypes.';
$string['prototyperequired'] = 'Choose the prototype this question is built on.';

// The legacy prototype-question banner.
$string['legacyprototypeheader'] = 'A CodeRunner 5 question type definition';
$string['legacyprototypemoved'] = '<p>This question used to define the <strong>{$a->name}</strong> question type. Question types are no longer questions: <strong>{$a->name}</strong> now lives in the <a href="{$a->url}">prototype manager</a>, which is where it is edited.</p>';
$string['legacyprototypeelsewhere'] = '<p>This question used to define the <strong>{$a}</strong> question type. Question types are no longer questions: <strong>{$a}</strong> now lives in the prototype manager, and you do not have permission to edit it there. Ask an administrator if it needs changing.</p>';
$string['legacyprototypenoprototype'] = '<p>This question used to define the <strong>{$a}</strong> question type, but no prototype of that name can be found from this course. Either the conversion has not run here yet -- it runs on cron -- or the prototype has since been renamed or deleted.</p>';
// The second paragraph of the banner, the same whichever of the three above it follows.
$string['legacyprototypekept'] = '<p>Nothing uses this question any more, and nothing you do to it affects any other question or any question type. It is kept only temporarily as a hook into the <a href="{$a->libraryurl}">prototype manager</a>, which you should use for all future prototype creation and editing. This question might be deleted at any time, so you should access the prototype manager via the <a href="{$a->managementurl}">CodeRunner management page</a>.</p>';
$string['legacyprototypenosave'] = 'This question cannot be saved from this form. It used to define a question type, and question types are now edited in the prototype manager.';

// Make prototype from this question.
$string['promotebutton'] = 'Make prototype from this question...';
$string['promotename'] = 'New prototype name';
$string['promotename_help'] = 'Saving the question also creates a new prototype of this name, in this course, as a child of the prototype shown above. It holds exactly what this question overrides, so a question built on it starts out behaving like this one.

The name is what question authors choose from, and what identifies the prototype in a backup or an export, so it cannot be changed later without re-pointing every question that uses it. Leave the box empty to make no prototype.

A summary and documentation are added afterwards, in the prototype editor.';
$string['promotenoparent'] = 'A new prototype has to be a child of an existing one, so choose the prototype this question is built on first.';
$string['promotenopermission'] = 'You do not have permission to create a prototype in this course.';
$string['promoterepoint'] = 'Use it for this question';
$string['promoterepointlabel'] = 'Point this question at the new prototype';
$string['promoterepoint_help'] = 'Pointing the question at its new prototype moves its settings up one layer: the question inherits them instead of overriding them, and follows any later change to the prototype. What it resolves to today is unchanged either way.

Leaving this unticked creates the prototype and leaves the question exactly as it is, keeping its own overrides and ignoring later changes to the new prototype.';

$string['prototypehealth_ambiguous_heading'] = 'Questions whose prototype is ambiguous ({$a})';
$string['prototypehealth_ambiguous_intro'] = 'More than one prototype of the required name is visible from this course, so these questions are broken: CodeRunner cannot tell which prototype to use. Delete or rename all but one of the prototypes listed in the last column.';
$string['prototypehealth_candidates'] = 'Competing prototypes';
$string['prototypehealth_clean'] = 'No problems found. Every CodeRunner question checked resolves to exactly one prototype.';
$string['prototypehealth_olderonly'] = 'The latest version of every question is fine, but {$a} problem(s) exist in older question versions. Nothing a student sees is affected and there is nothing an author can fix, since old versions cannot be edited. They matter only because the upgrade to prototypes outside the question bank migrates every version of every question.';
$string['prototypehealth_olderwarning'] = 'A further {$a} problem(s) exist in older question versions, which are not listed above.';
$string['prototypehealth_showolder'] = 'Show older versions too';
$string['prototypehealth_showlatestonly'] = 'Show latest versions only';
$string['prototypehealth_viewing_all'] = 'Viewing every question version.';
$string['prototypehealth_viewing_latest'] = 'Viewing the latest version of each question.';
$string['prototypehealth_category'] = 'Category';
$string['prototypehealth_context'] = 'Question bank';
$string['prototypehealth_duplicates_heading'] = 'Prototype names claimed by more than one prototype ({$a})';
$string['prototypehealth_duplicates_intro'] = 'More than one prototype of each of these names is visible from this course, so CodeRunner cannot tell which to use. Any question using the name is broken, and so is any question written against it in future. These are listed whether or not a question uses them yet, because the upgrade to prototypes outside the question bank also cannot choose between them and will leave them behind. Delete or rename all but one of each set.';
$string['prototypehealth_duplicatecount'] = 'Prototypes with this name';
$string['prototypehealth_index_heading'] = 'Prototype health report';
$string['prototypehealth_index_intro'] = 'Choose a course to check the CodeRunner questions and prototypes visible from it. The report is read-only and changes nothing.';
$string['prototypehealth_clashingparams'] = 'Clashing names';
$string['prototypehealth_legacyui_heading'] = 'Questions setting UI parameters as template parameters ({$a})';
$string['prototypehealth_legacyui_intro'] = 'CodeRunner currently lets a template parameter act as a UI parameter if its name matches one of the question\'s UI plugin parameters. CodeRunner 6 removes that behaviour: these template parameters will stop reaching the UI plugin, and the question will report an error instead of failing silently. Move each name listed below into the question\'s UI parameters field.';
$string['prototypehealth_prototypeui_heading'] = 'Prototypes setting UI parameters as template parameters ({$a})';
$string['prototypehealth_prototypeui_intro'] = 'As above, but for prototypes\' own template parameters, which affect every question that uses them. Each is listed once rather than once per dependent question.';
$string['prototypehealth_uncheckable'] = '{$a} question(s) could not be checked for UI parameters set as template parameters, because their template parameters use Twig block tags that can generate parameter names at run time and no evaluated copy is stored. Everything else in this report covers them normally.';
$string['prototypehealth_missing_heading'] = 'Questions with no prototype ({$a})';
$string['prototypehealth_missing_intro_manager'] = 'These questions have been converted but point at no prototype, so they are broken. Either the prototype they named could not be found when they were converted, or it has since been deleted. Restore or rename the prototype their course expects, or edit each question to choose another.';
$string['prototypehealth_missing_intro'] = 'No prototype of the required name is visible from this course, so these questions are broken. Either the prototype was never installed in a question bank this course can see, or it has been deleted or renamed.';
$string['prototypehealth_noquestions'] = 'This course has no CodeRunner questions.';
$string['prototypehealth_mode_legacy'] = 'Prototypes were matched by name, using the CodeRunner 5 rules: a question needs exactly one prototype question of its type name to be visible from its course. These are also the names the upgrade to prototypes outside the question bank will have to resolve.';
$string['prototypehealth_mode_manager'] = 'Prototypes were matched by reference, using the CodeRunner 6 rules: each question points at one prototype in the prototype manager. A prototype no longer needs a prototype question of its name, so a question built on a prototype created in the manager resolves normally and is not reported here.';
$string['prototypehealth_unconverted_heading'] = 'Questions not yet converted ({$a})';
$string['prototypehealth_unconverted_intro'] = 'These questions have not yet been given a prototype reference, so they are broken until they are. This is not a per-question fault and there is nothing to fix in them: the prototype manager\'s install task converts the whole site in one run, and is queued automatically after an upgrade or a course restore. The list normally clears itself once cron has caught up; if it does not, check that task for failures.';
$string['prototypehealth_prototypename'] = 'Prototype name';
$string['prototypehealth_questionname'] = 'Question';
$string['prototypehealth_runallcourses'] = 'Check every course';
$string['prototypehealth_runallcourses_intro'] = 'Checks every course on the site. On a large site this can take some time.';
$string['prototypehealth_shadowed_heading'] = 'Course prototypes that clash with a site prototype ({$a})';
$string['prototypehealth_shadowed_intro'] = 'These course prototypes have the same name as a prototype in the front page question bank. That already causes ambiguous-prototype errors in any course that can see both, and prototype names will have to be unique across a course and the site, so one of each pair will be renamed when prototypes move out of the question bank.';
$string['prototypehealth_strandedextra_heading'] = 'Prototypes with an unused global extra field ({$a})';
$string['prototypehealth_strandedextra_intro'] = 'A prototype question\'s own global extra field has never had any effect and will not be carried over when prototypes move out of the question bank. If any of these are deliberate, move the content into the prototype extra field instead.';
$string['prototypehealth_summary_all'] = 'Checked every version of every question: {$a->numquestions} question versions against {$a->numprototypes} visible prototypes.';
$string['prototypehealth_summary_latest'] = 'Checked the latest version of each question: {$a->numquestions} questions against {$a->numprototypes} visible prototypes.';
$string['prototypehealth_title'] = 'Prototype health: {$a}';
$string['prototypehealth_type'] = 'Question type';
$string['prototypehealth_version'] = 'Version';
$string['prototypecontrols_help'] = 'If \'Is prototype\' is true, this question becomes a prototype for other questions.
After saving, the specified question type name will appear in the dropdown list
of question types. New questions based on this type will then by default inherit
all the customisation attributes specified for this question. Subsequent changes
to this question will then affect all derived questions unless they are
themselves customised, which breaks the connection.

Prototypal inheritance is
single-level only, so this question, when saved as a prototype, loses its
connection to its original base type, becoming a new base type in its own right.
Be warned that when exporting derived questions you must ensure that this
question is included in the export, too, or the derived question will be an
orphan when imported into another system. Also, you are responsible for keeping
track of which questions you are using as prototypes; it is strongly recommended
that you rename the question to something like \'PROTOTYPE_for_my_new_question_type\'
to make subsequentmaintenance easier.';
$string['prototype_load_failure'] = 'Error loading prototype: ';
$string['prototype_missing_alert'] = 'Missing prototype: Check if {$a} prototype exists in this context.';
$string['prototype_duplicate_alert'] = 'Duplicate prototype: Duplicate {$a} prototypes exist. Can only load one.';
$string['prototypeQ'] = 'Is prototype?';

//Question browser strings
$string['questionfielddefaults'] = 'Defaults for question fields';
$string['questionfielddefaults_desc'] = 'The default values of question fields -- the penalty regime, the answer box size, the attachment settings and the rest -- are no longer set here. They are properties of the <em>Site defaults</em> prototype, which sits at the root of every prototype chain, and are edited through the <a href="{$a->link}">CodeRunner prototype manager</a>. Settings on this page configure the plugin itself: sandbox servers and keys, caching, and the web service.';
$string['qb_add_rule'] = '+ Add rule';
$string['qb_advanced_filters'] = 'Advanced filters';
$string['qb_advanced_filters_hint'] = 'Build complex filter rules with AND/OR logic';
$string['qb_alert_bad_regex'] = 'Invalid regex pattern';
$string['qb_alert_max_rules'] = 'Maximum of 6 advanced filter rules allowed';
$string['qb_alert_no_bank_params'] = 'Missing question bank parameters';
$string['qb_alert_no_id'] = 'No question ID available for preview';
$string['qb_any'] = 'Any';
$string['qb_apply_filters'] = 'Apply filters';
$string['qb_browser_heading'] = 'Question browser';
$string['qb_browser_title'] = 'Question browser - {$a}';
$string['qb_btn_answer'] = 'Answer';
$string['qb_btn_bank'] = 'Bank';
$string['qb_btn_close'] = 'Close';
$string['qb_btn_json'] = 'JSON';
$string['qb_btn_preview'] = 'Preview';
$string['qb_btn_question'] = 'Question';
$string['qb_clear'] = 'Clear';
$string['qb_coderunner_type'] = 'CodeRunner type';
$string['qb_col_actions'] = 'Actions';
$string['qb_col_category'] = 'Category ↕';
$string['qb_col_name'] = 'Name ↕';
$string['qb_col_tags'] = 'Tags ↕';
$string['qb_col_usedin'] = 'Used In ↕';
$string['qb_data'] = 'Data';
$string['qb_exclude'] = 'Exclude';
$string['qb_export_csv'] = 'Export CSV';
$string['qb_export_json'] = 'Export JSON';
$string['qb_field'] = 'Field';
$string['qb_filter_tip'] = 'Tip: All filters combine with AND logic. Advanced filters provide OR options.';
$string['qb_filters'] = 'Filters';
$string['qb_include'] = 'Include';
$string['qb_index_instructions'] = '<strong>Instructions:</strong> Click &#34;Browse questions&#34; to open the question browser for that context.';
$string['qb_index_intro'] = 'Select a context to browse CodeRunner questions with enhanced metadata and filtering capabilities.';
$string['qb_index_title'] = 'CodeRunner question browser';
$string['qb_lines_of_code'] = 'Lines of code';
$string['qb_loaded_questions'] = 'Loaded {$a} questions';
$string['qb_loading'] = 'Loading...';
$string['qb_loading_questions'] = 'Loading questions, please wait…';
$string['qb_mode'] = 'Mode';
$string['qb_no_answer'] = 'No answer available';
$string['qb_no_matches'] = 'No questions match the current filters.';
$string['qb_no_permission'] = 'You do not have permission to browse questions in any contexts.';
$string['qb_no_questiontext'] = 'No question text available';
$string['qb_regex'] = 'Regex';
$string['qb_regex_hint'] = 'Regex uses JavaScript syntax';
$string['qb_results'] = 'Results';
$string['qb_search'] = 'Search';
$string['qb_search_placeholder'] = 'substring or regex';
$string['qb_shown'] = 'shown';
$string['qb_text'] = 'Text';
$string['qb_text_filter'] = 'Text filter';
$string['qb_tip_preview_question'] = 'Preview question';
$string['qb_tip_regex_input'] = 'JavaScript regex pattern (case-insensitive)';
$string['qb_tip_remove_filter'] = 'Remove filter';
$string['qb_tip_remove_rule'] = 'Remove rule';
$string['qb_tip_view_answer'] = 'View answer';
$string['qb_tip_view_in_bank'] = 'View in question bank';
$string['qb_tip_view_json'] = 'View JSON';
$string['qb_tip_view_question'] = 'View question';
$string['qb_total'] = 'total';
$string['qb_type'] = 'Type';
$string['qb_unknown_course'] = 'Unknown course ({$a})';
// Question browser strings end

// One-line summaries of the built-in question types, shown beside each in the
// prototype picker and in the prototype library. Each says what an author
// chooses this type for; the fuller account is the qtype_<name> string above.
$string['qtype_c_function_summary'] = 'C: the student writes one or more functions, called by each test.';
$string['qtype_c_program_summary'] = 'C: the student writes a complete program, run once per test with that test\'s standard input.';
$string['qtype_cpp_function_summary'] = 'C++: the student writes one or more functions, called by each test.';
$string['qtype_cpp_program_summary'] = 'C++: the student writes a complete program, run once per test with that test\'s standard input.';
$string['qtype_directed_graph_summary'] = 'Python 3: the student draws a directed graph to a specification, using the graph editor.';
$string['qtype_java_class_summary'] = 'Java: the student writes a complete class, which each test instantiates and exercises.';
$string['qtype_java_method_summary'] = 'Java: the student writes a standalone method, called by the test code.';
$string['qtype_java_program_summary'] = 'Java: the student writes a complete program, compiled and run once per test with that test\'s standard input.';
$string['qtype_multilanguage_summary'] = 'Write-a-program in whichever of several languages the student chooses.';
$string['qtype_nodejs_summary'] = 'JavaScript run under Node.js: the test code follows the student answer.';
$string['qtype_octave_function_summary'] = 'Octave: the student writes function, called by each test.';
$string['qtype_pascal_function_summary'] = 'Pascal: the student writes a procedure or function, called by each test.';
$string['qtype_pascal_program_summary'] = 'Pascal: the student writes a complete program, run once per test with that test\'s standard input.';
$string['qtype_php_summary'] = 'PHP: the student submits PHP code, exercised by each test in turn.';
$string['qtype_python2_summary'] = 'Python 2, for write-a-function, write-a-class or write-a-program questions. Prefer python3 for new questions.';
$string['qtype_python3_summary'] = 'Python 3, for write-a-function, write-a-class or write-a-program questions.';
$string['qtype_python3_w_input_summary'] = 'Python 3 that echoes lines read froms standard input to standard output, simulating terminal I/O.';
$string['qtype_sql_summary'] = 'SQL tested Python3 using sqlite3, which must be installed on the Jobe server.';
$string['qtype_undirected_graph_summary'] = 'The student draws an undirected graph to a specification, using the graph editor, tested in Python3.';

$string['qtype_c_function'] = '<p>A question type for C write-a-function questions.
The student answer is expected to be a complete C function, but it can optionally
be preceded by other self-contained C code such as preprocessor directives and
support functions.</p>
<p>The test code for such questions typically calls the student function with
some test arguments and prints the result, such as
<pre>printf("%d\n", someIntFunction(blah1, blah2))</pre>
The test case\'s <i>Expected</i> field is the expected output from the test.</p>
<p>
If there is no standard input supplied for any of the test cases, a single
test program is constructed, consisting of:</p>
<ol>
<li>The following standard #includes: stdlib.h, ctype.h, string.h, stdbool.h, math.h</li>
<li>The student answer.</li>
<li>A sequence of blocks wrapped in braces for each of the given test cases.
Each block contains just the test case\'s test code. There is also a <i>printf</i>
statement added between code blocks to print a special separator that is used
to split the output back into individual test case outputs.</li>
</ol>
<p>However, if any of the test cases has non-empty standard input, multiple test
programs are run, one for each test case.
</p><p>The test case\'s <i>extra</i> field is ignored.</p>';

$string['qtype_cpp_function'] = '<p>A question type for C++ write-a-function questions.
The student answer is expected to be a complete C++ function, but it can optionally
be preceded by other self-contained C++ code such as preprocessor directives and
support functions.</p>
<p>In each test case, the test code for such questions typically calls the student function with
some test arguments and prints the result, such as
<pre>cout << someIntFunction(blah1, blah2))</pre>
The test case\'s <i>Expected</i> field is the expected output from the test.
<p>
If there is no standard input supplied for any of the test cases, a single
test program is constructed, consisting of:</p>
<ol>
<li>The following standard #includes: iostream, fstream, string, math, vector and algorithm</li>
<li><code>using namespace std;</code></li>
<li>The student answer</li>
<li>A sequence of blocks wrapped in braces for each of the given test cases.
Each block consists of the test case\'s <i>extra</i> field (usually empty)
followed by the test code. There is also a <i>printf</i>
statement added between code blocks to print a special separator that is used
to split the output back into individual test case outputs.</li>
</ol>
<p>However, if any of the test cases has non-empty standard input, multiple test
programs are run, one for each test case.
</p>';

$string['qtype_c_program'] = '<p>Used for C write-a-program questions, where
there is no per-test-case code, and the different tests just use different
standard input (stdin) data. The student answer is expected to be a complete
runnable program, which is run as-is, without modification by CodeRunner,
once for each test case. The values of the test code and extra fields of each
test case are ignored.</p><p>If you need to set special compile or link
arguments for the question, you can customise it (click the Customise
checkbox), open the <i>Advanced customisation</i> section, and enter suitable
values into the <i>Sandbox &gt; Parameters</i> field. For example<pre>
{"linkargs":["-lm"]}</pre>to link with the math library.';

$string['qtype_cpp_program'] = '<p>Used for C++ write-a-program questions, where
there is no per-test-case code, and the different tests just use different
standard input (stdin) data. The student answer is expected to be a complete
runnable program, which is run as-is, without modification by CodeRunner,
once for each test case. The values of the test code and extra fields of each
test case are ignored.</p>';

$string['qtype_directed_graph'] = '<p>A python3 question type that asks the student to draw
a directed graph to satisfy some specification.
<h4>Template parameter</h4>
<p><b>extra</b>: can be set to <i>pretest</i> or <i>posttest</i> to have the <i>extra</i> code
run before/after the test code, respectively. Default: <i>posttest</i> - for backward
compatibility (originally the extra code always ran after the test code).</p>
<h4>Usage information</h4>
The question author has to write
Python3 code to check the resulting graph.</p><p>Note that it is not actually
necessary to use this question type for directed graphs, as the functionality
is mainly provided by the GraphUI plugin. If the graph pre-processing performed
by this question type does not suit your needs, you can instead just use a normal
Python3 question (or any other language), set the UI to GraphUI, and analyse
the JSON-serialised version of the graph (the Twig STUDENT_ANSWER&nbsp; variable)
yourself. However, this question type does provide an example of how to use the
GraphUI plugin. Click <i>Customise</i>&nbsp;to see the template code.</p>
<p>The specification will ask the student to draw a directed graph to satisfy
certain requirements. It might for example be a DFA (deterministic finite-state
automaton) or a Turning machine. The test case code and/or the extra code will
then analyse the graph and print a message to the student, such as OK if the
graph is correct or a suitably informative error message otherwise.</p>
<p>The template for this question analyses the JSON-serialised graph, extracting
its topology in the form of an adjacency dictionary&nbsp;<i>graph</i>. This
variable is available to the test or extra code in the test case. Keys in the
dictionary are node names, if given, or arbitrary node identifying labels of
the form #1, #2 etc otherwise. Values in the dictionary are lists of outgoing
edges, sorted by neighbour node name or identifier, each edge being a tuple
(neighbourId, edgeLabel).</p><p>Each entry in the adjacency list is of the form
(nodeNameOrId, neighbours) where neighbours is a list of tuples
(neighbourNodeNameOrId, edgeLabel). If nodes are given names, those are used
as node identifiers, otherwise the names #1, #2 etc are used. The adjacency
list and the neighbour list are both sorted in order of node name or identifier.</p>
<p>The template is a combinator one: the <i>testcode</i>&nbsp;and
<i>extra</i>&nbsp;code are both executed for each test cae. With the <i>extra</i>
code running after (posttest) the test case, by default.</p><p>As a simple
example, if the specification were just "Draw a directed graph with two nodes
labelled A and B, with an edge from A to B", a suitable test case (albeit with
unhelpful error output) might be:</p><pre>
if set(graph.keys()) == {\'A\', \'B\'} and len(graph[\'A\']) == 1 and len(graph[\'B\']) == 0 and graph[\'A\'][0][0] == \'B\':
    print(\'OK\')
else:
    print(\'Nope\')
</pre>
<p>Alternatively, there could be a set of test cases, each one checking
one of the aspects of the specification. For example, the first test case might
print the sorted keys, expecting to see \'A\', \'B\'. The second test case might
print the outgoing edges from node \'A\', and so on.</p>';

$string['qtype_java_class'] = '<p>A Java write-a-class question, where the student submits a
complete class as their answer. Each test will  typically instantiate an object of the specified
class and perform one or more tests on it. It is not a combinator question type, meaning that
each test case runs as a separate sandbox program.
</p><p>The program generated for each test case consists of the student answer, with
the <i>public</i>&nbsp;attribute stripped if present. That (now local)
class definition is followed by a public <i>__Tester__&nbsp;</i>&nbsp;class that
has a <i>main</i>&nbsp;method that instantiates the Tester class and calls its
<i>runTests</i>&nbsp;method. The <i>runTests</i>&nbsp;method simply contains the
test case code. See the template for clarification.</p><p>It should be noted that
the algorithm used to strip the public attribute from the student-supplied class
is simplistic; it only works if the words <i>public class</i>&nbsp;exist exactly
once in the student code, separated by a single space.</p>
<p>The test case extra field is ignored.</p>
<p>This question type is inefficient if there are many test, as a separate
compile-and-execute job is sent to the sandbox for each test case. This could be
resolved by writing a combinator-style question type. See the coderunner
documentation (coderunner.org.nz) for more information.</p>';

$string['qtype_java_method'] = '<p>Used for Java write-a-method questions where the
student is asked to write a method that is essentially a standalone function.
The author-supplied test is typically just one or two lines of code that
(apparently) just call the student supplied method, as in C. Under the hood, the
template constructs a Main class containing the student-supplied method
(and any other support methods, if they choose to write them) plus a \'runTests\'
method that wraps the testcase(s). The main function for the class constructs an
instance of Main and calls its runTests method. See the template code for details.</p>';

$string['qtype_java_program'] = '<p>A Java write-a-program question where the student
submits a complete program as their answer. The program is compiled and executed for each
test case. There is no test code, just stdin test data, though this isn\'t
actually checked: caveat emptor. The extra fields of the test cases are likewise
ignored.</p>
<p>This question type becomes very inefficient if there are many test cases, since
each one necessitates a full compile-and-execute cycle on the Jobe server. It is
possible to wrap all tests into a single Python job that is sent to the sandbox
server and compiles the program just once, then runs it on each test case.
For details of this approach, see the question author forum on
coderunner.org.nz.</p>';

$string['qtype_multilanguage'] = '<p>A "write a program" style
of question in which the student can submit an answer in any one of several
different languages. The languages C, C++, Java, Python3, PHP and JavaScript (nodejs)
are standard on Jobe servers so should all work directly. The question type also
allows for the use of perl, ruby, golang and C# but these require the
appropriate additional compilers and/or interpreters to be installed on Jobe.
For example, <code>sudo apt-get install mono-mcs</code> to install the mono C#
compiler, mcs.</p>
<p>If the question author supplies a sample answer, they can specify the language
of their answer in one of three ways. <ol><li>By adding a template parameter like
<code>{"answer_language": "cpp"}</code> to specify the language they are using.</li>
<li>By using the default language, if one is set. The default languages is denoted
by an asterisk after the language name in the "Ace language" field in the
Advanced Customisation panel, if the author is using a customised question. There
is no default language otherwise.</li>
<li>By using the first language listed in the "Ace language" field in the
Advanced Customisation panel - default is C.</li></ol></p>
<p>The student\'s question answer
box has a drop-down menu at the top, with which the student must select
the language in which their answer is written.</p>
<p>Further languages can be added, if supported on the Jobe server, by
adding the language name to the <i>AceLang</i> field of the question edit
form and then extending the template (q.v.) to handle the new language.</p>
<p>The submitted program code is run as-is for each test case. The testcode
and extra fields of each test case are ignored.</p>';

$string['qtype_nodejs'] = '<p>A JavaScript question type, run using nodejs. The
test program to be executed starts with the student answer. That is followed
by each of the test case codes in turn, with a separator string being printed
between them. However, if there is any standard input present for any of the
test cases, a separate test run will be done for each test case.</p><p>
If there is a risk of side-effects from a test case affecting later test cases
you can add standard input to any one of the test cases to force the one-run-per-test-case
mode.</p>';

$string['qtype_octave_function'] = '<p>A question type that specifies an
Octave function, which the student has to submit in its entirety. Each test
case will typically call the student function with test arguments and print
the result or some value derived from it. If there is no standard input present
in any of the questions, the program consists of the student answer, the
statement <code>format free</code> and the test code from each test case,
plus an extra <i>disp</i> statement to print a separator string between
test case outputs.</p><p>If there is any standard input present, each test
case is instead run separately.</p>';

$string['qtype_pascal_function'] = '<p>A Pascal question type where the student
 is asked to write a procedure or function. The program to be run consists of
 the student answer followed by the CodeRunner <i>testcode</i> wrapped
 in <code>begin ... end.</code>.<br>
 This is not a combinator question type, so a separate jobe run will be done
 for each test case.</p>';

$string['qtype_pascal_program'] = '<p>A Pascal question type where the student
 answer is a complete Pascal program. The program is compiled and run once for
 each test case, using the standard input provided in the test case and
 ignoring the <i>testcode</i> and <i>extra</i> fields.</p>';

$string['qtype_php'] = '<p>A php question in which the student submission is
php code. In the simplest case, the student code will start with</p><pre>
&lt;?php
</pre>but <i>will not close the PHP tag</i>. The reason for the non-closure
can be seen by inspecting the template: the student answer is followed by each
of the test case test codes. If instead you wish the student code to end by
closing the PHP tag, you should edit the template to re-open the PHP tag before
the sequence of tests.
</p><p>The output from each test case, which should match the test case
<i>expected</i> field, will be the output from the student\'s PHP code
(including any content outside the scope of &lt;?php...?&gt; tags) plus the
output from the test code.</p><p>Inspect the template code (by clicking
<i>Customise</i>) to understand this.</p>';

$string['qtype_python2'] = '<p>A Python2 question type, which can handle
write-a-function, write-a-class or write-a-program question types. For each
test case, the student-answer code is executed followed by the test code.
Thus, for example, if the student is asked to write a function definition,
their definition will be executed first, followed by the author-supplied
test code, which will typically call the function and print the result or
some value derived from it.</p>
<p>If there are no standard inputs defined for all test cases, the question
actually wraps all the tests
into a single run, printing a separator string between each test case output.
Please be aware that this isn\'t necessarily the same as running each test
case separately. For example, if there are any global variables defined by
the student code, these will hold their values across the multiple runs.
If this is likely to prove a problem, the easiest work-around is to define
one of the test case standard input fields to be a non-empty value - this
forces CodeRunner into a fallback mode of running each test case separately.</p>';

$string['qtype_python3'] = '<p>A Python3 question type, which can handle
write-a-function, write-a-class or write-a-program question types. For each
test case, the student-answer code is executed followed by the test code.
Thus, for example, if the student is asked to write a function definition,
their definition will be executed first, followed by the author-supplied
test code, which will typically call the function and print the result or
some value derived from it.</p>
<p>If there are no standard inputs defined for all test cases, the question
actually wraps all the tests
into a single run, printing a separator string between each test case output.
Please be aware that this isn\'t necessarily the same as running each test
case separately. For example, if there are any global variables defined by
the student code, these will hold their values across the multiple runs.
If this is likely to prove a problem, the easiest work-around is to define
one of the test case standard input fields to be a non-empty value - this
forces CodeRunner into a fallback mode of running each test case separately.</p>';

$string['qtype_undirected_graph'] = '<p>A python3 question type that asks the student to draw
an undirected graph to satisfy some specification. </p>
<h4>Template parameter</h4>
<p><b>extra</b>: can be set to <i>pretest</i> or <i>posttest</i> to have the <i>extra</i> code
run before/after the test code, respectively. Default: <i>posttest</i> - for backward
compatibility (originally the extra code always ran after the test code).</p>
<h4>Usage information</h4>
<p>The question author has to write
Python3 code to check the resulting graph.</p><p>Note that it is not actually
necessary to use this question type for undirected graphs, as the functionality
is mainly provided by the GraphUI plugin. If the graph pre-processing performed
by this question type does not suit your needs, you can instead just use a normal
Python3 question (or any other language), set the UI to GraphUI, and analyse
the JSON-serialised version of the graph (the Twig STUDENT_ANSWER&nbsp; variable)
yourself. However, this question type does provide an example of how to use the
GraphUI plugin. Click <i>Customise</i>&nbsp;to see the template code.</p>
<p>The specification will ask the student to draw an undirected graph to satisfy
certain requirements, e.g. a graph representation of a set of towns connected
by two-way roads. The test case code and/or the extra code will
then analyse the graph and print a message to the student, such as OK if the
graph is correct or a suitably informative error message otherwise.</p>
<p>The template for this question analyses the JSON-serialised graph, extracting
its topology in the form of an adjacency dictionary&nbsp;<i>graph</i>. This
variable is available to the test or extra code in the test case. Keys in the
dictionary are node names, if given, or arbitrary node identifying labels of
the form #1, #2 etc otherwise. Values in the dictionary are lists of edges,
sorted by neighbour node name or identifier, each edge being a tuple
(neighbourId, edgeLabel).</p><p>Each entry in the adjacency list is of the form
(nodeNameOrId, neighbours) where neighbours is a list of tuples
(neighbourNodeNameOrId, edgeLabel). If nodes are given names, those are used
as node identifiers, otherwise the names #1, #2 etc are used. The adjacency
list and the neighbour list are both sorted in order of node name or identifier.</p>
<p>The template is a combinator one: the <i>testcode</i>&nbsp;and
<i>extra</i>&nbsp;code are both executed for each test cae. With the <i>extra</i>
code running after (posttest) the test case, by default.</p>
<p>As a simple
example, if the specification were just "Draw an undirected graph with two nodes
labelled A and B, with an edge between the two nodes", a suitable test case (albeit with
unhelpful error output) might be:</p><pre>
if set(graph.keys()) == {\'A\', \'B\'} and len(graph[\'A\']) == 1 and len(graph[\'B\']) == 1 and graph[\'A\'][0][0] == \'B\':
    print(\'OK\')
else:
    print(\'Nope\')
</pre>
<p>Alternatively, there could be a set of test cases, each one checking
one of the aspects of the specification. For example, the first test case might
print the sorted keys, expecting to see \'A\', \'B\'. The second test case might
print the edges connected to node \'A\', and so on.</p>';

$string['qtype_python3_w_input'] = '<p>A Python3 question type, which can handle
write-a-function, write-a-class or write-a-program question types. It differs
from the slightly simpler <i>python3</i> question type in that the usual
python3 <i>input</i> function is replaced with a custom version that echoes
standard input to standard output as it is consumed. This results in the output
mimicking that which is seen by students when testing with keyboard input.
It is recommended instead for the <i>python3</i> question type for any
questions that involve calls to <i>input</i> in introductory programming
courses, where students are likely to be confused by the non-echoing of
standard input when taken from a file.</p><p>A slight downside of this question
type compared to the <i>python3</i> question type is that any error messages
in the student code will have confusing line numbers, since the substitute
input function is inserted before the student code.</p>
<p>For each
test case, the student-answer code is executed followed by the test code.
Thus, for example, if the student is asked to write a function definition,
their definition will be executed first, followed by the author-supplied
test code, which will typically call the function and print the result or
some value derived from it.</p>
<p>If there are no standard inputs defined for all test cases, the question
actually wraps all the tests
into a single run, printing a separator string between each test case output.
Please be aware that this isn\'t necessarily the same as running each test
case separately. For example, if there are any global variables defined by
the student code, these will hold their values across the multiple runs.
If this is likely to prove a problem, the easiest work-around is to define
one of the test case standard input fields to be a non-empty value - this
forces CodeRunner into a fallback mode of running each test case separately.</p>';

$string['qtype_sql'] = '<p>A SQL question type, using sqlite3,
 run from Python3. sqlite3 must be installed on the Jobe server for this question
 type.</p>
 <p>The working directory is searched for files with an extension \'.db\'. If
 there is only one such file, it is used as the sqlite3 database for all tests.
 Multiple .db files currently issues an error message; a possible extension is
 to use different db files for each test, e.g. in sorted order.</p>
 <p>For each test, an sqlite3 command script of the form</p>
 <pre>.mode column<br>.headers on<br>&lt;code in extra&gt;<br>&lt;student answer&gt;<br>&lt;testcode&gt;</pre>
 <p>is run.</p>
 <p>A fresh copy of the db file is used for each test case.&nbsp;</p>
 <p>A template parameter <i>columnwidths</i>&nbsp;can be used to set the report
 column widths. By default sqlite3 sets each column width to be the maximum of
 three numbers: 10, the width of the header, and the width of the first row of data.
 A template string like</p><pre><code>{"columnwidths": [10, 50, 10, 5]}
</code></pre>
<p>will instead use column widths of 10, 50, 10 and 5 for the first four columns.</p>';

$string['qtypehelp'] = 'Help with q-type';
$string['questioncheckboxes'] = 'Customisation';
$string['questioncheckboxes_help'] = 'To customise the question type, e.g. to edit
the question template, user interface or sandbox parameters, click the \'Customise\'
checkbox and read the help available on the newly-visible form elements for
more information.

If the template-debugging checkbox is clicked, the program generated
for each Jobe sandbox run will be displayed in the output.';
$string['questionloaderror'] = 'Failed to load question';
$string['questionpreview'] = 'Question preview';
$string['questiontype'] = 'Question type';
$string['questiontype_help'] = 'Select the particular type of question.

The combo-box selects one of the built-in types, each of which
specifies a particular language and, sometimes, a sandbox in which
the program will be executed. Each question type has a
template that defines how the executable program is built from the
testcase data and the student answer.

The template can be viewed and optionally customised by clicking
the \'Customise\' checkbox.

If the template-debugging checkbox is clicked, the program generated
for each testcase will be displayed in the output.';
$string['questiontypedetails'] = 'Question type details';

$string['questiontype_required'] = 'You must select the type of question';
$string['qWrongBehaviour'] = 'Please use Adaptive Behaviour for all CodeRunner questions, or there can be massive performance hits. For example, all questions on a page will need to be regraded when the page is re-displayed.';

$string['regexgrader'] = 'Regular expression';
$string['replacedollarscount'] = 'This category contains {$a} CodeRunner questions.';
$string['replaceexpectedwithgot'] = 'Click on the &lt;&lt; button to replace the expected output of this testcase with actual output.';
$string['resultcolumns'] = 'Result columns';
$string['reset'] = 'Reset answer';
$string['resethover'] = 'Discard changes and reset answer to original preloaded value';
$string['resultcolumnheader'] = 'Result';
$string['resultcolumns_help'] = 'By default the result table displays the testcode, stdin, expected and got
columns, provided the columns are not empty. You can change the default, and/or
the column headers by entering a value for the resultcolumns (leave blank for
the default behaviour).

If supplied, the resultcolumns field must be a
JSON-encoded list of column specifiers. Each column specifier is itself a list of
(usually) two or three elements. The first element is the column
header, the second element is the field from the TestResult object being
displayed in that column and the optional third element is an sprintf format
string used to display the field.

The fields available in the standard
TestResult object are: testcode, stdin, expected, got, extra, awarded, and mark.
testcode, stdin, expected and extra are the fields from the testcase while got
is the actual output generated and awarded and mark are the actual awarded mark
and the maximum mark for the testcase respectively.

Per-test template-graders may
add their own fields, which can also be selected for display. It is also
possible to combine multiple fields into a column by adding extra fields to the
specifier: these must precede the sprintf format specifier, which then becomes
mandatory. For example, to display a Mark Fraction column in the form 0.74/1.00,
a column format specifier of ["Mark Fraction", "awarded", "mark",
"%.2f/%.2f"] could be used.

As a further special case, a format of %h means that
the test result field should be taken as ready-to-output HTML and should not be
subject to further processing; this is useful only with custom-grader templates
that generate HTML output, such as SVG graphics.

The default value of
resultcolumns is [["Test", "testcode"],["Input", "stdin"], ["Expected",
"expected"], ["Got", "got"]].

The setting of the resultcolumns field has no effect if a combinator template
grader is being used. The question author is then responsible for formatting
the result table in any desired way.';
$string['resultcolumnsnotjson'] = 'Result columns field is not a valid JSON string';
$string['resultcolumnsnotlist'] = 'Result columns field must a JSON-encoded list of column specifiers';
$string['resultcolumnspecbad'] = 'Invalid column specifier found: each one must be a list of two or more strings';
$string['resultstring-norun'] = 'No run';
$string['resultstring-compilationerror'] = 'Compilation error';
$string['resultstring-runtimeerror'] = 'Run error';
$string['resultstring-timelimit'] = 'Time limit exceeded';
$string['resultstring-success'] = 'OK';
$string['resultstring-memorylimit'] = 'Memory limit exceeded';
$string['resultstring-illegalsyscall'] = 'Illegal function call';
$string['resultstring-internalerror'] = 'CodeRunner error (IE): please tell a tutor';
$string['resultstring-sandboxpending'] = 'CodeRunner error (PD): please tell a tutor';
$string['resultstring-sandboxpolicy'] = 'CodeRunner error (BP): please tell a tutor';
$string['resultstring-sandboxoverload'] = 'Sandbox server overload. Perhaps try again soon?';
$string['resultstring-outputlimit'] = 'Excessive output';
$string['resultstring-abnormaltermination'] = 'Abnormal termination';
$string['run_failed'] = 'Failed to run tests';

$string['sampleanswerattachments'] = 'Sample answer attachments';
$string['sampleanswerattachments_help'] = 'If the sample answer needs attachments files, upload them here';
$string['inheritedfrom'] = 'Inherited from {$a}';
$string['inheritednotset'] = '(not set)';
$string['inheritedfromdefault'] = 'CodeRunner default';
$string['overridethisfield'] = 'Override';
$string['sandbox'] = 'Sandbox';
$string['showexpected'] = 'Offer an expected-output field';
$string['showexpected_help'] = '‘Yes’ to offer an *Expected output* field on each of the question\'s test cases: what the grader compares the run\'s output against, reaching the template as <code>{{ TEST.expected }}</code>. ‘No’ for a question type that decides correctness for itself, such as one using a template grader.

The switch decides only what the form offers. A field that some test case has already been given a value is shown whatever this says, so that nobody goes on being graded on a value they can no longer see; clearing the field is what stops it mattering.';
$string['showstdin'] = 'Offer a standard input field';
$string['showstdin_help'] = '‘Yes’ to offer a *Standard Input* field on each of the question\'s test cases: the text fed to the running program as stdin, reaching the template as <code>{{ TEST.stdin }}</code>. ‘No’ for a question type whose tests never supply input, which is most write-a-function types.

The switch decides only what the form offers. A field that some test case has already been given a value is shown whatever this says, so that nobody goes on being graded on a value they can no longer see; clearing the field is what stops it mattering.';
$string['showtestcode'] = 'Offer a test code field';
$string['showtestcode_help'] = '‘Yes’ to offer a *Test code* field on each of the question\'s test cases: the code that exercises the student\'s answer, reaching the template as <code>{{ TEST.testcode }}</code>. ‘No’ for a question type whose tests do not need one, such as one that runs the student\'s whole program on nothing but standard input.

The switch decides only what the form offers. A field that some test case has already been given a value is shown whatever this says, so that nobody goes on being graded on a value they can no longer see; clearing the field is what stops it mattering.';
$string['showtestextra'] = 'Offer an extra template data field';
$string['showtestextra_help'] = '‘Yes’ to offer an *Extra template data* field on each of the question\'s test cases: a spare text field with no meaning of its own, which the template may use however it likes, available as <code>{{ TEST.extra }}</code>. ‘No’ unless the template actually reads it.

The switch decides only what the form offers. A field that some test case has already been given a value is shown whatever this says, so that nobody goes on being graded on a value they can no longer see; clearing the field is what stops it mattering.';
$string['enable_sandbox_ws'] = "Enable sandbox web service";
$string['enable_sandbox_ws_desc'] = 'Enable the web service allowing direct
access to the sandbox server (usually Jobe).';
$string['sandboxerror'] = 'Error from the sandbox [{$a->sandbox}]: {$a->message}';
$string['sandboxparams'] = 'Sandbox parameters';
$string['sandboxparams_help'] = 'Further data passed to the sandbox, such as compile options or an API key. Normally left blank; if non-blank it must be a valid JSON record.

For the Jobe sandbox the available attributes include <code>disklimit</code>, <code>streamsize</code>, <code>numprocs</code>, <code>compileargs</code>, <code>linkargs</code>, <code>runargs</code> and <code>interpreterargs</code>. For example <code>{"compileargs":["-std=c89"]}</code> on a C question forces C89 compliance, and no other C options are used. See the Jobe documentation for the rest.

A different Jobe server can be chosen here with a <code>jobeserver</code> attribute and, where it needs one, a <code>jobeapikey</code>. For example <code>{"jobeserver": "myspecialjobe.com"}</code> sends this question\'s runs to that server instead of the site\'s usual one. Usable only if site networking and firewalling permits access to the specified server.';
$string['seethisquestioninthequestionbank'] = 'See this question in the question bank';
$string['SHOW'] = 'Show';
$string['showcolumns'] = 'Show columns:';
$string['showcolumns_help'] = 'Select which columns of the results table should
be displayed to students. Empty columns will be hidden regardless.
The defaults are appropriate for most uses.';
$string['showdetails'] = 'Show details';
$string['showdifferences'] = 'Show differences';
$string['showsource'] = 'Template debugging';
$string['showsource_help'] = 'If template debugging is \'Yes\', the output from a run will display the full source code (i.e. the template after Twig expansion) submitted to Jobe for each run. For use only by question authors during development. Should never be used on live questions.';
$string['sourcecodeallruns'] = 'Debug: source code from all test runs';
$string['stdin'] = 'Standard Input';
$string['stdin_help'] = 'The standard input to the test, seen by the template as {{TEST.stdin}}';
$string['student_answer'] = 'Student answer';
$string['student_answer_ui'] = 'Student answer UI';
$string['student_answer_ui_help'] = 'Selects the plugin that a student interacts with when constructing their answer. For example, the Ace UI gives the student a code editor rather than a raw text area. For other options see <a href="https://trampgeek.github.io/moodle-qtype_coderunner/6.x/#user-interface-selection">the full documentation.</a>';
$string['submitbuttons'] = 'Submit buttons';
$string['supportscripts'] = 'Support scripts';
$string['supportscripts_desc'] = 'The <a href="{$a->link}">CodeRunner management page</a> provides links to several support scripts for managing CodeRunner questions, including a bulk tester that tests that sample answers for all questions in a given context are marked right.';
$string['syntax_errors'] = 'Syntax Error(s)';

// SCRATCHPAD UI Default text.
$string['scratchpadui_def_button_name'] = 'Run';
$string['scratchpadui_def_scratchpad_name'] = 'Scratchpad';
$string['scratchpadui_def_prefix_name'] = 'Prefix with Answer';
$string['scratchpadui_def_help_text'] = '<p>You can enter code into this panel and click \'Run\' to execute it.</p>
<p>By default, the code in this panel is prefixed with the contents of the answer box, giving you an easy way to test your answer.</p>
<p>You can uncheck the \'Prefix with answer\' checkbox to run the code in this panel standalone, e.g. to explore how small code fragments behave.</p>';
// SCRATCHPAD UI Parameter descriptions.
$string['scratchpadui_scratchpad_name_descr'] = 'Display name of the scratchpad, used to hide/un-hide the scratchpad.';
$string['scratchpadui_button_name_descr'] = 'Run button text.';
$string['scratchpadui_prefix_name_descr'] = 'Prefix with answer check-box label text.';
$string['scratchpadui_run_lang_descr'] = 'Language used to run code when the run button is clicked, this should be the language your wrapper is written in (if applicable).';
$string['scratchpadui_params_descr'] = 'Parameters for the sandbox webservice.';
$string['scratchpadui_output_display_mode_descr'] = 'Control how program output is displayed on runs, there are three modes:
    <ul>
        <li>text: Display the output as text, html escaped. (default)</li>
        <li>json: Display programs that output JSON, useful for capturing stdin and displaying images. (recommended)</li>
        <ul>
            <li>Accepts JSON in run output with the fields:</li>
            <ul>
                <li>returncode: Exit code from program run.</li>
                <li>stdout: Stdout text from program run.</li>
                <li>stderr: Error text from program run.</li>
                <li>files: An object containing filenames mapped to base64 encoded images. These will be displayed below any stdout text.</li>
            </ul>
           <li>When the returncode is set to 42, an HTML input field will be added after the last stdout received. When the enter key is pressed inside the input, the input\'s value is added to stdin and the program is run again with this updated stdin. This is repeated until returncode is not set to 42. </li></ul>
        <li>html: Display program output as raw html inside the output area. (advanced)</li>
            <ul>
                <li>This can be used to show images and insert other HTML.</li>
                <li>Giving an &lt;input&gt; element the class coderunner-run-input will add an event: when the enter key is pressed inside the input, the input\'s value is added to stdin and the program is run again with this updated stdin.</li>
            </ul>
    </ul>';
$string['scratchpadui_open_delimiter_descr'] = 'The opening delimiter to use when inserting answer or Scratchpad code into the wrapper. It will replace the default value \'{|\'.';
$string['scratchpadui_close_delimiter_descr'] = 'The closing delimiter to use when inserting answer or Scratchpad code into the wrapper. It will replace the default value \'|}\'.';
$string['scratchpadui_help_text_descr'] = 'The help text to show.';
$string['scratchpadui_wrapper_src_descr'] = 'The location of wrapper to be used by the run button: setting to \'globalextra\' will use text in global extra field, \'prototypeextra\' will use the prototype extra field.';
$string['scratchpadui_disable_scratchpad_descr'] = 'Disable the scratchpad, effectively revert back to Ace UI from student perspective.';
$string['scratchpadui_invert_prefix_descr'] = 'Inverts meaning of prefix_ans serialisation: \'1\' means un-ticked -- and vice versa. This can be used to swap the default state.';
$string['scratchpadui_escape_descr'] = 'Escape (JSON with " removed from start and end) ANSWER_CODE and SCRATCHPAD_CODE before insertion into wrapper. Useful when inserting code into a string. NOTE: single quotes \' are NOT escaped.';
$string['scratchpadui_jobe_servers_descr'] = 'A list of Jobe servers, one of which will be randomly selected as a direct target for AJAX requests, rather than going via Moodle. EXPERIMENTAL and potentially insecure.';
$string['scratchpadui_api_keys_descr'] = 'A list of API keys to use with the jobe_servers (if given). If empty, no API key is used. EXPERIMENTAL and potentially insecure.';

// SCRATCHPAD UI Errors.
$string['scratchpad_ui_badrunwrappersrc'] = 'Invalid run wrapper source given, please contact question author.';
$string['scratchpad_ui_bad_api_keys'] = 'Misconfigured scratchpad-direct. API key list length must equal jobe server list length.';
$string['scratchpad_ui_error'] = 'XML HTTP request failed. Network error or CORS.';
$string['scratchpad_ui_invalidserialisation'] = 'Invalid JSON serialisation provided, must include \"answer_code\" field.';
$string['scratchpad_ui_no_protocol'] = 'jobe server name must start with http:// or https://.';
$string['scratchpad_ui_request_failed'] = 'Request to sandbox server failed.';
$string['scratchpad_ui_templateloadfail'] = 'Scratchpad UI template failed to load, please refresh the page. If this persists please report.';

$string['tableui_num_rows_descr'] = 'The (initial) number of rows in the table, excluding the top header row (if headers are given). Required.';
$string['tableui_num_columns_descr'] = 'The number of columns in the table, excluding the left-most label column (if labels are given). Required.';
$string['tableui_column_headers_descr'] = 'A list of strings for the column headers.';
$string['tableui_dynamic_rows_descr'] = 'If true, and "Add row" button is provided to allow users to add rows to the table.';
$string['tableui_row_labels_descr'] = 'A list of strings for the row labels, i.e. the values in column 0.';
$string['tableui_locked_cells_descr'] = 'A list of 2-element lists giving the 0-origin coordinates of cells that the user cannot alter. Coordinates do not include a possible header row or row-label column.';
$string['tableui_column_width_percents_descr'] = 'A list of floating point numbers giving the percentage of the available table width to allocate to the columns, including the row-label column if present.';
$string['tableui_lines_per_cell_descr'] = 'The number of text rows in each textarea/cell';
$string['tableui_sync_interval_secs_descr'] = 'The time interval in seconds between calls to sync the UI contents back to the question answer. 0 for no such auto-syncing.';

$string['table_ui_invalidjson'] = 'Table UI: invalid JSON serialisation.';
$string['table_ui_invalidserialisation'] = 'Table UI: invalid serialisation.';
$string['table_ui_missingparams'] = 'Table UI needs parameters num_columns and
num_rows.';
$string['template'] = 'Template';
$string['template_changed'] = 'Per-test template changed - disable combinator? [\'Cancel\' leaves it enabled.]';
$string['iscombinatortemplate_help'] = '‘Yes’ to interpret the template as a combinator, which combines (or attempts
to combine) the student answer plus all test cases into a single run.

Combinator templates do not get passed a TEST Twig variable. Instead they
receive a variable TESTCASES, which is a list of all the tests in the
question. The program produced by the template is generally assumed to combine the
STUDENT_ANSWER and all the TESTCASES into a single program which, when it is run,
outputs the test results from each test case, separated by a unique string.
The separator string is defined by a regular expression given by the form
field \'test_splitter_re\' below.

However, if testcases have standard input defined, combinator templates become
problematic. If the template constructs a single program, what should the standard
input be? The simplest (and default) solution is to
run the test cases one at a time, using the combinator template to build
each program, passing it a TESTCASES variable containing just a single test.
This allows the combinator template to serve a dual role: it behaves
as a per-test-case template (with a 1-element TESTCASES array) when the question
author supplies standard input but as a proper combinator (with an n-element
TESTCASES array) otherwise. To change this behaviour so that the combinator
receives all testcases, even when stdin is present, change the \'Allow multiple
stdins\' dropdown to ‘Yes’.

If a run of the combinator program results in any output to stderr, that
is interpreted as a run error. To ensure the student gets credit for as many
valid tests as possible, the system behaves as it does when standard input
is present, falling back to running each test separately. This does not
apply to combinator graders, however, which are required to deal with all
runtime errors themselves and must always return a valid JSON outcome.';
$string['templateerror'] = 'TEMPLATE ERROR';
$string['templategrader'] = 'Template grader';
$string['template_help'] = 'The template defines the program(s) that run in the sandbox for a given
student answer and test(s). There are two
types of template, depending on the setting of the ‘Is combinator’ dropdown:

* a per-test template, which defines a program to be run for a single test case and,
* a \'combinator\' template which defines a program that combines all the different cases into a single program.

A per-test-case template is processed
by the Twig template engine (see http://twig.sensiolabs.org)
in a context in which the Twig STUDENT_ANSWER variable is the student\'s
response and TEST.testcode is the code for the current testcase. These values
(and other testcase values like TEST.expected, TEST.stdin, TEST.mark)
can be inserted into the template by enclosing them in double braces, e.g.
<code>{{TEST.testcode}}</code>. For use within literal strings, an appropriate escape
function should be applied, e.g. <code>{{STUDENT_ANSWER | e(\'py\')}}</code> is
suitable for use within Python triple-double-quoted
strings. Other escape functions are <code>e(\'c\')</code>, <code>e(\'java\')</code>,
<code>e(\'matlab\')</code>. The program that is output by Twig is then compiled and executed
with the language of the selected built-in type and with stdin set
to TEST.stdin. Output from that program is then passed to the selected grader.
See the help under \'Grading controls\' for more on that.

Per-test templates result in a compile-and-execute job being submitted to the sandbox for every test case,
whereas most built-in question types define instead a combinator template that combines
all test cases into a single run. For more on these, see the help text of the “Is combinator” selector.';
$string['templateparams'] = 'Template params';
$string['templateparamsevalpertry'] = 'Evaluate per student';
$string['templateparamslang'] = 'Preprocessor';
$string['templateparamslang_help'] = 'By default the template parameters field is just a JSON record that defines values added to the
environment used for Twig expansion of the template (and other fields if Twig All is set).
However, the template parameter can include Twig code e.g. for randomisation or it can even be
written in any of the languages supported by the Jobe sandbox. The Preprocessor dropdown
specifies what language processor is applied to the template parameters before they are used as part
of the environment for template or other field expansion by Twig. In all cases, the output from a preprocessor
pass must be pure JSON.

If Twig is the preprocessor language, the Twig environment contains only the variables STUDENT and
QUIZ which respectively contain some information about the student submitting the question and
metadata about the QUIZ itself (e.g. QUIZ.tags). See <a href="https://trampgeek.github.io/moodle-qtype_coderunner/6.x/#preprocessing-of-template-parameters">the full documentation</a> for details.

If a preprocessor other than Twig is chosen, the expansion to JSON takes place on the Jobe server.
The settings of the random number seed extant throughout the use of the question together with the
student and quiz information are provided to the language processor as command line parameters.
See <a href="https://trampgeek.github.io/moodle-qtype_coderunner/6.x/#preprocessing-of-template-parameters">the full documentation</a> for details.

By default, preprocessing of the template parameters field is done only once for each question in a quiz, when
the question is first initialised by a student. However, if <i>Evaluate per student</i> is true, the template parameters are
preprocessed separately for each student. This can be useful when using randomisation as it can give each student
a different version of a question.

<b>Warning:</b> use of a preprocessor other than Twig can have drastic performance
implications if Evaluate-per-student is True. Preprocessing must be done before a question
can be displayed to a student and, except for Twig, takes place on the Jobe sandbox
server. Every attempt on every question of this sort by every student will result in a job
being sent to that server. This can result in thousands of jobs hitting the
Jobe server at once at the start of a large test or exam, which may
overload it. Caveat Emptor!';
$string['templateparamsusingsandbox'] = 'Preprocessors other than Twig use
the sandbox server. If "Evaluate per student" is also set, then when a student
starts a quiz all such questions initiate
a sandbox run before the question can even be displayed. In a test or exam,
this can overload the sandbox server. Caveat emptor!';
$string['templateparams_help'] = 'If non-blank, the template parameters field must
evaluate to a JSON-format record. In its simplest form the field <i>is</i> just a JSON
record defining a set of variables that are added to the environment for the Twig
template engine when it expands the template (and other fields if Twig All is set).';
$string['testalltitle'] = 'Test all questions in this context';
$string['testallincategory'] = 'Test all questions in this category';
$string['testcase'] = 'Test case {$a}';
$string['testcasecontrols'] = 'Test properties:';
$string['testcasecontrols_help'] = 'If \'Use as example\' is checked, this test will be automatically included in the
question\'s \'For example:\' results table.

The \'Display\' combobox determines when this testcase is shown to the student
in the results table.

If \'Hide rest if fail\' is checked and this test fails, all subsequent tests will
be hidden from the student, regardless of the setting of the \'Display\' combobox.

\'Mark\' sets the value of this test case; meaningful only if this is not an
\'All-or-nothing\' question.

\'Ordering\' can be used to change the order of testcases when the question is
saved: testcases are ordered by this field.';
$string['testcases'] = 'Test cases';
$string['testcode'] = 'Test code';
$string['testcolhdr'] = 'Test';
$string['testingquestion'] = 'Testing question {$a}';
$string['testsplitterre'] = 'Test splitter (regex)';
$string['testsplitterre_help'] = 'A regular expression that the grader uses to split the output from a combinator grader run into the individual test outputs. Relevant only if “Is combinator” is True and the Grader is not a template grader.';
$string['testcode_help'] = 'The code for the test, seen by the template as {{TEST.testcode}}';
$string['testtype'] = 'Precheck test type';
$string['testtype_help'] = 'If Prechecking is enabled and set to \'selected\', this setting controls whether
the test is used only with a normal run, only with a precheck run or in both runs.
If Prechecking is set to anything other than \'selected\', this setting is
ignored.';
$string['testtype_normal'] = 'Check only';
$string['testtype_precheck'] = 'Precheck only';
$string['testtype_both'] = 'Both';
$string['toobigfiles'] = 'Oversized file(s): {$a}';
$string['tooshort'] = 'Answer is too short to be meaningful and has been ignored without penalty';
$string['twigall'] = 'Twig all';
$string['twigall_help'] = 'By default, the only field subject to expansion by the Twig macro processor is the
Template, and that expansion happens immediately prior to the dispatch of a job run to the
Jobe server. The environment supplied to Twig at that time is defined by the Template parameters field to which is added
the QUESTION and STUDENT_ANSWER Twig variables.

However, if Twig All is checked, then when the question is initialised for display to the student,
Twig macro expansion is applied to the
question text, sample answer, answer preload, UI parameters and all test case fields. Again,
the template parameters field defines the environment for that expansion but without the QUESTION and
STUDENT_ANSWER variables.

Note that the template parameters field might also be subject to Twig expansion if its Preprocessor is set to Twig.
That expansion takes place at question-initialisation time, so is that used by both Twig All and the normal
template expansion. It does not include the QUESTION and STUDENT_ANSWER variables as these are
respectively only partially defined and unavailable.

You will usually
need to turn on TwigAll if using randomisation within the template parameters, assuming the
randomisation affects the question as presented to the student.';
$string['twigerror'] = 'Twig error {$a}';
$string['twigerrorintest'] = 'Twig error when processing this test {$a}';
$string['type_header'] = 'CodeRunner question type';
$string['typename'] = 'Question type';
$string['typerequired'] = 'Please select the type of question (language, format, etc)';

$string['uichanged'] = 'UI changed. Save and reload page to see and edit available ui parameters (if any).';
$string['uicontrols'] = 'Input UIs';
$string['uicontrols_help'] = 'Select the User Interface controllers for the student answer and
the question author\'s template.

The Student Answer dropdown displays a list
of available plugins. For coding questions, the Ace editor is usually used.
A value of \'None\' can be used to provide just a raw text box.

The value
\'Graph\' provides the user with a simple graph-drawing user-interface for use
with questions that ask the student to draw a graph to some specification; such
questions will usually have a single test case, graded with a template
that analyses the serialised
representation of the graph and prints a message like "OK" if the answer is
correct or a suitably informative error message otherwise.

The \'Table\' user interface element, which displays a table of text
areas for the student to
fill in. It is used by the \'python3_program_testing\' question type, which is
included in the sample questions on github.

The \'Gapfiller\' and \'Html\' user interfaces are documented in the
main CodeRunner documentation at https://github.com/trampgeek/moodle-qtype_coderunner#code-runner.

Students with poor eyesight, or authors wishing to inspect serialisations
(say to understand the representation used by the Graph UI),
can toggle the use of all UI plugins on the current page by typing
Ctrl-Alt-M.

Whatever value is selected for the student answer will also be used within
the editor form for the Sample Answer and the Answer Preload fields.

If \'Template uses ace\' is checked,
the Ace code editor will manage both the template and the template parameters
boxes. Otherwise a raw text box will be used.';
$string['ui_fallback'] = 'Falling back to raw text area.';
$string['uipluginreload'] = 'Update the form for the chosen user interface';
$string['uiparameters'] = 'UI parameters (JSON)';
$string['uiparameters_help'] = 'A JSON record giving values for the parameters of the chosen *Student answer UI*: either ones that UI requires, or ones whose defaults you wish to override. For example <code>{"noderadius": 30}</code> draws larger nodes when the UI is the graph editor. The parameters the current UI accepts are listed below this field.';
$string['uiparametertablehead'] = 'The {$a->uiname} UI takes the following parameters: ';
$string['uiparamname'] = 'Name';
$string['uiparamdesc'] = 'Description';
$string['uiparamdefault'] = 'Default';
$string['unauthorisedbulktest'] = 'You do not have suitable access to any CodeRunner questions';
$string['unauthoriseddbaccess'] = 'You are not authorised to use this script';
$string['unknownerror'] = 'An unexpected error occurred. The sandbox may be down. Try again shortly.';
$string['unknowncombinatorgraderfield'] = 'Unknown field name ({$a->fieldname}) in combinator grader output';
$string['unknownuiplugin'] = 'Information on an unknown plugin ({$a->pluginname}) was requested.';
$string['unserializefailed'] = 'Stored test results could not be deserialised. Perhaps try regrading?';
$string['useasexample'] = 'Use as example';
$string['useace'] = 'Template uses ace';
$string['useace_help'] = '‘Yes’ to display the template within the editing form using the Ace code editor, ‘No’ for a simple textarea.';

$string['validateonsave'] = 'Validate on save';

$string['wrongnumberofformats'] = 'Wrong number of test results column formats. Expected {$a->expected}, got {$a->got}';
$string['wsallowedjobeservers'] = 'Jobe servers a caller may request';
$string['wsallowedjobeservers_desc'] = 'Only used when "Web-service Jobe server mode" (above) is set to Flexible. One
    entry per line, each of the form <code>host[:port]</code> or <code>host[:port]|apikey</code> (the apikey part is
    only needed if that Jobe server requires one). A caller of the sandbox web service may request one of these
    servers by name; the corresponding apikey (if any) is then used automatically &ndash; a caller can never supply
    their own apikey. A request for any server not listed here is rejected. Leave empty to disallow all such
    requests (the caller-requested server is simply ignored and the primary Jobe server(s) are used instead).';
$string['wsbadjson'] = 'Params and file parameters must be blank or a valid JSON record';
$string['wscputimeexcess'] = 'CPU time specified exceeds set maximum CPU time';
$string['wsdisabled'] = 'Sandbox web service disabled. Talk to a sysadmin';
$string['wsjobeservermode'] = 'Web-service Jobe server mode';
$string['wsjobeservermode_desc'] = 'Controls which Jobe server(s) the sandbox web service (used to run code outside
    of a normal CodeRunner question submission, e.g. by a "Try it!" widget or a custom page) is allowed to use. A
    caller of this web service can, if permitted, ask to have their code run on a Jobe server of their own choosing
    &ndash; this setting controls whether, and how, that request is honoured.';
$string['wsjobeservermode_standard'] = 'Standard: always use the primary Jobe server(s) configured above; any server requested by the caller is ignored';
$string['wsjobeservermode_forced'] = 'Forced: always use only the Jobe server(s) specified below; any server requested by the caller is ignored';
$string['wsjobeservermode_flexible'] = 'Flexible: use the primary Jobe server(s) above, unless the caller requests one of the specific alternates listed below';
$string['wsjobeservernotallowed'] = 'The requested Jobe server cannot be used: either this web service does not allow the caller to choose a Jobe server, or the requested server is not in the allowed list';
$string['wsloggingenable'] = 'Log sandbox web service usage';
$string['wsloggingenable_desc'] = 'If this option is checked, every code execution via the sandbox web service will be logged. This option must be enabled if user rate throttling is to work.';
$string['wsmaxcputime'] = 'Max CPU time (secs)';
$string['wsmaxcputime_desc'] = 'Limits the maximum CPU time that a web service job can use, even if it explicitly sets the CPU time sandbox parameter.';
$string['wsmaxhourlyrate'] = 'Max hourly rate of submissions';
$string['wsmaxhourlyrate_desc'] = 'If a user attempts to exceed this rate of submissions in any given hour their submissions will be disallowed. 0 for no rate throttling.';
$string['wsnoaccess'] = 'Only logged-in non-guest users can access this functionality';
$string['wsnolanguage'] = 'Language "{$a}" is not known';
$string['wssubmissionrateexceeded'] = 'You have exceeded the maximum hourly \'Try it!\' submission rate. Request denied.';

$string['xmlcoderunnerformaterror'] = 'XML format error in coderunner question';
$string['enablegradecache'] = 'Enable reading/writing of job,result pairs from/to the Coderunner grading cache.';
$string['coderunner_grading_cache'] = 'Caches grading results so we can avoid going to Jobe so often.';
$string['cachedef_coderunner_grading_cache'] = 'Caches grading results so we can avoid going to Jobe so often.';
$string['enablegradecache_desc'] = 'Experimental. Currently only recommended with a file store backend but should work with Redis (just check that Redis is using persistence so that it doesn\'t blow up your memeory)!<br>The cache is a local Moodle cache to store results of grading questions. Mainly to speed up regrading by using cached results for jobe runs where the same jobe submission has already been graded. Currently WS jobs (eg, try-it boxes and scratchpad runs) will never be cached.<br>NOTES: If you turn off grade caching then it is usually good to empty the Coderunner grade cache before you turn it on again so you have a known state for the cache. You should also clear the cache if you change the Jobe back-end (eg, installing a new version of Python there) as results may now differ from what is in the cache.';
$string['backtobulktestindex'] = 'Go back to the bulk test index page.';
$string['retestfailedquestions'] = 'Re-test failed questions';
$string['cachepurgecheckingkeyxoftotalnum'] = 'Procesing key {$a->x} of {$a->totalnumkeys} keys in total (for all courses)';
$string['gradingcachedefinitionnotfound'] = 'Strange... the Coderunner grading cache definition cannot be found!?';
$string['gradingcachefilestorenotfound'] = 'Strange... the Coderunner grading cache file store cannot be found!?';
$string['purgingallkeysmessage'] = 'Purging all keys for context, regardless of Time to Live (TTL).';
$string['purgingoldkeysmessage'] = 'Purging only old keys for course, based on Time to Live. TTL={$a->seconds} seconds (={$a->days} days)';

$string['purgeoldcachekeysbutton'] = 'Purge only OLD keys';
$string['purgeallcachekeysbutton'] = 'Purge ALL keys';
$string['cachepurgeindextitle'] = 'Coderunner Cache Purge Index';
$string['cachepurgepagetitle'] = 'Purging cache for {$a}';
$string['cachepurgeindexinfo'] = 'Purging OLD keys will only delete cache entries for grading runs that are older than the Coderunner cache Time To Live (TTL) as set in the .../coderunner/db/caches.php file.<br>Purging ALL will delete all cache entries for the given context.';
$string['currentttlinfo'] = 'Coderunner grading cache Time to Live is currently set to TTL = {$a->seconds} seconds (={$a->days} days)';
$string['noquestionstopurge'] = 'None of the contexts you have access to have any cached results.';
$string['contextidnotacourseincachepurgerequest'] = 'Grade cache not purged as context_id {$a} is not a course.';
$string['purgeoldcacheentriestaskname'] = 'Purge Old Coderunner File Store Cache Entries - task';
$string['bulktestnumrunslabel'] = 'Number of runs per question: ';
$string['bulktestnumrunsexplanation'] = 'How many times each included question will be tested. Repeatitions will depend on <emph>Repeat random only</emph> setting.';
$string['bulktestrandomseedlabel'] = 'Random seed: ';
$string['bulktestrandomseedexplanation'] = 'If set to a postive integer then the PHP randomseed is set to this value before running the test(s) for each question that has <emph>random</emph> in its name.<br>
If you don\'t set the random seed then each time you do a bulk test you will get random sequences of question instances, which may mean the grade cache isn\'t so useful and more questions have to actually be run on the Jobe server (depending on how random your questions are).<br>
For a given seed the sequence of random question instances should be the same (assuming your question template uses the random seed it is given correctly).
Setting the random seed allows you to recreate a specific sequences of random question instances (eg, you could do 100 runs with 1 being
the initial seed, then try 100 runs with 200 being the seed, etc, hopefully getting more coverage).';
$string['bulktestrepeatrandomonlylabel'] = 'Repeat random only: ';
$string['bulktestrepeatrandomonlyexplanation'] = 'Limits repeated runs to questions with <emph>random</emph> in their names.';
$string['bulktestclearcachefirstlabel'] = 'Clear course grading cache first: ';
$string['bulktestclearcachefirstexplanation'] = 'This will clear the whole grading cache for the course being tested. Be careful as you will lose the whole grading cache for all student attempts on all questions in the course! This option is useful when jobe servers are being changed/updated, ie, to ensure new results are generated.';
$string['bulktestusecachelabel'] = 'Use grading cache: ';
$string['bulktestusecacheexplanation'] = 'Whether or not to use the Coderunner grading cache. Turning it off means that questions will always be run on the
jobe server. When doing multiple runs, this setting will help show issues with individual jobe servers when you are using a list of servers or a jobe proxy that is load sharing to multiple jobes. Deafult: true';
$string['bulktestusedraftslabel'] = 'Test against prototype drafts: ';
$string['bulktestusedraftsexplanation'] = 'Resolve each question against the unpublished draft of any prototype that has one, instead of against the published version. This answers "if I published the prototype edits I am working on, would these questions still pass?" Nothing is saved and no student is affected: the drafts stay unpublished and only this test run sees them. Default: false';
$string['bulktestusedraftsnotice'] = '<b>Testing against prototype drafts.</b> Every question below was resolved against the unpublished draft of any prototype that has one, so these are the results the questions <em>would</em> get if those drafts were published -- not the results they get now.';
$string['bulktestallcachenotclearedmessage'] = '<b>Note:</b> Grading cache not cleared -- do it from admin-plugins-cache if you really want to clear the cache for all courses!';
$string['errorprocessingqbanksforcourse'] = 'Error processing qbanks for {$a}.';
$string['exceptionwas'] = 'Exception was: {$a}.';
