@qtype @qtype_coderunner @javascript @prototypetests @prototypenaming
Feature: Prototype names say which question type a question means
  In order that a question's type is never ambiguous
  As a teacher who maintains prototypes
  I need a name that clashes with one I can already see to be refused, and two
  courses to be free to use the same name

  # A question records its prototype by id, so a clash is not a correctness
  # problem -- it is a usability one, and the rule is drawn to match what an
  # author can see from where they stand. prototype_repository::name_clash()
  # pins the decision; what is here is that the form refuses, and says which of
  # the three reasons it is, where an author can read it.
  #
  # The fourth scenario is the one the rule exists to allow: two courses with no
  # sight of each other's libraries may both have a "cosc131_type".

  Background:
    Given the CodeRunner test configuration file is loaded
    And the following "users" exist:
      | username | firstname | lastname | email            |
      | teacher1 | Teacher   | 1        | teacher1@asd.com |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Course 1 | C1        | 0        |
      | Course 2 | C2        | 0        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C1     | editingteacher |
      | teacher1 | C2     | editingteacher |
    And the following "qtype_coderunner > prototypes" exist:
      | name          | course | parent  |
      | taken_in_c1   | C1     | python3 |

  Scenario: A name another prototype in the same course holds is refused
    When I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    And I click on "New prototype" "link"
    And I choose the parent prototype "python3"
    And I set the following fields to these values:
      | Name | taken_in_c1 |
    And I press "Save as new version"
    Then I should see "is already used by another prototype visible from this course"

  # A site prototype is visible from every course, so a course may not shadow
  # one. python3 is a built-in and so a site prototype.
  Scenario: A name a site prototype holds is refused to a course prototype
    When I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    And I click on "New prototype" "link"
    And I choose the parent prototype "python3"
    And I set the following fields to these values:
      | Name | python3 |
    And I press "Save as new version"
    Then I should see "is already used by a site prototype"

  # And the other way round: a site prototype's name has to be free everywhere,
  # because every course will see it. Only an administrator can make one.
  Scenario: A site prototype cannot take a name a course already uses
    When I log in as "admin"
    And I am on the "qtype_coderunner > prototype library" page
    And I click on "New prototype" "link"
    And I choose the parent prototype "python3"
    And I set the following fields to these values:
      | Name | taken_in_c1 |
    And I press "Save as new version"
    Then I should see "is already used by a prototype in at least one course"

  # The case the rule is drawn for. Neither course can see the other's library,
  # so the same name in both is not ambiguous to anyone.
  Scenario: Two courses may each have a prototype of the same name
    When I am on the "C2" "qtype_coderunner > prototype library" page logged in as teacher1
    And I click on "New prototype" "link"
    And I choose the parent prototype "python3"
    And I set the following fields to these values:
      | Name | taken_in_c1 |
    And I press "Save as new version"
    Then I should not see "already used"
    And I should see "taken_in_c1"
