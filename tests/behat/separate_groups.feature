@mod @mod_mexcbt
Feature: MEXCBT results respect separate groups
  In order to keep each class's results to its own teachers
  As a non-editing teacher limited to my group
  I need the results list to show only the students in my groups

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Hanako    | Sato     | student1@example.com |
      | student2 | Jiro      | Tanaka   | student2@example.com |
      | teacher1 | Taro      | Suzuki   | teacher1@example.com |
      | teacher2 | Yoko      | Ito      | teacher2@example.com |
    And the following "courses" exist:
      | fullname  | shortname | groupmode |
      | Class 6-1 | C61       | 1         |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C61    | student        |
      | student2 | C61    | student        |
      | teacher1 | C61    | editingteacher |
      | teacher2 | C61    | teacher        |
    And the following "groups" exist:
      | name    | course | idnumber |
      | Group A | C61    | GA       |
      | Group B | C61    | GB       |
    And the following "group members" exist:
      | user     | group |
      | student1 | GA    |
      | teacher2 | GA    |
      | student2 | GB    |
    And the following "activities" exist:
      | activity | name           | course |
      | mexcbt   | Practice maths | C61    |

  Scenario: A non-editing teacher sees only the students of their own group
    When I am on the "Practice maths" "mexcbt activity" page logged in as "teacher2"
    Then I should see "Hanako Sato"
    And I should not see "Jiro Tanaka"

  Scenario: A teacher who can access all groups sees every student
    When I am on the "Practice maths" "mexcbt activity" page logged in as "teacher1"
    Then I should see "Hanako Sato"
    And I should see "Jiro Tanaka"
