@mod @mod_mexcbt @javascript @mod_mexcbt_mock
Feature: Teacher adds a MEXCBT test through Deep Linking (against eportal-mock-mexcbt)
  In order to give my class a MEXCBT test
  As a teacher
  I need to choose the test in MEXCBT from "Add an activity"

  Background:
    Given the MEXCBT registration points at the mock
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | teacher1 | Taro      | Suzuki   | teacher1@example.com |
    And the following "courses" exist:
      | fullname  | shortname |
      | Class 6-1 | C61       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher1 | C61    | editingteacher |

  Scenario: Choosing a test in MEXCBT creates the activity
    Given I am on the "Class 6-1" "course" page logged in as "teacher1"
    And I turn editing mode on
    And I add a "MEXCBT" to section "1" using the activity chooser
    And I press "Open MEXCBT"
    And I wait until the page is ready
    Then the MEXCBT mock check "dl_accept_types" passed
    And the MEXCBT mock check "dl_targets_window" passed
    And the MEXCBT mock check "dl_data_present" passed
    # The mock's test picker: choose the first configured test and return it.
    When I click on "全国学力・学習状況調査 練習 小6 算数" "checkbox"
    And I press "選択したテストを追加"
    And I wait until the page is ready
    Then I should see "MEXCBT tests added: 1"
    And the field "Name" matches value "全国学力・学習状況調査 練習 小6 算数"
