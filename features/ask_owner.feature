Feature: Ask owner
  Rules:
    - A choice carries the steps it runs once the owner picks it, also one only the owner may allow.
    - Only the owner answers: asking never does anything by itself.
    - The same key again gives the question asked before.

  Scenario: A question whose choices carry what they do
    Given the automations service keeps the question "Delete the older bookmark?"
    When the agent asks "Delete the older bookmark?", with the choice to delete it or to leave it
    Then the question is shown, open, with where the owner sees it
    And the question was sent with the steps of each choice

  Scenario: Everything there is to say about a question
    Given the automations service keeps the question "Delete the older bookmark?"
    When the agent asks "Delete the older bookmark?" with a text, a link, an end and an urgency
    Then the question was sent with all of them

  Scenario: The key names another question
    Given the automations service keeps the question "Renew the passport?"
    When the agent asks "Delete the older bookmark?", with the choice to delete it or to leave it
    Then it is refused as "conflict", saying "list_questions"

  Scenario: Everything wrong in the steps is told at once
    Given the automations service finds 2 things wrong in the question
    When the agent asks "Delete the older bookmark?", with the choice to delete it or to leave it
    Then the question is refused, naming both places

  Scenario Outline: It is not known whether the question was asked
    Given the automations service <problem> about the question
    When the agent asks "Delete the older bookmark?", with the choice to delete it or to leave it
    Then it is refused as "<kind>", saying "<hint>"

    Examples:
      | problem                | kind        | hint           |
      | confirms nothing       | uncertain   | list_questions |
      | gives no usable answer | uncertain   | list_questions |
      | is down                | unavailable | could not      |

  Scenario Outline: A question that is not valid is not sent
    When the agent asks with <problem>
    Then it is refused as "invalid_input", saying "<hint>"
    And the automations service is asked nothing

    Examples:
      | problem                      | hint             |
      | no question                  | question         |
      | a question of 201 characters | question         |
      | a text of 2001 characters    | text             |
      | no choices                   | choices          |
      | an empty list of choices     | 1 to 5           |
      | choices by name              | 1 to 5           |
      | 6 choices                    | 1 to 5           |
      | a word as second choice      | Choice 2 needs   |
      | no label                     | Choice 2: label  |
      | a label of 61 characters     | Choice 1: label  |
      | steps by name                | Choice 1: do     |
      | a word as steps              | Choice 1: do     |
      | 11 steps                     | at most 10 steps |
      | a link to another site       | link             |
      | a link without a slash       | link             |
      | a number as link             | link             |
      | an end that is a day         | expiresIn        |
      | a number as end              | expiresIn        |
      | an unknown urgency           | urgency          |
      | no key                       | key              |
