Feature: Try rule
  Rules:
    - Nothing a rule would do is done.
    - A rule that is not valid is refused with everything wrong in it at once.

  Scenario: What a rule would do with an event
    Given the automations service tries a rule
    When the owner tries a rule with an event, a made-up result and a moment
    Then what each step would do is shown
    And the automations service was asked to try exactly that

  Scenario: A rule started by hand
    Given the automations service tries a rule
    When the owner tries a rule with inputs
    Then the automations service was asked to try it with those inputs

  Scenario: A rule may hold a step only the owner can save
    Given the automations service tries a rule
    When the owner tries a rule that sends mail
    Then what each step would do is shown

  Scenario: Everything wrong is told at once
    Given the automations service finds 2 things wrong in the rule
    When the owner tries a rule with inputs
    Then it is refused as "invalid_input", naming both places

  Scenario Outline: A trial that is not valid is not sent
    When the owner tries a rule that has <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the automations service is asked nothing

    Examples:
      | problem           | field    |
      | no document       | document |
      | no steps          | document |
      | a list as event   | event    |
      | a text as inputs  | inputs   |
      | a list of results | results  |
      | only a month      | at       |

  Scenario Outline: No usable answer about the trial
    Given the automations service <problem>
    When the owner tries a rule with inputs
    Then it is refused as "unavailable", saying "<hint>"

    Examples:
      | problem              | hint                |
      | is down              | could not           |
      | gives another answer | automations service |
