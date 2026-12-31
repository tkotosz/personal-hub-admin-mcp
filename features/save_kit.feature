Feature: Save kit
  Rules:
    - A kit is written whole: what is left out is not in it.
    - A change needs the version the kit was read with, so that a change made in between is not lost.
    - A line is an item by its ID, or a thing in words by its name.
    - What the inventory refuses is said with its place in the kit.

  Scenario: A new kit
    Given the inventory saves kits
    When the owner writes the new kit "Weekend"
    Then the kit is shown whole, with its bags, its groups and where to see it
    And the inventory was given the whole kit "Weekend" as a new one

  Scenario: A kit is changed
    Given the inventory saves kits
    When the owner changes version 4 of the kit "kit-1" to "Weekend"
    Then the inventory was given the whole kit "Weekend" for version 4 of "kit-1"

  Scenario: Only a name
    Given the inventory saves kits
    When the owner writes a kit with only the name "Weekend"
    Then the inventory was given only the name "Weekend"

  Scenario Outline: A kit that is not valid is not sent
    When the owner writes a kit with <problem>
    Then it is refused as "invalid_input", saying "<said>"
    And the inventory is asked nothing

    Examples:
      | problem                      | said                                          |
      | no name                      | name is required.                             |
      | an ID and no version         | needs the kitId and the version               |
      | a version and no ID          | needs the kitId and the version               |
      | an empty ID                  | kitId must be 1 to 200                        |
      | version 0                    | version must be                               |
      | a line of nothing            | groups 1: lines 2 needs an itemId, or a name  |
      | a bag of 0 liters            | bags 1: liters must be a number above 0       |
      | a fact without a value       | facts 1: value is required.                   |

  Scenario: It was changed since it was read
    Given the inventory refuses to "save the kit" with "KIT_CHANGED"
    When the owner changes version 4 of the kit "kit-1" to "Weekend"
    Then it is refused as "conflict", saying "Read it again with list_kits"

  Scenario: One of its items is not there
    Given the inventory refuses to "save the kit" with "NO_SUCH_ITEM"
    When the owner writes the new kit "Weekend"
    Then it is refused as "not_found", saying "(NO_SUCH_ITEM at id): Made up for the test. Find the ID"

  Scenario: The kit is not there
    Given the inventory refuses to "save the kit" with "NOT_FOUND"
    When the owner changes version 4 of the kit "kit-9" to "Weekend"
    Then it is refused as "not_found", saying "Find its current ID with list_kits."

  Scenario: It is not known whether the kit was saved
    Given the inventory does not confirm to "save the kit"
    When the owner writes the new kit "Weekend"
    Then it is refused as "uncertain", saying "list_kits"
    And the inventory was asked once
