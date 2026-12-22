Feature: Draft statement
  Rules:
    - A draft is only a draft: nothing is sent.
    - A bill charges its amount to pay, unless its total is asked for.
    - A property has one statement a month.

  Scenario: The month's draft
    Given the bills service saves drafts
    When the owner drafts the statement of "flat-a" for "2026-12" with a rent, a water bill by its total and a repair
    Then the draft is shown with the total the bills service added up
    And the receipt says "Nothing was sent"
    And the bills service was given the draft with what each bill charges

  Scenario Outline: A draft that is not valid is not saved
    When the owner drafts a statement with <problem>
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | problem                      |
      | no property                  |
      | a month that does not exist  |
      | no bills                     |
      | bills that are no list       |
      | a bill without its name      |
      | a charge nobody knows        |
      | a line without a label       |
      | a line of half an amount     |
      | lines that are no list       |
      | a message that is too long   |

  Scenario: The month has a statement already
    Given the bills service refuses to "save the draft" with "MONTH_TAKEN"
    When the owner drafts the statement of "flat-a" for "2026-12" with a rent, a water bill by its total and a repair
    Then it is refused as "conflict", saying "a draft can be revised"

  Scenario: A bill is not read yet
    Given the bills service refuses to "save the draft" with "BILL_NOT_PARSED"
    When the owner drafts the statement of "flat-a" for "2026-12" with a rent, a water bill by its total and a repair
    Then it is refused as "invalid_input", saying "correct_bill first"

  Scenario: It is not known whether the draft was saved
    Given the bills service does not confirm to "save the draft"
    When the owner drafts the statement of "flat-a" for "2026-12" with a rent, a water bill by its total and a repair
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
