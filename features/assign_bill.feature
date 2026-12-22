Feature: Assign bill
  Rules:
    - A bill goes to exactly one place: a property, or the owner's own.
    - A bill in a statement of another place stays where it is.

  Scenario: The bill is of a property
    Given the bills service puts bills where it is told
    When the owner gives "bill-1" to the property "flat-a"
    Then the bill is shown at its new place
    And the bills service was told to give "bill-1" to the property "flat-a"

  Scenario: The bill is the owner's own
    Given the bills service puts bills where it is told
    When the owner keeps "bill-1" as their own
    Then the bills service was told to keep "bill-1" as the owner's own

  Scenario Outline: Not exactly one place
    When the owner gives "bill-1" to <places>
    Then it is refused as "invalid_input", saying "exactly one"
    And the bills service is asked nothing

    Examples:
      | places                       |
      | no place                     |
      | a property and their own     |
      | not their own and no other   |

  Scenario: The bill is in a statement
    Given the bills service refuses to "assign the bill" with "BILL_IN_STATEMENT"
    When the owner gives "bill-1" to the property "flat-a"
    Then it is refused as "conflict", saying "Read the bill with get_bill"

  Scenario: It is not known whether the bill was moved
    Given the bills service does not confirm to "assign the bill"
    When the owner gives "bill-1" to the property "flat-a"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
