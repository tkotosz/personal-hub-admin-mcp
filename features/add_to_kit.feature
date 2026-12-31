Feature: Add to kit
  Rules:
    - One more thing goes into a group of a kit, the rest stays as it is.
    - It is an item by its ID, or a thing in words by its name.

  Scenario: The new stove
    Given the inventory adds to kits
    When the owner adds the item "item-7" to "Kitchen" of the kit "kit-1"
    Then the kit is shown whole, with its bags, its groups and where to see it
    And the inventory was given only the item "item-7" for "Kitchen" of "kit-1"

  Scenario: Something that is not in the inventory
    Given the inventory adds to kits
    When the owner adds 2 "Bars" of 60 grams each to "Food" of the kit "kit-1"
    Then the inventory was given 2 "Bars" of 60 grams each for "Food" of "kit-1"

  Scenario Outline: What is not valid is not sent
    When the owner adds to a kit with <problem>
    Then it is refused as "invalid_input", saying "<said>"
    And the inventory is asked nothing

    Examples:
      | problem            | said                                  |
      | no kit             | kitId is required.                    |
      | no group           | group is required.                    |
      | nothing            | The thing needs an itemId, or a name  |
      | none of it         | The thing: quantity must be           |

  Scenario: It is in the kit already
    Given the inventory refuses to "add to the kit" with "ALREADY_IN_KIT"
    When the owner adds the item "item-7" to "Kitchen" of the kit "kit-1"
    Then it is refused as "conflict", saying "Look at the kit with list_kits."

  Scenario: It is not known whether it was added
    Given the inventory does not confirm to "add to the kit"
    When the owner adds the item "item-7" to "Kitchen" of the kit "kit-1"
    Then it is refused as "uncertain", saying "list_kits"
    And the inventory was asked once
