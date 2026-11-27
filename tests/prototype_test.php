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
 * Unit tests for the coderunner question prototype capability
 *
 * @package    qtype
 * @subpackage coderunner
 * @copyright  2013 Richard Lobb, University of Canterbury
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */


namespace qtype_coderunner;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->dirroot . '/question/type/coderunner/tests/test.php');
require_once($CFG->dirroot . '/question/type/coderunner/questiontype.php');
require_once($CFG->dirroot . '/question/format/xml/format.php');
require_once($CFG->dirroot . '/question/engine/tests/helpers.php');
require_once($CFG->dirroot . '/lib/questionlib.php');


/**
 * Unit tests for the coderunner question prototype capability.
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
#[\PHPUnit\Framework\Attributes\Group('qtype_coderunner')]
class prototype_test extends \qtype_coderunner_testcase {
    /** @var \local_coderunner_manager\prototype|null The prototype the child questions use. */
    private $prototype = null;

    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest(true);
    }

    // Test we can create a prototype question then a derived question that
    // inherits a few representative fields.
    public function test_inheritance_from_prototype(): void {
        $this->make_sqr_user_type_prototype();
        $q2 = $this->make_question('sqr_user_prototype_child');  // Make a derived question.
        $this->assertEquals('{{ STUDENT_ANSWER }}', $q2->template);
        $this->assertEquals(29, $q2->cputimelimitsecs);
    }

    // Test any prototype files are also used by child.
    public function test_files_inherited(): void {
        $q = $this->make_parent_and_child();
        $code = "print(open('data.txt').read())";
        $response = ['answer' => $code];
        $result = $q->grade_response($response);
        [, , $cache] = $result;
        $testoutcome = unserialize($cache['_testoutcome']);
        $this->assertTrue($testoutcome->all_correct());
    }

    // Test that any template parameters defined in the prototype are
    // inherited by the child but can be overridden by it.
    // xxx and yyy are both defined by the parent prototype and the
    // child overrides xxx and adds zzz.
    public function test_params_inherited(): void {
        $q = $this->make_parent_and_child();
        $q->template = <<<EOTEMPLATE
print( {{QUESTION.parameters.xxx}}, {{QUESTION.parameters.yyy}}, {{QUESTION.parameters.zzz}})
EOTEMPLATE;
        $q->allornothing = false;
        $q->iscombinatortemplate = false;
        $q->testcases = [
                       (object) ['type' => 0,
                         'testcode'       => '',
                         'expected'       => "1 200 2",
                         'stdin'          => '',
                         'extra'          => '',
                         'useasexample'   => 0,
                         'display'        => 'SHOW',
                         'mark'           => 1.0,
                         'hiderestiffail' => 0],
        ];
        $q->allornothing = false;
        $q->iscombinatortemplate = false;
        $code = "";
        $response = ['answer' => $code];
        $q->start_attempt(null);
        $result = $q->grade_response($response);
        [$mark, $grade, $cache] = $result;
        $testoutcome = unserialize($cache['_testoutcome']);
        $this->assertTrue($testoutcome->all_correct());
    }

    /**
     * An exported question carries its own values and none it inherits.
     *
     * The inherited columns come out blank -- `template`, `grader`,
     * `cputimelimitsecs` and the rest -- which is how CodeRunner 5 spells
     * "inherit this from the prototype named in `coderunnertype`", and how a
     * 5.x site will read the file. They are derived from the chain by
     * `set_legacy_columns()`, the save path's own call, so export cannot drift
     * from what save writes (decision 32).
     *
     * Beside them the file carries the CodeRunner 6 chain, which is what lets a
     * 6.0 site rebuild the prototype rather than resolve a name (decision 36).
     * The prototype's uuid is generated when it is created, so it is replaced
     * here by a fixed token; its *parent*'s is not, because a built-in's uuid
     * is derived from its canonical name and so is the same on every site.
     */
    public function test_export(): void {
        $q = $this->make_parent_and_child();
        $q->qtype = $q->qtype->name(); // TODO: Why does qformat_xml expect this field to be a string?!
        $exporter = new \qformat_xml();
        $xml = $exporter->writequestion($q);
        $bits = preg_split("/<!-- question: [0-9]*  -->/", $xml);
        $xmlnoline1 = str_replace($this->prototype->uuid, 'THE-PROTOTYPE-UUID', $bits[1]);
        $expectedxml = '
  <question type="coderunner">
    <name>
      <text>Program to test prototype</text>
    </name>
    <questiontext format="html">
      <text>Answer should (somehow) produce the expected answer below</text>
    </questiontext>
    <generalfeedback format="html">
      <text>No feedback available for coderunner questions.</text>
    </generalfeedback>
    <defaultgrade>1</defaultgrade>
    <penalty>0.3333333</penalty>
    <hidden>0</hidden>
    <idnumber></idnumber>
    <coderunnertype>sqr_user_prototype</coderunnertype>
    <prototypetype>0</prototypetype>
    <allornothing>1</allornothing>
    <penaltyregime>10, 20, ...</penaltyregime>
    <precheck>0</precheck>
    <hidecheck>0</hidecheck>
    <showsource></showsource>
    <answerboxlines>18</answerboxlines>
    <answerboxcolumns>100</answerboxcolumns>
    <answerpreload></answerpreload>
    <globalextra></globalextra>
    <useace></useace>
    <resultcolumns></resultcolumns>
    <template></template>
    <iscombinatortemplate></iscombinatortemplate>
    <allowmultiplestdins></allowmultiplestdins>
    <answer></answer>
    <validateonsave>1</validateonsave>
    <testsplitterre></testsplitterre>
    <language></language>
    <acelang></acelang>
    <sandbox></sandbox>
    <grader></grader>
    <cputimelimitsecs></cputimelimitsecs>
    <memlimitmb></memlimitmb>
    <sandboxparams></sandboxparams>
    <templateparams><![CDATA[{"xxx":1, "zzz":2}]]></templateparams>
    <hoisttemplateparams>0</hoisttemplateparams>
    <extractcodefromjson>1</extractcodefromjson>
    <templateparamslang>twig</templateparamslang>
    <templateparamsevalpertry>0</templateparamsevalpertry>
    <templateparamsevald></templateparamsevald>
    <twigall>0</twigall>
    <uiplugin></uiplugin>
    <uiparameters></uiparameters>
    <attachments>0</attachments>
    <attachmentsrequired>0</attachmentsrequired>
    <maxfilesize>10240</maxfilesize>
    <filenamesregex></filenamesregex>
    <filenamesexplain></filenamesexplain>
    <displayfeedback>1</displayfeedback>
    <giveupallowed>0</giveupallowed>
    <prototypeextra></prototypeextra>
    <prototypeid></prototypeid>
    <overrides></overrides>
    <testcases>
      <testcase testtype="0" useasexample="0" hiderestiffail="0" mark="1.0000000" >
      <testcode>
                <text></text>
      </testcode>
      <stdin>
                <text></text>
      </stdin>
      <expected>
                <text>This is data
Line 2</text>
      </expected>
      <extra>
                <text></text>
      </extra>
      <display>
                <text>SHOW</text>
      </display>
    </testcase>
    </testcases>
    <prototypeuuid>THE-PROTOTYPE-UUID</prototypeuuid>
    <prototypechain>
      <prototype>
        <uuid>THE-PROTOTYPE-UUID</uuid>
        <version>1</version>
        <name>
          <text>sqr_user_prototype</text>
        </name>
        <parentuuid>e455c767-ae2c-55fb-8321-1d833e528839</parentuuid>
        <parentissitedefaults>0</parentissitedefaults>
        <overrides>
          <text><![CDATA[{"template":"{{ STUDENT_ANSWER }}","iscombinatortemplate":1,"cputimelimitsecs":29,"templateparams":"{\"xxx\": 100, \"yyy\": 200}"}]]></text>
        </overrides>
        <summary>
          <text></text>
        </summary>
        <documentation format="1">
          <text></text>
        </documentation>
        <files>
<file name="data.txt" path="/" encoding="base64">VGhpcyBpcyBkYXRhCkxpbmUgMg==</file>
        </files>
      </prototype>
    </prototypechain>
  </question>
';
        $this->assert_same_xml($expectedxml, $xmlnoline1);
    }

    // Support function to make a parent and its child.
    private function make_parent_and_child() {
        $this->make_sqr_user_type_prototype(true);  // Makes prototype with a support file.
        return $this->make_question('sqr_user_prototype_child');  // Make a derived question.
    }

    public function assert_same_xml($expectedxml, $xml) {
        $this->assertEquals(
            str_replace("\r\n", "\n", $expectedxml),
            str_replace("\r\n", "\n", $xml)
        );
    }

    /**
     * Make the prototype the child questions in this file are built on.
     *
     * A *manager* prototype, derived from the `python3` built-in, which is what
     * a user-defined type is in CodeRunner 6. It used to be a prototype
     * *question* in the system context's bank, saved through `save_question()`
     * so that it had a context its support files could hang off; the question
     * type found it by name, and `update_question_types()` was what put the
     * built-in prototype questions there for it to be derived from.
     *
     * It carries template parameters `xxx` and `yyy` so that the merging of a
     * child's parameters with its parent's can be tested, and optionally a
     * support file `data.txt` holding "This is data\nLine 2" -- a support file
     * rather than an attachment -- so that file inheritance can be.
     *
     * @param bool $fileattachmentreqd whether to give it the support file.
     * @return \local_coderunner_manager\prototype the prototype.
     */
    private function make_sqr_user_type_prototype($fileattachmentreqd = false) {
        $this->prototype = $prototype = $this->getDataGenerator()
            ->get_plugin_generator('qtype_coderunner')
            ->create_prototype([
                'name' => 'sqr_user_prototype',
                'parent' => 'python3',
                'template' => '{{ STUDENT_ANSWER }}',
                'iscombinatortemplate' => 1,
                'cputimelimitsecs' => 29, // Arbitrary test value.
                'templateparams' => '{"xxx": 100, "yyy": 200}',
            ]);

        if ($fileattachmentreqd) {
            // The file area is the prototype *version*'s, which is where a
            // chain looks for the files a question inherits.
            $repository = new \local_coderunner_manager\prototype_repository();
            get_file_storage()->create_file_from_string([
                'contextid' => $repository->file_contextid($prototype),
                'component' => \local_coderunner_manager\prototype_repository::COMPONENT,
                'filearea'  => \local_coderunner_manager\prototype_repository::FILEAREA,
                'itemid'    => (int) $prototype->currentversion->id,
                'filepath'  => '/',
                'filename'  => 'data.txt',
            ], "This is data\nLine 2");
        }

        return $prototype;
    }
}
