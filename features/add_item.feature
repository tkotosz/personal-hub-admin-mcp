Feature: Add item
  Rules:
    - Only its name is needed; what is not said about it is left out.
    - It can go on an order that is there already.
    - Adding it again makes a second one, so when it is not known whether it was saved, it is looked for first.

  Scenario: A gift from years ago
    Given the inventory adds items
    When the owner adds a tent they got as a gift in "2019"
    Then the item is shown with its price, its order and where to see it
    And the inventory was given only what was said about the gift from "2019"

  Scenario: One more item of an order
    Given the inventory adds items
    When the owner adds a tent to the order "order-1"
    Then the inventory was given the tent for the order "order-1"

  Scenario: What the owner weighed, thinks of it, and its maker's page
    Given the inventory adds items
    When the owner adds a tent of 1450 grams, "Stands in any wind.", with its maker's page
    Then the inventory was given the tent of 1450 grams, "Stands in any wind.", with its maker's page

  Scenario Outline: An item that is not valid is not sent
    When the owner adds a tent with <problem>
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

    Examples:
      | problem                 |
      | no name                 |
      | an empty order          |
      | a month that is none    |
      | none of it              |
      | a weight of nothing     |
      | an official page that is none |

  Scenario: The order is not there
    Given the inventory refuses to "add the item" with "NOT_FOUND"
    When the owner adds a tent to the order "order-9"
    Then it is refused as "not_found", saying "Nothing was changed"

  Scenario: It is not known whether the item was saved
    Given the inventory does not confirm to "add the item"
    When the owner adds a tent to the order "order-1"
    Then it is refused as "uncertain", saying "before trying again"
    And the inventory was asked once
