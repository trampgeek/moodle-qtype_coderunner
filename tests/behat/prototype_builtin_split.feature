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
  # One thing this feature cannot cover, and it is a finding rather than a gap.
  # edit.php's comment says everyone but an administrator should see a built-in
  # read-only, "which they need: choosing a prototype means seeing what it
  # sets". They cannot: the throw a few lines above refuses any non-administrator
  # a site-scoped prototype outright, and every built-in is site-scoped, so the
  # builtinreadonly string is dead. Either the throw should allow viewing and
  # refuse only saving, or the string and the $isbuiltin half of $readonly should
  # go. Awaiting a decision; a scenario cannot assert it either way, because
  # Behat fails any step that lands on a Moodle exception page.
  #
  # split_builtin_test.php pins the mechanism in seven tests, the uuid and the
  # later-release case among them. What is here is the journey: that the split
  # happens when an administrator edits, that both halves then say what they
  # are, and -- the point of the whole arrangement -- that reinstalling the
  # built-ins afterwards leaves the administrator's change standing.

  Background:
    Given the CodeRunner test configuration file is loaded
    # No non-administrator here any more. Two guards, not one, keep them out of
    # a built-in's editor: edit.php requires qtype/coderunner:management in the
    # prototype's own context -- the site course, for every built-in -- and then
    # throws siteprototypesareadminonly for any site-scoped prototype unless the
    # viewer is a site administrator. So there is no user who can reach the page
    # and be shown it read-only, and the builtinreadonly notice is unreachable;
    # see the note in this feature's header.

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
