Feature: Use coupon
  In order not to be reminded of a coupon I have used
  As the owner
  I want it marked used

  Rules:
    - The day it was used, today unless said otherwise and never one to come, is written on the coupon beside what it holds; the coupon stays in Brain.
    - Its reminder is withdrawn, an alert that is out with it.
    - Doing it again changes nothing: a coupon already used keeps its day.

  Background:
    Given today is "2026-01-07"
    And Brain has the coupon already, whole

  Scenario: A coupon used today
    When the owner has used the coupon
    Then "2026-01-07" is written on it beside its other properties
    And its reminder is withdrawn
    And I am told it was used on "2026-01-07"

  Scenario: A coupon used on an earlier day
    When the owner has used the coupon on "2026-01-05"
    Then "2026-01-05" is written on it beside its other properties

  Scenario: A coupon already used keeps its day
    Given Brain has the coupon already, used on "2026-01-06"
    When the owner has used the coupon
    Then nothing is written on it
    And its reminder is withdrawn
    And I am told it was used on "2026-01-06"

  Scenario: A coupon without a reminder
    Given the coupon has no reminder
    When the owner has used the coupon
    Then I am told that it had no reminder

  Scenario Outline: What can't be used is refused
    When the owner has used <what>
    Then the coupon is refused as "<kind>" because "<reason>"
    And nothing was changed

    Examples:
      | what                       | kind          | reason                                      |
      | the coupon tomorrow        | invalid_input | today at the latest                         |
      | the coupon on no real day  | invalid_input | usedOn must be a day as YYYY-MM-DD          |
      | something without an id    | invalid_input | Use the exact owner/<uuid> memory ID        |
      | a coupon Brain has not     | not_found     | There is no such coupon                     |
      | a coupon that was deleted  | not_found     | There is no such coupon                     |
      | a note                     | not_found     | There is no such coupon                     |
      | a coupon without its parts | unavailable   | Brain did not give a usable answer          |
      | a coupon Brain can't read  | unavailable   | down                                        |

  Scenario: The coupon can't be marked
    Given marking it used fails
    When the owner has used the coupon
    Then the coupon is refused as "uncertain"
    And its reminder is left alone

  Scenario: The reminder can't be withdrawn
    Given withdrawing the reminder fails
    When the owner has used the coupon
    Then the coupon is refused as "uncertain" because "The coupon is marked used on 2026-01-07, but its reminder could not be withdrawn, so it may still alert."
