Feature: Get billing month
  Rules:
    - The month is the one the statements are sent in; each property is shown with what goes into its statement.
    - A property has a tenant when it has a rent running in the month.
    - Bills already passed on, or that can't go in a statement yet, are not among the waiting bills.
    - A bill without its place or its fields is a problem bill, whichever month it is for.
    - A void statement does not count: its month is free again.
    - What was not looked at is said, never left out silently.

  Background:
    Given the month's records of two properties, "Flat A" with a tenant and "Flat B" without one

  Scenario: What goes into the December statements
    When the owner asks for the billing month "2026-12"
    Then "Flat A" has a tenant and "Flat B" has none
    And "Flat A" has the rent of 90000 and the common cost of 11000 running
    And the bills waiting for "Flat A" are "water-oct"
    And no bills wait for "Flat B"
    And the problem bills are "unassigned-1", "unreadable-1"
    And everything was looked at

  Scenario: A recurring bill comes to what it does in the month asked for
    When the owner asks for the billing month "2027-02"
    Then "Flat A" has the rent of 95000 and the common cost of 11000 running

  Scenario: This month's statement and the one before it
    When the owner asks for the billing month "2026-12"
    Then the statement of "Flat A" is "december" and the previous one is "november"

  Scenario: A later month's statement is neither
    When the owner asks for the billing month "2026-11"
    Then the statement of "Flat A" is "november" and the previous one is "october"

  Scenario: There are more bills than one page
    Given there are more waiting bills than one page
    When the owner asks for the billing month "2026-12"
    Then it says that "There are more bills than listed here"

  Scenario: Older statements that make no difference are not mentioned
    Given there are older statements
    When the owner asks for the billing month "2026-12"
    Then everything was looked at

  Scenario: An older statement that could be the previous one is mentioned
    Given there are older statements
    When the owner asks for the billing month "2026-10"
    Then it says that "Older statements were not looked at"

  Scenario Outline: A month that is not valid
    When the owner asks for the billing month "<month>"
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | month      |
      | 2026-13    |
      | 2026-12-01 |
      | december   |

  Scenario: The records come back incomplete
    Given the bills service leaves out the statements
    When the owner asks for the billing month "2026-12"
    Then it is refused as "unavailable"

  Scenario: The bills service is down
    Given the bills service is down
    When the owner asks for the billing month "2026-12"
    Then it is refused as "unavailable"
