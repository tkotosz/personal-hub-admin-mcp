Feature: List rules
  Rules:
    - A rule that paused itself says why.
    - A page is never the whole: totalCount says how many there are.

  Scenario: The owner's rules
    Given the automations service has the rule "Tell me about new ferries", and more of them
    When the owner asks for their rules
    Then the rule "Tell me about new ferries" is listed with where to see it, one of 7, and where the next page starts
    And the automations service was asked for the first 50 rules

  Scenario: The next page of rules
    Given the automations service has the rule "Tell me about new ferries", and more of them
    When the owner asks for the 5 rules after "cursor-1"
    Then the automations service was asked for the first 5 rules after "cursor-1"

  Scenario Outline: A page of rules that is not valid
    When the owner asks for a page of <count> rules
    Then it is refused as "invalid_input", saying "first"
    And the automations service is asked nothing

    Examples:
      | count |
      | 0     |
      | 101   |

  Scenario Outline: No usable answer about the rules
    Given the automations service <problem>
    When the owner asks for their rules
    Then it is refused as "unavailable", saying "<hint>"

    Examples:
      | problem              | hint                |
      | is down              | could not           |
      | gives another answer | automations service |
