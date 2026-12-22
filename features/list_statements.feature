Feature: List statements
  Rules:
    - Statements are listed a page at a time, 12 unless asked otherwise and at most 50.
    - Only the filters given narrow the list.

  Scenario: The statements that are not paid yet
    Given the bills service lists a sent statement and has more
    When the owner lists the "SENT" statements of "flat-a"
    Then the statement is listed with its total, when it was sent and its link
    And there is a next page
    And the bills service was asked for 12 "SENT" statements of "flat-a"

  Scenario: Every statement
    Given the bills service lists a sent statement and has more
    When the owner lists every statement
    Then the bills service was asked for 12 statements without a filter

  Scenario Outline: A list that is not valid is not asked for
    When the owner lists statements with <problem>
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | problem               |
      | a status nobody knows |
      | a page of 51          |

  Scenario: The bills service is down
    Given the bills service is down
    When the owner lists the "SENT" statements of "flat-a"
    Then it is refused as "unavailable"
