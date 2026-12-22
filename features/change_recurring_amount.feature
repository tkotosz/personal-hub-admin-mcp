Feature: Change recurring amount
  Rules:
    - The new amount applies from a month on; the earlier amounts are kept.
    - Bills already made keep their amount.

  Scenario: The rent goes up
    Given the bills service changes recurring amounts
    When the owner changes "rent-1" to 95000 from "2027-02"
    Then the recurring bill is shown with both of its amounts
    And the receipt says "Bills already made keep their amount"
    And the bills service was given 95000 from "2027-02" for "rent-1"

  Scenario Outline: A change that is not valid is not sent
    When the owner changes "rent-1" to <amount> from "<month>"
    Then it is refused as "invalid_input"
    And the bills service is asked nothing

    Examples:
      | amount | month   |
      | -1     | 2027-02 |
      | 95000  | 2027-14 |

  Scenario: No such recurring bill
    Given the bills service refuses to "change the amount" with "NOT_FOUND"
    When the owner changes "rent-1" to 95000 from "2027-02"
    Then it is refused as "not_found", saying "Find its current ID"

  Scenario: It is not known whether the amount was changed
    Given the bills service does not confirm to "change the amount"
    When the owner changes "rent-1" to 95000 from "2027-02"
    Then it is refused as "uncertain", saying "before retrying"
    And the bills service was asked once
