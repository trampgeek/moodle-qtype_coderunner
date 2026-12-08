@qtype @qtype_coderunner @javascript @prototypetests @prototypepromotion
Feature: Turn a question into a question type, and borrow one from another course
  In order to reuse what I have already set up on one question
  As a teacher
  I need to make a prototype out of it, and to build on a prototype belonging
  to another course I teach

  # Both halves are M7 increment 5 work with unit tests and no browser
  # coverage, and both are reached only by clicking.
  #
  # *Make prototype from this question* is a no-submit button that rebuilds the
  # form to reveal a name box, so the press and the save are different requests
  # -- the shape that has broken before, because formslib asks
  # isNoSubmitButton() as the element is built.
  #
  # Borrowing is the one place the picker asks a capability question about a
  # course the author is not standing in: the source menu offers only courses
  # where they hold qtype/coderunner:management, plus the site. So it is tested
  # from both sides -- a teacher of both courses, and a teacher of one.

  Background:
    Given the CodeRunner test configuration file is loaded
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | teacher1 | Teacher   | 1        | teacher1@asd.com |
      | teacher2 | Teacher   | 2        | teacher2@asd.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
      | Course 2 | C2        | 0        |
    # teacher1 teaches both courses and so may borrow between them; teacher2
    # teaches only C1 and so may not. That difference is the point of the last
    # two scenarios.
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher1 | C2     | editingteacher |
      | teacher2 | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | questioncategory | name          |
      | Course       | C1        | Top              | Behat Testing |
    # uiplugin "none" keeps the answer box a plain textarea; see
    # prototype_versions.feature for why that matters to an attempt.
    And the following "qtype_coderunner > prototypes" exist:
      | name           | course | parent  | iscombinatortemplate | uiplugin | templatefile                   |
      | cosc131_local  | C1     | python3 | 0                    | none     | prototype_versions_template.py |
      | cosc200_abroad | C2     | python3 | 0                    | none     | prototype_versions_template.py |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "cosc131_local" filling the form with:
      | name            | Squarer                           |
      | id_questiontext | Write the inevitable sqr function |
      | id_testcode_0   | sqr(-11)                          |
      | id_expected_0   | 121                               |

  # The name box does not exist until the button is pressed, so this covers the
  # round trip as much as the outcome.
  Scenario: A question can be made into a question type of its own
    When I am on the "Squarer" "core_question > edit" page
    And I expand all fieldsets
    And I press "Make prototype from this question..."
    Then I should see "New prototype name"
    And I should see "Point this question at the new prototype"

    When I set the field "id_promotename" to "cosc131_promoted"
    And I press "id_submitbutton"
    And I am on the "C1" "qtype_coderunner > prototype library" page
    Then I should see "cosc131_promoted"
    # A child of the prototype the question was built on, which is what makes a
    # question built on it start out behaving like this one.
    And I should see "cosc131_local"

  # The checkbox is on by default, so the question follows the prototype it has
  # just created rather than going on overriding everything itself.
  Scenario: The new question type is the one the question then uses
    When I am on the "Squarer" "core_question > edit" page
    And I expand all fieldsets
    And I press "Make prototype from this question..."
    And I set the field "id_promotename" to "cosc131_promoted"
    And I press "id_submitbutton"

    # Saving made a second version of the question, so two rows now carry the
    # name and "core_question > edit" cannot resolve it. The bank's own action
    # takes the latest version, which is what an author would click anyway.
    And I am on the "Course 1" "core_question > course question bank" page
    And I choose "Edit question" action for "Squarer" in the question bank
    And I expand all fieldsets
    Then the "prototypeid" select box should contain "cosc131_promoted"

  # Borrowing. The source menu names the other course, and choosing it rebuilds
  # the form so that the other course's prototypes are in the picker at all.
  Scenario: A teacher of two courses can build a question on the other course's question type
    When I am on the "Squarer" "core_question > edit" page
    And I expand all fieldsets
    Then the "pickercourseid" select box should contain "C2"

    When I choose the CodeRunner prototype source "C2"
    And I choose the CodeRunner prototype "cosc200_abroad"
    And I press "id_submitbutton"
    # Saving made a second version of the question, so two rows now carry the
    # name and "core_question > edit" cannot resolve it. The bank's own action
    # takes the latest version, which is what an author would click anyway.
    And I am on the "Course 1" "core_question > course question bank" page
    And I choose "Edit question" action for "Squarer" in the question bank
    And I expand all fieldsets
    Then the "prototypeid" select box should contain "cosc200_abroad"

  # The capability question, asked about a course the author is not standing
  # in. teacher2 teaches C1 only, so C2 is not theirs to borrow from and is not
  # offered -- the menu is built from what they may use, not filtered later.
  Scenario: A teacher of one course is not offered the other course's library
    When I am on the "Squarer" "core_question > edit" page logged in as teacher2
    And I expand all fieldsets
    # Absent, not merely short of C2: scope_picker::elements() draws the menu
    # only when there is more than one scope to choose between, and a teacher
    # with nowhere to borrow from has one. So there is no menu to inspect, and
    # the other course's prototype is not in the picker either.
    Then "pickercourseid" "field" should not exist
    And the "prototypeid" select box should not contain "cosc200_abroad"
