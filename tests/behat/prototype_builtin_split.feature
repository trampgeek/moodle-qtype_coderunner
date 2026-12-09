@qtype @qtype_coderunner @javascript @prototypetests @prototypebuiltinsplit
Feature: Edit a built-in question type and still get CodeRunner's updates
  In order to adjust a question type CodeRunner ships
  As a site administrator
  I need my change to stick while later releases go on updating the version
  CodeRunner ships

  # This is the mechanism that keeps a release upgradable, and it is reachable
  # only by editing: the first change to a built-in splits it. The edited row
  # keeps the name, the children and the questions; CodeRunner's own copy moves
  # to a child-of-nothing that keeps the built-in's uuid, which is how
  # install_builtins() finds what to update.
  #
  # The first scenario was unassertable until 9 December: edit.php refused any
  # non-administrator a site-scoped prototype outright, and every built-in is
  # site-scoped, so the builtinreadonly notice could never render. Design section
  # 8 said "Site-level prototypes stay with site administrators" and section 9
  # said the opposite -- that the editor shows a non-admin every field of a site
  # prototype, which its export rule relies on. Section 9 won; the throw is gone,
  # $readonly covers any site prototype a non-administrator opens, and the notice
  # is reachable, which this scenario is here to keep true.
  #
  # split_builtin_test.php pins the mechanism in seven tests, the uuid and the
  # later-release case among them. What is here is the journey: that the split
  # happens when an administrator edits, that both halves then say what they
  # are, and -- the point of the whole arrangement -- that reinstalling the
  # built-ins afterwards leaves the administrator's change standing.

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

  # A teacher may read a built-in but not change it. Reached from their own
  # course's library rather than by a direct address, because the link carries
  # the course the capability is tested in -- a built-in's own scope is the site,
  # where a teacher holds nothing.
  Scenario: A teacher can read a built-in but not change it
    When I am on the "C1" "qtype_coderunner > prototype library" page logged in as teacher1
    And I click on "java_class" "link"
    Then I should see "This is a built-in prototype, shown read-only"
    And I should see "A site administrator can edit it from the site prototypes page"
    And "Save as new version" "button" should not exist

  # The split itself. Only a site administrator, and only from the site
  # prototypes page: edit.php allows it when is_siteadmin() and the page is at
  # site scope.
  Scenario: An administrator's first edit of a built-in splits it
    When I am on the "python3" "qtype_coderunner > prototype" page logged in as "admin"
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('the site adjusted this:', {{ TEST.testcode }})
      """
    And I press "Save as new version"
    Then I should see "This was a built-in prototype"
    And I should see "python3 (stock)"

    # The edited row keeps the plain name and now inherits from the stock copy.
    When I am on the "python3" "qtype_coderunner > prototype" page
    And I expand all fieldsets
    Then I should see "the site adjusted this:" in the ace field "template"
    And the "parentid" select box should contain "python3 (stock)"

  # The stock copy exists to be updated by CodeRunner, so it is not an author's
  # to change -- and the notice says which prototype to change instead.
  Scenario: The stock copy left by a split is read-only
    When I am on the "python3" "qtype_coderunner > prototype" page logged in as "admin"
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('the site adjusted this:', {{ TEST.testcode }})
      """
    And I press "Save as new version"

    When I am on the "python3 (stock)" "qtype_coderunner > prototype" page
    Then I should see "CodeRunner's own copy of a built-in question type"
    And I should see "Further edits or imports of the stock prototype are not allowed"

  # The reason the split exists at all. Reinstalling the built-ins is what a
  # CodeRunner release does to the stock copy, and the administrator's change
  # has to survive it -- otherwise the split has bought nothing.
  Scenario: Reinstalling the built-ins leaves an administrator's change standing
    When I am on the "python3" "qtype_coderunner > prototype" page logged in as "admin"
    And I set the ace field "template" to:
      """
      {{ STUDENT_ANSWER }}

      print('the site adjusted this:', {{ TEST.testcode }})
      """
    And I press "Save as new version"

    When I am on the "qtype_coderunner > prototype library" page
    And I click on "Reinstall built-in types" "link"
    Then I should see "Reinstall CodeRunner's own question types?"
    When I press "Continue"
    Then I should see "Built-in question types:"

    When I am on the "python3" "qtype_coderunner > prototype" page
    And I expand all fieldsets
    Then I should see "the site adjusted this:" in the ace field "template"
