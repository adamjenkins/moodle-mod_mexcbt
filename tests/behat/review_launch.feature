@mod @mod_mexcbt @javascript @mod_mexcbt_mock
Feature: Teacher opens a MEXCBT test review (against eportal-mock-mexcbt)
  In order to look at a student's answers in MEXCBT (テスト結果レビュー)
  As a teacher
  I need a review launch carrying for_user_id and for_roles

  Background:
    Given the MEXCBT registration points at the mock
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | student1 | Hanako    | Sato     | student1@example.com |
      | teacher1 | Taro      | Suzuki   | teacher1@example.com |
    And the following "courses" exist:
      | fullname  | shortname |
      | Class 6-1 | C61       |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C61    | student        |
      | teacher1 | C61    | editingteacher |
    And the following "activities" exist:
      | activity | name           | course | reviewable | reviewstatuses      | reviewurl                                                                                               | reviewcustom                                           |
      | mexcbt   | Practice maths | C61    | 1          | Submitted,Completed | http://127.0.0.1:8301/ltiTestReview/ReviewTool/launch1p3?delivery=http%3A%2F%2Fcbt.mock.local%2Ftao.rdf%23i0001 | {"custom_show_score":true,"custom_show_correct":true} |

  Scenario: No review link before the student has submitted
    When I am on the "Practice maths" "mexcbt activity" page logged in as "teacher1"
    Then I should see "Sato"
    And "Open test review" "link" should not exist

  Scenario: The review launch passes the mock checks
    Given I am on the "Practice maths" "mexcbt activity" page logged in as "student1"
    And I click on "Start the test" "link"
    And I wait until the page is ready
    And I log out
    # The student's UUID now exists; the review needs a Completed result.
    And the following "mod_mexcbt > scores" exist:
      | mexcbt         | user     | activityprogress | scoregiven | scoremaximum |
      | Practice maths | student1 | Completed        | 18         | 20           |
    When I am on the "Practice maths" "mexcbt activity" page logged in as "teacher1"
    And I click on "Open test review" "link"
    And I wait until the page is ready
    Then the MEXCBT mock check report is ok
    And the MEXCBT mock check "review_for_user_id" passed
    And the MEXCBT mock check "review_for_roles" passed
