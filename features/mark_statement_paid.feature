Feature: Mark statement paid
  Rules:
    - Only a sent statement is paid.

  Scenario: The tenant paid
    Given the bills service marks statements paid
    When the owner says "statement-1" was paid
    Then the statement is shown as paid

  Scenario: It was not sent yet
    Given the bills service refuses to "mark the statement paid" with "NOT_SENT"
    When the owner says "statement-1" was paid
    Then it is refused as "conflict", saying "tell the owner its status"

  Scenario: No statement named
    When the owner says " " was paid
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

  Scenario: It is not known whether it was marked
    Given the bills service does not confirm to "mark the statement paid"
    When the owner says "statement-1" was paid
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
