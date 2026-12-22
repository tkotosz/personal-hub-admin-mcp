Feature: List item categories
  Rules:
    - The categories and the places in use are given with how many items each has, so that a name is used again.

  Scenario: The names in use
    Given the inventory has the category "Camping" and items in the "attic"
    When the owner asks which categories and places there are
    Then "Camping" and the "attic" are listed with their items

  Scenario: Half an answer is no answer
    Given the inventory gives the categories without the places
    When the owner asks which categories and places there are
    Then it is refused as "unavailable"

  Scenario: The inventory is down
    Given the inventory is down
    When the owner asks which categories and places there are
    Then it is refused as "unavailable"
