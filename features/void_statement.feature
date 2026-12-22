Feature: Void statement
  Rules:
    - A sent or paid statement is voided; its bills are free again and its month can have a new one.

  Scenario: A mistake in a sent statement
    Given the bills service voids statements
    When the owner voids "statement-1"
    Then the statement is shown as void
    And the receipt says "can have a new statement"

  Scenario: It is void already
    Given the bills service refuses to "void the statement" with "NOT_SENT"
    When the owner voids "statement-1"
    Then it is refused as "conflict", saying "tell the owner its status"

  Scenario: No statement named
    When the owner voids " "
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

  Scenario: It is not known whether it was voided
    Given the bills service does not confirm to "void the statement"
    When the owner voids "statement-1"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
