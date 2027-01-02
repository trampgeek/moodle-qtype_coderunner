@qtype @qtype_coderunner @javascript @prototypetests @questionverbs
Feature: Move and delete the questions of a CodeRunner question type
  In order to clear up after a question type I have given up on
  As a teacher
  I need to move its questions into another bank, or delete them, from the
  list of what depends on it

  # The rules are pinned by question_mover_test.php and question_deleter_test.php;
  # what is here is the journey, which no unit test can reach: that the verbs
  # appear where they should and nowhere else, that the category chooser is
  # core's own searchable one, and that confirming does what the preview said.
  #
  # Deliberately small, and built as data rather than through the author form:
  # a question created by the generator has its question type resolved by name
  # from its `coderunnertype`, so a table column is enough to put five questions
  # on a course's own type without five trips through the form.
  #
  # The type is the course's and not the python3 built-in, which is what the
  # first version of this used. A built-in is a *site* prototype, so these pages
  # scope themselves to the site course and ask for the management capability
  # there -- which a course teacher has nowhere -- and every scenario failed on
  # `require_capability`. A course-scoped type is also the case the verbs exist
  # for: a type one course has given up on.
  #
  # Two banks, because moving a question is only observable if there is
  # somewhere else for it to go, and core's chooser groups its categories by
  # bank -- so one bank would not exercise the grouping that made us adopt it.
  #
  # This feature lives in the question type and not in the prototype manager.
  # The manager has no Behat directory by design: it is a support library for
  # the question type rather than a thing an author visits on its own, the two
  # share functionality in both directions, and what an author sees is
  # CodeRunner. So the end-to-end tests of both belong here.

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
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | qbank    | Bank A | C1     | banka    |
      | qbank    | Bank B | C1     | bankb    |
    And the following "qtype_coderunner > prototypes" exist:
      | name            | course | parent  |
      | cosc131_retired | C1     | python3 |
    And the following "question categories" exist:
      | contextlevel    | reference | name       |
      | Activity module | banka     | Category A |
      | Activity module | bankb     | Category B |
    And the following "questions" exist:
      | questioncategory | qtype      | name     | coderunnertype  |
      | Category A       | coderunner | A first  | cosc131_retired |
      | Category A       | coderunner | A second | cosc131_retired |
      | Category A       | coderunner | A third  | cosc131_retired |
      | Category B       | coderunner | B first  | cosc131_retired |
      | Category B       | coderunner | B second | cosc131_retired |

  # The navigation is prototype_usage_report.feature's: the report's course cell
  # holds the shortname and links to the drill-down, and the click is scoped to
  # the table because the breadcrumb holds the course's name as well.
  Scenario: The questions of a type are listed by course, and then by name
    When I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    Then I should see "C1" in the "table.table-sm" "css_element"
    When I click on "C1" "link" in the "table.table-sm" "css_element"
    Then I should see "A first"
    And I should see "B second"
    And I should see "With selected:"

  # Both verbs are on the per-question page and neither is on the report above
  # it, where a tick means a whole course: a selection spanning courses has no
  # one destination bank, and a course's tick cannot show which of its
  # questions depend through a child type and so will be left alone.
  Scenario: Only the per-question page offers moving and deleting
    When I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    Then "Change question type..." "button" should exist
    And "Move to..." "button" should not exist
    And "Delete..." "button" should not exist
    When I click on "C1" "link" in the "table.table-sm" "css_element"
    Then "Change question type..." "button" should exist
    And "Move to..." "button" should exist
    And "Delete..." "button" should exist

  Scenario: Selected questions move into a category in another bank
    # The bank is a plain select, set by field *name* as the reparent form's
    # menus are in prototype_usage_report.feature. The category is an
    # autocomplete, whose underlying select the enhancement hides with
    # `display: none`, so it is driven through its suggestion list instead --
    # which is how core's own bulk-move feature drives the same component. The
    # label carries the question count core appends to every category.
    Given I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    When I set the field "Select A first" to "1"
    And I set the field "Select A second" to "1"
    And I press "Move to..."
    Then I should see "Which question bank category"
    # Choosing the bank rebuilds the form through the hidden no-submit button,
    # and the category menu then holds that bank's categories alone.
    When I set the field "targetbank" to "C1 - Bank B"
    And I open the autocomplete suggestions list in the "#fitem_id_target" "css_element"
    And I click on "Category B (2)" item in the autocomplete list
    And I press "Continue"
    Then I should see "Nothing has been changed yet"
    And I should see "would move into \"Category B\""
    And I should see "A first"
    And I should see "A second"
    And I should not see "A third"
    When I press "Move the questions"
    Then I should see "Moved 2 questions"
    # The report lists the category each question is now in, so the move shows
    # there without visiting the bank.
    And "//tr[contains(., 'A first')][contains(., 'Category B')]" "xpath_element" should exist
    And "//tr[contains(., 'A second')][contains(., 'Category B')]" "xpath_element" should exist
    And "//tr[contains(., 'A third')][contains(., 'Category A')]" "xpath_element" should exist

  Scenario: Cancelling the move leaves every question where it was
    Given I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    When I set the field "Select A first" to "1"
    And I press "Move to..."
    And I set the field "targetbank" to "C1 - Bank B"
    And I open the autocomplete suggestions list in the "#fitem_id_target" "css_element"
    And I click on "Category B (2)" item in the autocomplete list
    And I press "Continue"
    Then I should see "Nothing has been changed yet"
    When I click on "Cancel" "link"
    Then "//tr[contains(., 'A first')][contains(., 'Category A')]" "xpath_element" should exist

  Scenario: Selected questions are deleted, and the rest are not
    Given I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    When I set the field "Select B first" to "1"
    And I press "Delete..."
    Then I should see "Nothing has been deleted yet"
    And I should see "Deleting questions cannot be undone"
    And I should see "B first"
    When I press "Delete the questions"
    Then I should see "Deleted 1 questions"
    And I should not see "B first"
    And I should see "B second"

  Scenario: Cancelling the deletion keeps every question
    Given I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    When I set the field "Select B first" to "1"
    And I press "Delete..."
    Then I should see "Nothing has been deleted yet"
    When I click on "Cancel" "link"
    Then I should see "B first"
    And I should see "B second"

  Scenario: Selecting nothing is a slip, and is said rather than acted on
    Given I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    When I press "Delete..."
    Then I should see "Nothing was selected"
    And I should see "A first"

  # Select all is what makes these verbs usable on a real course, and what
  # bounds the post: the page is paginated as the question bank is, so it ticks
  # the boxes of one page and not of a whole course.
  Scenario: Select all and Select none tick and clear the listed questions
    Given I am on the "cosc131_retired" "qtype_coderunner > prototype usage" page logged in as teacher1
    And I click on "C1" "link" in the "table.table-sm" "css_element"
    When I follow "Select all"
    Then the field "Select A first" matches value "1"
    And the field "Select B second" matches value "1"
    When I follow "Select none"
    Then the field "Select A first" matches value ""
    And the field "Select B second" matches value ""
