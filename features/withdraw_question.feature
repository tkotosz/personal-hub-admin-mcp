Feature: Withdraw question
  Rules:
    - Only an open question of the agent's own is taken back.

  Scenario: A question that no longer matters
    Given the automations service keeps the question "Delete the older bookmark?"
    When the agent takes the question "question-1" back
    Then the question is shown, taken back
    And the automations service was asked to take back "question-1", and nothing else

  Scenario: No question named
    When the agent takes a question back without naming it
    Then it is refused as "invalid_input", saying "questionId"
    And the automations service is asked nothing

  Scenario Outline: A question that can't be taken back
    Given the automations service refuses to take the question back as "<code>"
    When the agent takes the question "question-1" back
    Then it is refused as "<kind>", saying "<hint>"

    Examples:
      | code      | kind      | hint                       |
      | NOT_FOUND | not_found | the ones you asked         |
      | NOT_OPEN  | conflict  | list_questions says how it |

  Scenario: It is not known whether it was taken back
    Given the automations service confirms nothing about the question
    When the agent takes the question "question-1" back
    Then it is refused as "uncertain", saying "list_questions"
