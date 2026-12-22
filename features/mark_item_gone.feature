Feature: Mark item gone
  Rules:
    - What the owner no longer has stays in the inventory, with what became of it.
    - A return may carry its refund, a sale what it brought.
    - What is gone already is not marked again.

  Scenario: A sold tent
    Given the inventory marks items gone
    When the owner sold "item-1" on "2026-06-01" for "80.00" "EUR"
    Then the item is shown as sold for "80.00" "EUR"
    And the inventory was given the sale of "item-1" on "2026-06-01" for "80.00" "EUR"

  Scenario Outline: What is not valid is not sent
    When the owner marks "item-1" gone with <problem>
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

    Examples:
      | problem                   |
      | no word on what became    |
      | still in use              |
      | a day that does not exist |
      | a refund without amount   |

  Scenario: It is gone already
    Given the inventory refuses to "mark the item gone" with "ALREADY_GONE"
    When the owner sold "item-1" on "2026-06-01" for "80.00" "EUR"
    Then it is refused as "conflict", saying "in use again in Admin"

  Scenario: It is not known whether it was marked
    Given the inventory does not confirm to "mark the item gone"
    When the owner sold "item-1" on "2026-06-01" for "80.00" "EUR"
    Then it is refused as "uncertain"
    And the inventory was asked once
