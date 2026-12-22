Feature: Get statement
  Rules:
    - A statement is shown with what each bill charges and the total, as the bills service adds it up.

  Scenario: What the message is written from
    Given the bills service has the draft statement "statement-1"
    When the owner reads the statement "statement-1"
    Then the statement is shown with its bills, lines, subtotals, total and message
    And the bills service was asked for the statement "statement-1"

  Scenario: No such statement
    Given the bills service has no statement of that name
    When the owner reads the statement "statement-9"
    Then it is refused as "not_found", saying "Find its current ID"

  Scenario: No statement named
    When the owner reads the statement " "
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

  Scenario: The bills service is down
    Given the bills service is down
    When the owner reads the statement "statement-1"
    Then it is refused as "unavailable"
