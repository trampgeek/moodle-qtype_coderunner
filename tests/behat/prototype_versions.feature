@qtype @qtype_coderunner @javascript @prototypetests @prototypeversions
Feature: Change a prototype without disturbing the questions that use it
  In order to improve a question type that questions already depend on
  As a teacher who maintains prototypes
  I need to save an edit without publishing it, and to publish it only when I
  am ready

  # Why a browser test. The repository rules are pinned by the manager's
  # draft_test.php, so this is not here to re-assert them. What is here is the
  # part no unit test reaches: that a draft is invisible to a question being
  # attempted, which spans the editor, the question bank and an attempt; and
  # that the editor's own controls agree with the stored state, which is where
  # every fault in this feature has actually been.
  #
  # The prototype is made by the generator because its existence is scenery.
  # What the feature is about is what happens to it afterwards, and that is
  # done by clicking, as an author would.

  Background:
    Given the CodeRunner test configuration file is loaded
    And the Jobe server supports "python3"
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | teacher1 | Teacher   | 1        | teacher1@asd.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | questioncategory | name          |
      | Course       | C1        | Top              | Behat Testing |
    # uiplugin "none" so the answer box is a plain textarea. Inheriting Ace
    # from python3 hides it, and the attempt below then cannot type into it --
    # "element not interactable", which is what the first run of this feature
    # failed on. make_prototype.feature sets the same thing through the form,
    # for the same reason. Which UI an answer box uses is not what this feature
    # is about.
    And the following "qtype_coderunner > prototypes" exist:
      | name         | course | parent  | iscombinatortemplate | uiplugin | templatefile                   |
      | cosc131_type | C1     | python3 | 0                    | none     | prototype_versions_template.py |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "cosc131_type" filling the form with:
      | name            | Squarer                           |
      | id_questiontext | Write the inevitable sqr function |
      | id_testcode_0   | sqr(-11)                          |
      | id_expected_0   | 121                               |

  # The keystone, and the only scenario here that needs the sandbox. A draft
  # that would break the question is saved, the question is attempted and still
  # passes, and only publishing changes what it does. Asserted through an
  # attempt rather than through the editor, because "the question goes on
  # behaving as it did" is a claim about running the question.
  Scenario: A draft changes nothing for a live question until it is published
    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      print('from the draft')
      """
    And I press "Save as draft"
    Then I should see "Questions go on using the published version"

    When I am on the "Course 1" "core_question > course question bank" page
    And I choose "Preview" action for "Squarer" in the question bank
    And I click on "a[aria-controls='id_attemptoptionsheadercontainer']" "css_element"
    And I set the field "id_behaviour" to "Adaptive mode"
    And I press "id_saverestart"
    And I set the field with xpath "//textarea[contains(@name, 'answer')]" to "def sqr(n): return n * n"
    And I press "Check"
    Then I should see "Passed all tests!"
    And I should not see "from the draft"

    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I press "Publish the draft"
    Then I should see "Every question that uses this prototype now takes it up"

    When I am on the "Course 1" "core_question > course question bank" page
    And I choose "Preview" action for "Squarer" in the question bank
    And I click on "a[aria-controls='id_attemptoptionsheadercontainer']" "css_element"
    And I set the field "id_behaviour" to "Adaptive mode"
    And I press "id_saverestart"
    And I set the field with xpath "//textarea[contains(@name, 'answer')]" to "def sqr(n): return n * n"
    And I press "Check"
    Then I should see "from the draft"
    And I should not see "Passed all tests!"

  # The banner is the decision: on a widely used prototype the number is the
  # whole of what an author weighs before pressing Publish. "At most", because
  # a question that overrides the field the draft changes is unaffected.
  Scenario: The waiting draft says what publishing would change, and offers both ways out
    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      print('from the draft')
      """
    And I press "Save as draft"
    Then I should see "This prototype has an unpublished draft"
    And I should see "at most 1 questions"
    And "Publish the draft" "button" should exist
    And "Discard it" "button" should exist

  Scenario: Discarding a draft leaves the published version in force
    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      print('from the draft')
      """
    And I press "Save as draft"
    And I should see "from the draft" in the ace field "template"
    When I press "Discard it"
    Then I should see "The published version is unchanged"
    And I should see "{{ STUDENT_ANSWER }}" in the ace field "template"
    And I should not see "This prototype has an unpublished draft"

  # The fault this came from: the draft pointer outlived the version that
  # replaced it, so the prototype advertised a draft older than its published
  # version and the editor reopened on the stale draft instead of on what had
  # just been saved.
  Scenario: Saving a new version consumes the draft it was editing
    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('finished:', {{ TEST.testcode }})
      """
    And I press "Save as draft"
    Then I should see "This prototype has an unpublished draft"

    When I press "Save as new version"
    And I am on the "cosc131_type" "qtype_coderunner > prototype" page
    Then I should not see "This prototype has an unpublished draft"
    And I should see "finished:" in the ace field "template"

  # The editor holds one version at a time, and a draft is it. Offered, the
  # link gave a form showing one version beside a banner offering to publish
  # another.
  Scenario: An earlier version cannot be opened for editing while a draft waits
    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('v2:', {{ TEST.testcode }})
      """
    And I press "Save as new version"
    And I am on the "cosc131_type" "qtype_coderunner > prototype" page
    Then "Edit this version" "link" should exist

    When I set the ace field "template" to:
      """
      print('from the draft')
      """
    And I press "Save as draft"
    Then "Edit this version" "link" should not exist
    And I should see "Earlier versions cannot be opened for editing"

  # Bringing a version back is an edit, not an action of its own: opening it
  # writes nothing and saving appends it as a new version, so the history is
  # never rewritten.
  Scenario: An earlier version can be brought back as a new version
    When I am on the "cosc131_type" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('v2:', {{ TEST.testcode }})
      """
    And I press "Save as new version"
    And I am on the "cosc131_type" "qtype_coderunner > prototype" page
    Then I should see "Change history"
    And I should see "First version."

    When I click on "Edit this version" "link"
    Then I should see "This form holds the content of version 1"
    And I should see "print({{ TEST.testcode }})" in the ace field "template"
    And I should not see "print('v2:'"

    When I press "Save as new version"
    And I am on the "cosc131_type" "qtype_coderunner > prototype" page
    Then I should see "Restored the content of version 1"
    And I should see "print({{ TEST.testcode }})" in the ace field "template"
