Feature: List questions
  Rules:
    - An agent sees its own questions, with the owner's answer in words.
    - A page is never the whole: totalCount says how many there are.

  Scenario: What became of the questions
    Given the owner answered the question "Delete the older bookmark?" with "Leave it", saying "I use both"
    When the agent asks for its questions
    Then the question is listed as answered "Leave it" with "I use both", one of 4, and where the next page starts
    And the automations service was asked for the first 20 questions

  Scenario: One page of the open ones
    Given the owner answered the question "Delete the older bookmark?" with "Leave it", saying "I use both"
    When the agent asks for the 5 open questions after "cursor-1"
    Then the automations service was asked for the first 5 open questions after "cursor-1"

  Scenario Outline: A list that is not valid is not asked for
    When the agent asks for its questions with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the automations service is asked nothing

    Examples:
      | problem           | field  |
      | an unknown status | status |
      | a page of 0       | first  |
      | a page of 51      | first  |
      | an empty cursor   | after  |

  Scenario Outline: No usable answer about the questions
    Given the automations service <problem> about the question
    When the agent asks for its questions
    Then it is refused as "unavailable", saying "<hint>"

    Examples:
      | problem                | hint                |
      | is down                | could not           |
      | gives no usable answer | automations service |
