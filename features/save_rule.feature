Feature: Save rule
  Rules:
    - Without a rule's ID a new one is made; with it that rule is replaced.
    - A rule with a step that deletes, publishes or sends mail is saved by the owner only.
    - A rule that is not valid is refused with everything wrong in it at once.

  Scenario: A new rule
    Given the automations service saves rules
    When the owner has the rule "Tell me about new ferries" made
    Then the rule is shown with where to see it
    And a new rule was sent with its name and document, and nothing else

  Scenario: A rule is replaced
    Given the automations service saves rules
    When the owner has the rule "rule-1" replaced, without a word when it fails
    Then the rule is shown with where to see it
    And the change of the rule "rule-1" was sent

  Scenario: Only the owner allows a step that can't be taken back
    When the owner has a rule made that sends mail in its second step
    Then it is refused as "invalid_input", saying "Step 2 has allowDestructive"
    And the automations service is asked nothing

  Scenario Outline: A rule that is not valid is not sent
    When the owner has a rule made with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the automations service is asked nothing

    Examples:
      | problem                  | field           |
      | no name                  | name            |
      | a name of 201 characters | name            |
      | no document              | document        |
      | no trigger               | document        |
      | no steps                 | document        |
      | steps by name            | document        |
      | a text about failures    | notifyOnFailure |

  Scenario: Everything wrong in a rule is told at once
    Given the automations service finds 2 things wrong in the rule
    When the owner has the rule "Tell me about new ferries" made
    Then it is refused as "invalid_input", naming both places

  Scenario: The rule to replace is gone
    Given the automations service knows no such rule
    When the owner has the rule "rule-9" replaced, without a word when it fails
    Then it is refused as "not_found", saying "list_rules"

  Scenario: It is not known whether the rule was saved
    Given the automations service does not confirm it
    When the owner has the rule "Tell me about new ferries" made
    Then it is refused as "uncertain", saying "list_rules"
