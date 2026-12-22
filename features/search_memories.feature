Feature: Search memories
  Rules:
    - Memories are found by words and by meaning, in the owner's mind and the agent's own unless one is named.
    - They can be narrowed to a kind and to a time, and looked for among the deleted ones.
    - When the meaning could not be used, that is said.

  Scenario: Find a memory in every mind the agent has
    Given Brain finds the bicycle by its meaning
    When I search the memories for "what do I ride"
    Then I find the bicycle, with where it matched
    And Brain was asked to look in every mind for the first 20

  Scenario: Narrow the search
    Given Brain finds the bicycle by its meaning
    When I search my own deleted notes of December for "ride"
    Then Brain was asked for exactly that in "CLAUDE"

  Scenario: Each agent has a mind of its own
    Given Brain finds the bicycle by its meaning
    And ChatGPT is signed in
    When I search my own deleted notes of December for "ride"
    Then Brain was asked for exactly that in "CHATGPT"

  Scenario: Only words were used
    Given Brain finds nothing and could not use the meaning
    When I search the memories for "what do I ride"
    Then I find nothing and am told the meaning was not used

  Scenario Outline: A search that is not valid is not sent
    When I search the memories with "<problem>"
    Then the search of memories is refused as "invalid_input"
    And Brain was asked for no memories

    Examples:
      | problem              |
      | no words             |
      | an unknown mind      |
      | another agent's mind |
      | an unknown kind      |
      | a time that is none  |
      | too many at once     |
      | an unclear deleted   |

  Scenario Outline: Brain gives no usable answer
    Given Brain answers the search of memories with "<answer>"
    When I search the memories for "ride"
    Then the search of memories is refused as "unavailable"

    Examples:
      | answer       |
      | a failure    |
      | half a reply |
