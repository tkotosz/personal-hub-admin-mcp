Feature: Get rule
  Rules:
    - A rule is given with what starts it, its steps and its latest runs.

  Scenario: What a rule does and did
    Given the automations service has the rule "Tell me about new ferries", and more of them
    When the owner opens the rule "rule-1"
    Then the whole rule "Tell me about new ferries" is shown with its latest run
    And the automations service was asked for the rule "rule-1"

  Scenario: A rule that does not exist
    Given the automations service knows no such rule
    When the owner opens the rule "rule-9"
    Then it is refused as "not_found", saying "list_rules"

  Scenario: No rule named
    When the owner opens a rule without naming it
    Then it is refused as "invalid_input", saying "ruleId"
    And the automations service is asked nothing
