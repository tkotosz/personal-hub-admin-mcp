Feature: Answer review
  Rules:
    - A held proposal is answered with one of its choices.
    - For a mail, the answer may be remembered as a rule by sender or by domain, narrowed by a subject.
    - Answering says how many other held proposals the rule decided.
    - An answer that Brain refuses is reported as it is, and one it cannot confirm is never retried.

  Scenario: Answer and remember the domain
    Given Brain accepts the answer and the rule it remembers
    When I answer the proposal with choice 1 and remember the domain for the subject "invoice"
    Then I see the proposal decided, the rule and that 3 other proposals were settled
    And Brain was given the answer with its rule

  Scenario: Answer without a rule
    Given Brain accepts the answer without a rule
    When I answer the proposal with choice 0
    Then I see the proposal decided, no rule and that 0 other proposals were settled

  Scenario: The proposal is no longer held
    Given Brain refuses the answer because the proposal is decided
    When I answer the proposal with choice 0
    Then the answer is refused as "invalid_input"

  Scenario Outline: An answer that is not valid is not sent
    When I answer with "<problem>"
    Then the answer is refused as "invalid_input"
    And Brain received no answer

    Examples:
      | problem                          |
      | no proposal                      |
      | a negative choice                |
      | a choice that is no number       |
      | a remembering nobody knows       |
      | a subject without remembering    |
      | an empty subject                 |

  Scenario: Brain could not confirm the answer
    Given Brain could not confirm the answer
    When I answer the proposal with choice 0
    Then the answer is refused as "uncertain"
