Feature: Correct bill
  Rules:
    - Only the fields given change.
    - A credit is an amount below zero; every amount is in whole units.
    - A bill in a sent statement stays as it was charged.

  Scenario: A settlement is filled in by hand
    Given the bills service saves corrections
    When the owner corrects "bill-1" to a heating settlement of 0
    Then the corrected bill is shown with the fields corrected
    And the bills service was given only the fields of the heating settlement

  Scenario Outline: A correction that is not valid is not sent
    When the owner corrects "bill-1" with <problem>
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | problem                   |
      | nothing                   |
      | a day that does not exist |
      | half an amount            |
      | an amount too large       |
      | a kind nobody knows       |
      | a currency in words       |

  Scenario: The bill was charged already
    Given the bills service refuses to "correct the bill" with "BILL_IN_SENT_STATEMENT"
    When the owner corrects "bill-1" to a heating settlement of 0
    Then it is refused as "conflict", saying "Read the bill with get_bill"

  Scenario: It is not known whether the correction was saved
    Given the bills service does not confirm to "correct the bill"
    When the owner corrects "bill-1" to a heating settlement of 0
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
