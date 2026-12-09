@qtype @qtype_coderunner @javascript @_file_upload @prototypetests @prototypesupportfiles
Feature: Share a support file through a question type
  In order that every question of a type can import the same module
  As a teacher who maintains prototypes
  I need a file attached to the prototype to reach those questions, to survive
  a later version, and a child to say what it inherits rather than repeat it

  # Support files cross the file API and the prototype chain at once, which is
  # why this is worth a browser test: a question's own area, each prototype
  # version's own area, and the merge the chain performs between them. A fault
  # here is silent -- the question simply fails to import something -- and
  # redundant_files.php exists because that has happened.
  #
  # The first scenario is the only proof that matters: a question running code
  # that imports a module it does not itself carry.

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
    # uiplugin "none" keeps the answer box typeable; see prototype_versions.feature.
    And the following "qtype_coderunner > prototypes" exist:
      | name          | course | parent  | iscombinatortemplate | uiplugin | templatefile                   |
      | files_parent  | C1     | python3 | 0                    | none     | prototype_versions_template.py |

  # The file is attached to the prototype, and the question imports it without
  # carrying it. Nothing but a run can show that.
  Scenario: A file on the prototype reaches a question built on it
    When I am on the "files_parent" "qtype_coderunner > prototype" page logged in as teacher1
    And I expand all fieldsets
    And I upload "question/type/coderunner/tests/fixtures/sqrmodule.py" file to "This prototype's own files" filemanager
    And I press "Save as new version"

    And I am on the "Course 1" "core_question > course question bank" page
    And I add a CodeRunner question on "files_parent" filling the form with:
      | name            | Imports the shared module            |
      | id_questiontext | Use the sqr from the attached module |
      | id_testcode_0   | sqr(-11)                             |
      | id_expected_0   | 121                                  |
    And I choose "Preview" action for "Imports the shared module" in the question bank
    And I click on "a[aria-controls='id_attemptoptionsheadercontainer']" "css_element"
    And I set the field "id_behaviour" to "Adaptive mode"
    And I press "id_saverestart"
    And I set the field with xpath "//textarea[contains(@name, 'answer')]" to "from sqrmodule import sqr"
    And I press "Check"
    Then I should see "Passed all tests!"

  # A version that changes something else must not drop the files: a version
  # carries the whole content, so files that are not resubmitted have to be
  # carried forward rather than lost.
  Scenario: A later version that does not touch the files still serves them
    When I am on the "files_parent" "qtype_coderunner > prototype" page logged in as teacher1
    And I expand all fieldsets
    And I upload "question/type/coderunner/tests/fixtures/sqrmodule.py" file to "This prototype's own files" filemanager
    And I press "Save as new version"

    And I am on the "files_parent" "qtype_coderunner > prototype" page
    And I set the following fields to these values:
      | One-line summary | Changed something that is not a file |
    And I press "Save as new version"

    And I am on the "files_parent" "qtype_coderunner > prototype" page
    And I expand all fieldsets
    Then I should see "sqrmodule.py"

  # A child inherits its parent's files and says so, rather than showing an
  # empty box that reads as "no files".
  Scenario: A child says which files it inherits instead of repeating them
    Given I am on the "files_parent" "qtype_coderunner > prototype" page logged in as teacher1
    And I expand all fieldsets
    And I upload "question/type/coderunner/tests/fixtures/sqrmodule.py" file to "This prototype's own files" filemanager
    And I press "Save as new version"

    And I am on the "C1" "qtype_coderunner > prototype library" page
    And I click on "New prototype" "link"
    And I choose the parent prototype "files_parent"
    And I set the following fields to these values:
      | Name | files_child |
    And I press "Save as new version"

    When I am on the "files_child" "qtype_coderunner > prototype" page
    And I expand all fieldsets
    Then I should see "Inherited, and not repeated here"
    And I should see "sqrmodule.py"
