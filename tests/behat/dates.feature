@mod @mod_mexcbt
Feature: MEXCBT test window and retake flag
  In order to give tests on the right day (受検日, SPEC SR-2)
  As a teacher
  I need students to be unable to start a test outside its window

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Hanako    | Sato     | student1@example.com |
      | teacher1 | Taro      | Suzuki   | teacher1@example.com |
    And the following "courses" exist:
      | fullname | shortname |
      | Class 6-1 | C61      |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C61    | student        |
      | teacher1 | C61    | editingteacher |
    And the following config values are set as admin:
      | clientid     | MDAwMDAx                         | mod_mexcbt        |
      | loginurl     | http://127.0.0.1:8301/lti/login  | mod_mexcbt        |
      | redirecturis | http://127.0.0.1:8301/lti/launch | mod_mexcbt        |
      | defaultschoolcode | C113210000010               | ltisource_eportal |

  Scenario: A test that has not opened yet cannot be started
    Given the following "activities" exist:
      | activity | name        | course | timeopen          |
      | mexcbt   | Future test | C61    | ##tomorrow noon## |
    When I am on the "Future test" "mexcbt activity" page logged in as "student1"
    Then I should see "The test window has not opened yet."
    And "Start the test" "link" should not exist

  Scenario: A closed test cannot be started
    Given the following "activities" exist:
      | activity | name        | course | timeclose          |
      | mexcbt   | Closed test | C61    | ##yesterday noon## |
    When I am on the "Closed test" "mexcbt activity" page logged in as "student1"
    Then I should see "The test window has closed."
    And "Start the test" "link" should not exist

  Scenario: An open test shows the launch button
    Given the following "activities" exist:
      | activity | name      | course |
      | mexcbt   | Open test | C61    |
    When I am on the "Open test" "mexcbt activity" page logged in as "student1"
    Then "Start the test" "link" should exist
    And I should see "Retakes are allowed"

  Scenario: A submitted test without retakes cannot be started again
    Given the following "activities" exist:
      | activity | name        | course | allowretake |
      | mexcbt   | Once only   | C61    | 0           |
    And the following "mod_mexcbt > scores" exist:
      | mexcbt    | user     | activityprogress | scoregiven | scoremaximum |
      | Once only | student1 | Completed        | 15         | 20           |
    When I am on the "Once only" "mexcbt activity" page logged in as "student1"
    Then I should see "You have already submitted this test, and retakes are not allowed."
    And I should see "Retakes are not allowed"
