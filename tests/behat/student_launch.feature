@mod @mod_mexcbt @javascript @mod_mexcbt_mock
Feature: Student launches a MEXCBT test (against eportal-mock-mexcbt)
  In order to take a MEXCBT test from the learning e-portal
  As a student
  I need the launch to carry my UUID, full role URIs and the school deployment_id

  # Needs eportal-mock-mexcbt on MEXCBT_MOCK_URL (default http://127.0.0.1:8301), its platform.* config
  # pointing at this site, and the site's curl security allowing the mock
  # (https://github.com/adamjenkins/eportal-mock-mexcbt).

  Background:
    Given the MEXCBT registration points at the mock
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Hanako    | Sato     | student1@example.com |
    And the following "courses" exist:
      | fullname  | shortname |
      | Class 6-1 | C61       |
    And the following "course enrolments" exist:
      | user     | course | role    |
      | student1 | C61    | student |
    And the following "activities" exist:
      | activity | name           | course | targetlinkuri                                                                                                 |
      | mexcbt   | Practice maths | C61    | http://127.0.0.1:8301/ltiDeliveryProvider/DeliveryTool/launch1p3?delivery=http%3A%2F%2Fcbt.mock.local%2Ftao.rdf%23i0001 |

  Scenario: The launch passes every mock check
    Given I am on the "Practice maths" "mexcbt activity" page logged in as "student1"
    When I click on "Start the test" "link"
    And I wait until the page is ready
    Then the MEXCBT mock check report is ok
    And the MEXCBT mock check "sub_uuid" passed
    And the MEXCBT mock check "deployment_matches_login" passed
    And the MEXCBT mock check "roles_classified" passed
    And the MEXCBT mock check "ags_lineitem_present" passed
