Feature: List orders
  Rules:
    - The open orders are given, all of them and in the inventory's order, unless the closed ones are asked for.
    - With the open ones comes how many mails wait to be read: more may come of them.
    - Closed orders are listed a page at a time, 20 unless asked otherwise and at most 50.
    - Each order names its things, its parcels with what is needed to pick them up, its mails, and where to see it.

  Scenario: What the owner waits for
    Given the inventory has a tent to pick up and a parcel of an unknown order, with 2 mails not read yet
    When the owner asks what is still to come
    Then the tent is listed with its parcel, its pickup code and its mail
    And the parcel is listed with the order it may belong to
    And 2 mails wait to be read
    And only the open orders were asked for

  Scenario: Nothing is on its way
    Given the inventory has no open order
    When the owner asks what is still to come
    Then no order is listed
    And 0 mails wait to be read

  Scenario: The closed orders
    Given the inventory has 30 closed orders
    When the owner asks for the closed orders
    Then the tent is listed as put away with its purchase
    And there is a next page
    And 20 closed orders were asked for

  Scenario: The next page of the closed orders
    Given the inventory has 30 closed orders
    When the owner asks for 5 closed orders from the page "page-2"
    Then 5 closed orders were asked for from the page "page-2"

  Scenario Outline: What is not valid is not asked for
    When the owner asks for orders with <problem>
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

    Examples:
      | problem                     |
      | a closed that is a word     |
      | a page of 0                 |
      | a page of 51                |
      | an empty page to start from |

  Scenario Outline: The inventory does not answer as it should
    Given the inventory <trouble>
    When the owner asks what is still to come
    Then it is refused as "unavailable"

    Examples:
      | trouble                                |
      | is down                                |
      | gives no list of orders                |
      | does not say how many mails wait       |

  Scenario: The inventory is down for the closed orders
    Given the inventory is down
    When the owner asks for the closed orders
    Then it is refused as "unavailable"
