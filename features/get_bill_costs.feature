Feature: Get bill costs
  Rules:
    - The totals are the bills service's own, each currency on its own, by month unless asked otherwise.
    - The bills missing from the totals are counted.

  Scenario: What the utilities cost by type
    Given the bills service adds up the costs
    When the owner asks for the costs from "2026-01" to "2026-12" by "TYPE"
    Then the costs are shown per group and overall in "HUF" and "EUR"
    And 2 bills are not counted and 1 waits for its place
    And the bills service was asked for "2026-01" to "2026-12" by "TYPE"

  Scenario: By month when nothing else is asked for
    Given the bills service adds up the costs
    When the owner asks for the costs from "2026-12" to "2026-12"
    Then the bills service was asked for "2026-12" to "2026-12" by "MONTH"

  Scenario Outline: Costs that can't be asked for
    When the owner asks for the costs from "<from>" to "<to>" by "<group>"
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | from    | to      | group |
      | 2026-02 | 2026-01 | MONTH |
      | 2026-00 | 2026-01 | MONTH |
      | 2026-01 | 2026    | MONTH |
      | 2026-01 | 2026-02 | DAY   |

  Scenario: The costs come back incomplete
    Given the bills service leaves out the totals
    When the owner asks for the costs from "2026-12" to "2026-12"
    Then it is refused as "unavailable"

  Scenario: The bills service is down
    Given the bills service is down
    When the owner asks for the costs from "2026-12" to "2026-12"
    Then it is refused as "unavailable"
