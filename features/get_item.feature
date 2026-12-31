Feature: Get item
  Rules:
    - An item is given with its order, the order's papers and other items, and its own notes, pages and files.
    - The kits it is taken along in are named with it.
    - The memory that points to the item is named with it: what is going on with the item is kept there.
    - The item is given even when the brain does not answer: its memory is then not known, which is not the same as none.

  Scenario: Everything about an item, and its memory
    Given the inventory has the item "item-1"
    And the brain has a memory of the item
    When the owner opens the item "item-1"
    Then the item is shown with its order, the order's papers and its other item
    And its note and its file are shown with their IDs
    And it is said to be in the kit "Weekend"
    And its memory is "FOUND", named with where to see it
    And the brain was asked for the memory of "item-1"

  Scenario Outline: No memory to write to
    Given the inventory has the item "item-1"
    And the brain <answer>
    When the owner opens the item "item-1"
    Then the item is shown with its order, the order's papers and its other item
    And its memory is "<state>"

    Examples:
      | answer                          | state     |
      | has no memory of the item       | NONE      |
      | is down                         | NOT_KNOWN |
      | gives an answer without memory  | NOT_KNOWN |
      | names a memory that cannot be   | NOT_KNOWN |

  Scenario: The memory was deleted
    Given the inventory has the item "item-1"
    And the brain has a deleted memory of the item
    When the owner opens the item "item-1"
    Then its memory is "DELETED", named with where to see it

  Scenario: An item added without an order
    Given the inventory has the item "item-1" without an order
    When the owner opens the item "item-1"
    Then the item is shown without an order

  Scenario: Nobody weighed it and it has no official page
    Given the inventory has the item "item-1" without a weight
    When the owner opens the item "item-1"
    Then it has no weight, no official page and no kit

  Scenario: There is no such item
    Given the inventory has no such item
    When the owner opens the item "item-9"
    Then it is refused as "not_found", saying "find_items"
    And the inventory was asked once

  Scenario: No item is named
    When the owner opens the item ""
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

  Scenario: The inventory is down
    Given the inventory is down
    When the owner opens the item "item-1"
    Then it is refused as "unavailable"
