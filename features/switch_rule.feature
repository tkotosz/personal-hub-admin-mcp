Feature: Switch rule
  Rules:
    - Off: the rule no longer starts. On: it does, and a pause is cleared.

  Scenario Outline: On and off
    Given the automations service saves rules
    When the owner turns the rule "rule-1" <way>
    Then the rule is shown with where to see it
    And the automations service was asked to turn "rule-1" <way>, and nothing else

    Examples:
      | way |
      | on  |
      | off |

  Scenario Outline: A switch that is not valid is not sent
    When the owner turns a rule with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the automations service is asked nothing

    Examples:
      | problem      | field  |
      | no rule      | ruleId |
      | no direction | on     |
      | a text as on | on     |

  Scenario: The rule to turn off is gone
    Given the automations service knows no such rule
    When the owner turns the rule "rule-9" off
    Then it is refused as "not_found", saying "list_rules"

  Scenario: It is not known whether the rule was turned off
    Given the automations service does not confirm it
    When the owner turns the rule "rule-1" off
    Then it is refused as "uncertain", saying "list_rules"
