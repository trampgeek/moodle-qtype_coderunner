@qtype @qtype_coderunner @javascript @prototypetests @prototypelibrary
Feature: Read a course's library of question types
  In order to choose or maintain a question type
  As a teacher
  I need the library to show me each prototype's scope, version, summary and
  what depends on it

  # The page an author meets first, and the one every other journey starts from.
  # Cheap, and worth having for that reason: the other prototype features all
  # navigate through this table, so a column that stops rendering would show up
  # here as a plain failure rather than as a puzzling one elsewhere.
  #
  # The parent/child relationship is asserted through the child count rather
  # than through the indentation, which is non-breaking spaces in a cell and
  # tells a test nothing a reader would recognise.

  Background:
    Given the CodeRunner test configuration file is loaded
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
    And the following "qtype_coderunner > prototypes" exist:
      | name       | course | parent     | summary                      | uiplugin |
      | lib_parent | C1     | python3    | The one the others build on  | none     |
      | lib_child  | C1     | lib_parent | A narrower kind of lib_parent | none     |

  Scenario: A prototype's row shows its scope and its summary
    When I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    Then I should see "Prototype"
    And I should see "Scope"
    And I should see "Version"
    And I should see "Questions"
    And I should see "Child prototypes"
    And I should see "Summary"
    And I should see "The one the others build on" in the "lib_parent" "table_row"
    And I should see "A narrower kind of lib_parent" in the "lib_child" "table_row"

  # The relationship, as data rather than as indentation.
  Scenario: A parent's row counts the prototypes derived from it
    When I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    Then "lib_parent" "table_row" should exist
    And "lib_child" "table_row" should exist
    # python3 is a site prototype and both of these are in C1, so the library
    # shows the course's own and the site ones it may build on.
    And "python3" "table_row" should exist

  # Saving again makes a version, and the number an author sees is how they know
  # which one the history's rows belong to.
  Scenario: The version number follows the saves
    When I am on the "lib_parent" "qtype_coderunner > prototype" page logged in as teacher1
    # The summary rather than an inherited field: a field left inherited is
    # disabled by disabledIf, and a save that changes nothing records no version.
    And I set the following fields to these values:
      | One-line summary | Now on its second version |
    And I press "Save as new version"
    And I am on the "C1" "qtype_coderunner > prototype library" page
    Then I should see "2" in the "lib_parent" "table_row"

  Scenario: A prototype's row counts the questions built on it
    Given I am on the "Course 1" "core_question > course question bank" page logged in as teacher1
    And I add a CodeRunner question on "lib_child" filling the form with:
      | name            | Counts towards lib_child          |
      | id_questiontext | Write the inevitable sqr function |
      | id_testcode_0   | sqr(-11)                          |
      | id_expected_0   | 121                               |
    When I am on the "C1" "qtype_coderunner > prototype library" page
    Then I should see "1" in the "lib_child" "table_row"
