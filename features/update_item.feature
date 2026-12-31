Feature: Update item
  Rules:
    - What is not mentioned stays as it is.
    - What is given as nothing is cleared.

  Scenario: One thing changes, another is cleared
    Given the inventory changes items
    When the owner moves "item-1" to the "garage" and clears its price
    Then the item is shown with its price, its order and where to see it
    And the inventory was given the "garage" and a cleared price for "item-1", and nothing else

  Scenario: An item is taken off its order
    Given the inventory changes items
    When the owner takes "item-1" off its order
    Then the inventory was given only a cleared order for "item-1"

  Scenario: An item is weighed, and its official page taken off
    Given the inventory changes items
    When the owner weighs "item-1" at 1450 grams and takes off its official page
    Then the inventory was given only 1450 grams and no official page for "item-1"

  Scenario Outline: A change that is not valid is not sent
    When the owner changes "item-1" with <problem>
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

    Examples:
      | problem                   |
      | nothing                   |
      | a day that does not exist |
      | an amount below zero      |
      | an empty order            |
      | a weight of nobody        |

  Scenario: No item is named
    When the owner changes "" with nothing
    Then it is refused as "invalid_input", saying "itemId"

  Scenario: The item is not there
    Given the inventory refuses to "change the item" with "NOT_FOUND"
    When the owner takes "item-9" off its order
    Then it is refused as "not_found", saying "find_items"

  Scenario: It is not known whether the change was saved
    Given the inventory does not confirm to "change the item"
    When the owner takes "item-1" off its order
    Then it is refused as "uncertain", saying "get_item"
    And the inventory was asked once
