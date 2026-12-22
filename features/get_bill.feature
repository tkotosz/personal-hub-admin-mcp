Feature: Get bill
  Rules:
    - A bill is shown with everything found on it, and why it waits for its place or its fields.

  Scenario: A bill that could not be read
    Given the bills service has the unreadable bill "bill-1"
    When the owner reads the bill "bill-1"
    Then the bill is shown with its reason, its numbers and its place-of-use address
    And the bills service was asked for the bill "bill-1"

  Scenario: No such bill
    Given the bills service has no bill of that name
    When the owner reads the bill "bill-9"
    Then it is refused as "not_found", saying "Find its current ID"

  Scenario: No bill named
    When the owner reads the bill " "
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

  Scenario: The bills service is down
    Given the bills service is down
    When the owner reads the bill "bill-1"
    Then it is refused as "unavailable"
