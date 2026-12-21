Feature: Remove filter rule
  Rules:
    - A rule is removed by its ID, and its removal can be undone.
    - What the rule decided before stays decided.

  Scenario: Remove a rule
    Given Brain removes the rule
    When I remove the rule
    Then I see the rule removed with the action of its removal

  Scenario: The rule is not there
    Given Brain does not know the rule
    When I remove the rule
    Then the removal is refused as "not_found"

  Scenario: Something that is no rule ID is not sent
    When I remove the filter rule ""
    Then the removal is refused as "invalid_input"
    And Brain received no removal

  Scenario: Brain does not give the action of the removal
    Given Brain removes the rule without its action
    When I remove the rule
    Then the removal is refused as "uncertain"

  Scenario: Brain could not confirm the removal
    Given Brain could not confirm the removal
    When I remove the rule
    Then the removal is refused as "uncertain"
