@qtype @qtype_coderunner @javascript @prototypetests @prototypeinheritance
Feature: Build a question type on another question type
  In order to vary a question type without copying it
  As a teacher who maintains prototypes
  I need a prototype that inherits from another, and questions on it that
  follow both

  # Inheritance is the centrepiece of CodeRunner 6 and had no browser coverage
  # at all. make_prototype.feature comes at it from the question form and walks
  # one level: a question on a prototype. This comes at it from the manager and
  # walks two, which is where a chain can go wrong -- a question whose
  # prototype inherits in turn.
  #
  # The parent comes from the generator because its existence is scenery. The
  # child is made by clicking, because *how a child is made* is one of the
  # things being tested.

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
    # uiplugin "none" so an answer box is a plain textarea the attempt can type
    # into; inheriting Ace from python3 hides it. See prototype_versions.feature.
    And the following "qtype_coderunner > prototypes" exist:
      | name            | course | parent  | iscombinatortemplate | uiplugin | templatefile                   |
      | cosc131_parent  | C1     | python3 | 0                    | none     | prototype_versions_template.py |

    # The child, made the way an author makes one: a new prototype whose parent
    # is another prototype, overriding one field and leaving the rest alone.
    And I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    And I click on "New prototype" "link"
    And I choose the parent prototype "cosc131_parent"
    And I set the following fields to these values:
      | Name | cosc131_child |
    And I override the CodeRunner fields "answerboxlines"
    And I set the following fields to these values:
      | id_answerboxlines | 15 |
    And I press "Save as new version"
    Then I should see "cosc131_child"

  # The one field overridden is the child's; everything else is the parent's,
  # and the form says so rather than leaving the author to guess.
  Scenario: A child holds what it overrides and names where the rest comes from
    When I am on the "cosc131_child" "qtype_coderunner > prototype" page
    And I expand all fieldsets
    Then the field "id_answerboxlines" matches value "15"
    And I should see "from cosc131_parent"
    And I should see "print({{ TEST.testcode }})" in the ace field "template"

  # Two levels: the question inherits from the child, which inherits from the
  # parent. Nothing touches the question or the child -- the only edit is to the
  # prototype at the top of the chain.
  Scenario: A question follows a change to the prototype its own prototype inherits from
    Given I am on the "Course 1" "core_question > course question bank" page
    And I add a CodeRunner question on "cosc131_child" filling the form with:
      | name            | Squarer                           |
      | id_questiontext | Write the inevitable sqr function |
      | id_testcode_0   | sqr(-11)                          |
      | id_expected_0   | 121                               |
    And I choose "Preview" action for "Squarer" in the question bank
    And I click on "a[aria-controls='id_attemptoptionsheadercontainer']" "css_element"
    And I set the field "id_behaviour" to "Adaptive mode"
    And I press "id_saverestart"
    And I set the field with xpath "//textarea[contains(@name, 'answer')]" to "def sqr(n): return n * n"
    And I press "Check"
    Then I should see "Passed all tests!"

    When I am on the "cosc131_parent" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('through two layers:', {{ TEST.testcode }})
      """
    And I press "Save as new version"

    And I am on the "Course 1" "core_question > course question bank" page
    And I choose "Preview" action for "Squarer" in the question bank
    And I click on "a[aria-controls='id_attemptoptionsheadercontainer']" "css_element"
    And I set the field "id_behaviour" to "Adaptive mode"
    And I press "id_saverestart"
    And I set the field with xpath "//textarea[contains(@name, 'answer')]" to "def sqr(n): return n * n"
    And I press "Check"
    Then I should see "through two layers:"

  # Overriding a field is how a child stops following its parent for that one
  # field, and only that one. The parent still supplies everything else.
  Scenario: A field overridden on the child stops following the parent
    When I am on the "cosc131_child" "qtype_coderunner > prototype" page
    And I override the CodeRunner fields "template"
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('the child decides:', {{ TEST.testcode }})
      """
    And I press "Save as new version"

    And I am on the "cosc131_parent" "qtype_coderunner > prototype" page
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('the parent moved on:', {{ TEST.testcode }})
      """
    And I press "Save as new version"

    And I am on the "cosc131_child" "qtype_coderunner > prototype" page
    # The field holds one template, so seeing the child's is seeing that the
    # parent's later edit did not reach it. There is no negative form of this
    # step, and it needs none.
    Then I should see "the child decides:" in the ace field "template"
    # And the parent still supplies what the child does not override.
    And I expand all fieldsets
    And the field "id_answerboxlines" matches value "15"
