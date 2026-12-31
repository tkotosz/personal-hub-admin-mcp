Feature: List kits
  Rules:
    - All kits are given in short, each with what it weighs; one asked for by its ID is given whole.
    - The sums are the inventory's own, with how many lines have no weight.
    - A kit given whole has the version and the item IDs that are needed to change it.

  Scenario: What the owner takes along
    Given the inventory has the kits "Weekend" and "Long bike"
    When the owner asks for their kits
    Then "Weekend" is listed with what it weighs in summer and in winter
    And "Long bike" is listed with the bike it describes
    And the kits were asked for in short

  Scenario: No kit yet
    Given the inventory has no kit
    When the owner asks for their kits
    Then no kit is listed

  Scenario: One kit whole
    Given the inventory has the kit "Weekend"
    When the owner opens the kit "kit-1"
    Then the kit is shown whole, with its bags, its groups and where to see it
    And the kit "kit-1" was asked for whole

  Scenario: There is no such kit
    Given the inventory has no such kit
    When the owner opens the kit "kit-9"
    Then it is refused as "not_found", saying "list_kits"

  Scenario: No kit is named
    When the owner opens the kit ""
    Then it is refused as "invalid_input", saying "kitId"
    And the inventory is asked nothing

  Scenario: The inventory gives no list
    Given the inventory gives no list of kits
    When the owner asks for their kits
    Then it is refused as "unavailable"

  Scenario Outline: The inventory is down
    Given the inventory is down
    When the owner <asks>
    Then it is refused as "unavailable"

    Examples:
      | asks                   |
      | asks for their kits    |
      | opens the kit "kit-1"  |
