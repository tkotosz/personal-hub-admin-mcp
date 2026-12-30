Feature: Add bill
  Rules:
    - A bill with no PDF is entered by hand: what it is for, its usage period and its amount.
    - It goes to exactly one place: a property, or the owner's own.
    - Its photo, when there is one, is its document.

  Scenario: A share of a shared cost, with the photo of the note
    Given the bills service adds bills
    When the owner adds a heating share of 9000 for the property "flat-a" with the photo "photo-1"
    Then the added bill is shown
    And the bills service was given the heating share of 9000 for "flat-a" with the photo "photo-1"

  Scenario: A bill of the owner's own, in another currency
    Given the bills service adds bills
    When the owner adds a yearly subscription of 60 EUR as their own
    Then the bills service was given the yearly subscription of 60 EUR as the owner's own

  Scenario Outline: A bill that is not valid is not sent
    When the owner adds a bill with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the bills service is asked nothing

    Examples:
      | problem                    | reason                 |
      | no place                   | exactly one            |
      | a property and their own   | exactly one            |
      | not their own and no other | exactly one            |
      | no type                    | type is required       |
      | nothing it is for          | label is required      |
      | no first day               | periodFrom is required |
      | no last day                | periodTo is required   |
      | no amount                  | amount is required     |
      | a type nobody knows        | type must be one of    |
      | a day that does not exist  | valid day              |
      | half an amount             | whole number           |
      | a currency in words        | currency code          |

  Scenario: The photo waits to be read in as a bill
    Given the bills service refuses to "add the bill" with "DOCUMENT_IN_IMPORT"
    When the owner adds a heating share of 9000 for the property "flat-a" with the photo "photo-1"
    Then it is refused as "invalid_input", saying "bills/photos/"

  Scenario: It is not known whether the bill was saved
    Given the bills service does not confirm to "add the bill"
    When the owner adds a heating share of 9000 for the property "flat-a" with the photo "photo-1"
    Then it is refused as "uncertain", saying "Look for it with list_bills"
    And the bills service was asked once
