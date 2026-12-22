Feature: Load the mind
  Rules:
    - The rules are given in full, the skills by name with when each is used.
    - Of those only what the owner approved is given; what waits is counted, and named nowhere.
    - A newer version that waits is mentioned, not shown.
    - The memories that proved most useful are given apart, as knowledge: the most useful first, and it is said of which there is more to read.

  Scenario: The rules and the skills in force
    Given Brain has a rule in force and a skill in force
    When I load the mind
    Then I get the rule in full and the skill with when it is used
    And nothing waits for the owner

  Scenario: What the owner has not approved is only counted
    Given Brain has a rule and a skill that wait for their first approval
    When I load the mind
    Then I get no rule and no skill
    And 2 wait for the owner

  Scenario: A newer version waits
    Given Brain has a skill in force with a newer version that waits
    When I load the mind
    Then the skill is listed as approved, with a newer version waiting
    And 1 waits for the owner

  Scenario: The memories that proved most useful are knowledge, not rules
    Given Brain has two memories in the core, one of them cut short
    When I load the mind
    Then I get both as knowledge, the most useful first
    And I get no rule and no skill

  Scenario: An empty mind
    Given Brain has no guidance
    When I load the mind
    Then I get no rule and no skill
    And I get no knowledge
    And nothing waits for the owner

  Scenario Outline: Brain gives nothing usable
    Given Brain gives <answer> for the mind
    When I load the mind
    Then the mind is refused as "unavailable"

    Examples:
      | answer              |
      | no answer           |
      | skills that are odd |
      | a row that is odd   |
      | no core             |
      | a core that is odd  |
