Feature: Add purchase
  Rules:
    - An order goes in with its shop, its day and at least one item.
    - Amounts are kept as given, in the owner's currency unless they name another one; nothing is added up.
    - Adding it again makes a second one, so when it is not known whether it was saved, it is looked for first.

  Scenario: An order with two items
    Given the inventory adds orders
    When the owner adds an order of a tent and pegs from "Example Shop"
    Then the order and its item are shown with where to see them
    And the inventory was given the order as it is

  Scenario Outline: An order that is not valid is not sent
    When the owner adds an order with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the inventory is asked nothing

    Examples:
      | problem                     | reason                |
      | no shop                     | shop is required      |
      | no items                    | items is required     |
      | an empty list of items      | 1 to 100 items        |
      | a day that does not exist   | orderedOn must be     |
      | a second item without name  | Item 2: name          |
      | a price in words            | Item 1: price needs   |
      | a page that is none         | orderLink must be     |

  Scenario: The inventory refuses the order
    Given the inventory refuses to "add the order" with "INVALID_WARRANTY"
    When the owner adds an order of a tent and pegs from "Example Shop"
    Then it is refused as "invalid_input", saying "Made up for the test. Correct the request"

  Scenario: It is not known whether the order was saved
    Given the inventory does not confirm to "add the order"
    When the owner adds an order of a tent and pegs from "Example Shop"
    Then it is refused as "uncertain", saying "Look for it with find_items"
    And the inventory was asked once
