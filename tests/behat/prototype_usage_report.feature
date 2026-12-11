@qtype @qtype_coderunner @javascript
Feature: See what depends on a prototype before changing it
  In order to know what a change to a prototype would break
  As a teacher who maintains prototypes
  I need to see the questions built on one, and reach them

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email            |
      | teacher1 | Teacher   | 1        | teacher1@asd.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
      | Course 2 | C2        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
    And the following "question categories" exist:
      | contextlevel | reference | questioncategory | name          |
      | Course       | C1        | Top              | Behat Testing |
    # A parent and a child, so the report has a chain to describe rather than a
    # single layer. The questions below are built on each in turn, which is what
    # makes the child's own count and the "through child prototype" column mean
    # anything.
    And the following "qtype_coderunner > prototypes" exist:
      | name            | parent          | course | uiplugin | template        | summary                |
      | base_proto      | python3         | C1     | none     |                 | The one under test     |
      | derived_proto   | base_proto      | C1     | none     |                 | Built on base_proto    |
      | lonely_proto    | python3         | C1     | none     |                 | Nothing uses this      |
      # A type to move questions onto, which overrides something so that the
      # reparenting preview has a difference to report. Without that it would
      # correctly say the move changes nothing, which is a different page.
      | other_proto     | python3         | C1     | none     | print("other")  | Somewhere else to go   |
      # In a different course, so that only the course menu can reach it. This
      # is what the hand-built target menu could not offer at all.
      | shared_proto    | python3         | C2     | none     | print("shared") | In another course      |

  Scenario: A prototype nothing depends on says so
    When I am on the "lonely_proto" "qtype_coderunner > prototype usage" page logged in as teacher1
    Then I should see "What depends on lonely_proto"
    And I should see "Nothing depends on this prototype yet."
    When I follow "Back to the prototype list"
    Then I should see "lonely_proto"

  Scenario: The usage report counts the questions and reaches them
    Given I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "base_proto" filling the form with:
      | name              | Direct question    |
      | id_questiontext   | Built on the base  |
      | id_testcode_0     | print(1)           |
      | id_expected_0     | 1                  |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "derived_proto" filling the form with:
      | name              | Inherited question    |
      | id_questiontext   | Built on the child    |
      | id_testcode_0     | print(2)              |
      | id_expected_0     | 2                     |

    # Reached by clicking the count in the library, because that link is the
    # only way an author finds this page.
    When I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    Then I should see "base_proto"
    When I click on "1" "link" in the "base_proto" "table_row"
    Then I should see "What depends on base_proto"
    And I should see "Child prototypes"
    And I should see "derived_proto"
    And I should see "Questions, by course"
    And I should see "C1" in the "table.table-sm" "css_element"

    # The course name leads to the questions themselves, which is what the
    # report is for: a count alone does not say what would break.
    When I click on "C1" "link" in the "table.table-sm" "css_element"
    Then I should see "Questions using base_proto in C1"
    And I should see "Direct question"
    And I should see "Inherited question"
    And I should see "Question bank"
    # The inherited one is reached through the child, and the report says so.
    And I should see "Through child prototype"
    And I should see "derived_proto"
    When I follow "Back to the usage report"
    Then I should see "What depends on base_proto"

  Scenario: A child prototype reports only its own questions
    Given I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "derived_proto" filling the form with:
      | name              | Inherited question    |
      | id_questiontext   | Built on the child    |
      | id_testcode_0     | print(2)              |
      | id_expected_0     | 2                     |
    When I am on the "derived_proto" "qtype_coderunner > prototype usage" page logged in as teacher1
    Then I should see "What depends on derived_proto"
    And I should see "Questions, by course"
    And I should see "C1" in the "table.table-sm" "css_element"
    And I should not see "Child prototypes"
    When I click on "C1" "link" in the "table.table-sm" "css_element"
    Then I should see "Questions using derived_proto in C1"
    And I should see "Inherited question"
    # Nothing stands between the question and this prototype, so there is no
    # child column to fill in.
    And I should not see "Through child prototype"

  Scenario: Selected questions are moved to another question type
    Given I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "base_proto" filling the form with:
      | name              | Direct question    |
      | id_questiontext   | Built on the base  |
      | id_testcode_0     | print(1)           |
      | id_expected_0     | 1                  |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "derived_proto" filling the form with:
      | name              | Inherited question    |
      | id_questiontext   | Built on the child    |
      | id_testcode_0     | print(2)              |
      | id_expected_0     | 2                     |

    When I am on the "base_proto" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    Then I should see "Direct question"
    # A question that depends through the child is a question of the child's
    # type, not of this one, so it cannot be ticked.
    And "input[type=checkbox]" "css_element" should not exist in the "Inherited question" "table_row"

    When I click on "input[type=checkbox]" "css_element" in the "Direct question" "table_row"
    And I press "Change the question type of the selected questions"
    Then I should see "Move questions off"
    When I set the field "target" to "other_proto"
    And I press "Continue"
    # The preview: what would move, and what the move changes.
    Then I should see "Nothing has been changed yet"
    And I should see "Direct question"
    And I should see "What the move changes"
    And I should see "template"

    When I press "Move the questions"
    Then I should see "Moved 1 questions"
    # And the question is on the new type, which its report is the proof of.
    When I am on the "other_proto" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    Then I should see "Direct question"

  Scenario: A whole course of questions is moved from the usage report
    Given I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "base_proto" filling the form with:
      | name              | First question     |
      | id_questiontext   | Built on the base  |
      | id_testcode_0     | print(1)           |
      | id_expected_0     | 1                  |
    And I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "base_proto" filling the form with:
      | name              | Second question    |
      | id_questiontext   | Also on the base   |
      | id_testcode_0     | print(2)           |
      | id_expected_0     | 2                  |

    # Ticking the course moves every question of this type in it, without
    # naming them one at a time -- which is the point of offering it here.
    When I am on the "base_proto" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "input[type=checkbox]" "css_element" in the "C1" "table_row"
    And I press "Change the question type of the selected questions"
    And I set the field "target" to "other_proto"
    And I press "Continue"
    Then I should see "2 questions would move"
    And I should see "First question"
    And I should see "Second question"

    When I press "Move the questions"
    Then I should see "Moved 2 questions"
    When I am on the "base_proto" "qtype_coderunner > prototype usage" page logged in as teacher1
    Then I should see "Nothing depends on this prototype yet."

  Scenario: Questions are moved onto a question type in another course
    Given I am on the "Course 1" "core_question > course question bank" page logged in as admin
    And I add a CodeRunner question on "base_proto" filling the form with:
      | name              | Borrowing question |
      | id_questiontext   | Built on the base  |
      | id_testcode_0     | print(1)           |
      | id_expected_0     | 1                  |

    When I am on the "base_proto" "qtype_coderunner > prototype usage" page logged in as admin
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    And I click on "input[type=checkbox]" "css_element" in the "Borrowing question" "table_row"
    And I press "Change the question type of the selected questions"
    Then I should see "Move questions off"

    # The course menu is the whole point of this step being a form: changing it
    # rebuilds the type menu from that course's library, through the hidden
    # no-submit button.
    When I set the field "targetcourse" to "C2"
    And I set the field "target" to "shared_proto"
    And I press "Continue"
    Then I should see "Nothing has been changed yet"
    And I should see "Borrowing question"

    When I press "Move the questions"
    Then I should see "Moved 1 questions"
    # The question now uses another course's type, which its report proves.
    When I am on the "shared_proto" "qtype_coderunner > prototype usage" page logged in as admin
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    Then I should see "Borrowing question"
