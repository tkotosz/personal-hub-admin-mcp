Feature: Remove item entry
  Rules:
    - One note, page or file is taken off its item; the item stays.

  Scenario: An old note is taken off
    Given the inventory takes entries off
    When the owner takes off the entry "entry-1"
    Then the entry "entry-1" is gone from the item, with where to see it
    And the inventory was asked once

  Scenario: No entry is named
    When the owner takes off the entry ""
    Then it is refused as "invalid_input"
    And the inventory is asked nothing

  Scenario: The entry is not there
    Given the inventory refuses to "take off the entry" with "NOT_FOUND"
    When the owner takes off the entry "entry-9"
    Then it is refused as "not_found", saying "get_item"

  Scenario: It is not known whether it was taken off
    Given the inventory does not confirm to "take off the entry"
    When the owner takes off the entry "entry-1"
    Then it is refused as "uncertain"
    And the inventory was asked once
