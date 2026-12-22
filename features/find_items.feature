Feature: Find items
  Rules:
    - Every word counts, and only the filters given narrow the list.
    - Only things still in use are found, unless the owner asks for what is gone or for everything.
    - Items are listed a page at a time, 20 unless asked otherwise and at most 50, with how many there are in all.

  Scenario: Things still in use are found by words
    Given the inventory finds two tents and has more
    When the owner looks for "green tent"
    Then both tents are listed with their price, their order and where to see them
    And there is a next page
    And the inventory was asked for 20 items in use with the words "green tent"

  Scenario: The next page of what is gone from the attic
    Given the inventory finds its last tent
    When the owner looks for 5 gone items of "category-1" in the "attic" from the page "page-2"
    Then there is no next page
    And the inventory was asked for 5 gone items of "category-1" in the "attic" from the page "page-2"

  Scenario Outline: A search that is not valid is not asked for
    When the owner looks for items with <problem>
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

    Examples:
      | problem                     |
      | only spaces as words        |
      | a status nobody knows       |
      | a page of 0                 |
      | a page of 51                |
      | an empty page to start from |

  Scenario: The inventory is down
    Given the inventory is down
    When the owner looks for "green tent"
    Then it is refused as "unavailable"
