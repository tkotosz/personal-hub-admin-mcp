Feature: Read a skill
  Rules:
    - The text the owner approved is the skill. A version that waits is given apart, to base a change on, not to follow.
    - A skill never approved has no text to follow.

  Scenario: A skill in force
    Given Brain has the skill "tea" in force
    When I read the skill "tea"
    Then I get its approved text, and nothing that waits
    And Brain was asked for the skill "tea"

  Scenario: A newer version waits
    Given Brain has the skill "tea" in force with a newer version that waits
    When I read the skill "tea"
    Then I get its approved text, and the waiting text apart

  Scenario: Never approved
    Given Brain has the skill "tea" waiting for its first approval
    When I read the skill "tea"
    Then I get no text to follow, and the waiting text apart

  Scenario: Another skill waits to take the name
    Given Brain has the skill "tea" in force, and another that waits to be called "tea"
    When I read the skill "tea"
    Then I get its approved text, and nothing that waits

  Scenario: No such skill
    Given Brain has no such skill
    When I read the skill "coffee"
    Then the skill is refused as "not_found"

  Scenario: No name
    When I read the skill "  "
    Then the skill is refused as "invalid_input"
    And Brain was asked for no skill

  Scenario: Brain gives nothing usable
    Given Brain gives a skill that is odd
    When I read the skill "tea"
    Then the skill is refused as "unavailable"
