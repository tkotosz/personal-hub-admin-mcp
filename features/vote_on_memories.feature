Feature: Vote on memories
  Rules:
    - 1 to 50 memories of either mind are voted on at once, up or down, each with a reason if there is one.
    - A memory moved in from elsewhere can start with 1 to 5 votes.
    - One vote that is not valid stops them all before Brain is asked.
    - Brain counts each vote on its own: those it refuses are given apart, each with why.

  Scenario: One memory helped, another did not
    Given Brain counts the votes
    When I vote the bicycle up with a reason and the helmet down
    Then I get the score of both, and that the bicycle is in the core
    And Brain was asked to count both votes

  Scenario: A memory moved in from elsewhere
    Given Brain counts the votes
    When I give the bicycle 5 starting votes
    Then Brain was asked to count 5 starting votes for the bicycle

  Scenario: One vote is refused, the other counts
    Given Brain counts the vote on the bicycle and refuses the one on the helmet
    When I vote the bicycle up with a reason and the helmet down
    Then I get the score of the bicycle, and why the helmet's vote was refused

  Scenario: Brain takes no votes from me
    Given Brain refuses all the votes
    When I vote the bicycle up with a reason and the helmet down
    Then the voting is refused as "invalid_input"

  Scenario Outline: What is not valid is not sent
    When I vote with "<problem>"
    Then the voting is refused as "invalid_input"
    And Brain was asked to count nothing

    Examples:
      | problem                        |
      | no votes                       |
      | votes that are no list         |
      | 51 votes                       |
      | a vote that is no vote         |
      | a memory named by its title    |
      | a vote neither up nor down     |
      | an empty reason                |
      | a reason of 301 characters     |
      | no starting votes              |
      | 6 starting votes               |
      | starting votes that are a text |

  Scenario: The most votes at once
    Given Brain counts the votes
    When I vote with "50 votes"
    Then Brain was asked to count 50 votes

  Scenario Outline: It cannot be confirmed
    Given Brain answers the votes with "<answer>"
    When I vote the bicycle up with a reason and the helmet down
    Then the voting is refused as "<kind>"

    Examples:
      | answer                  | kind        |
      | a failure               | unavailable |
      | nothing usable          | uncertain   |
      | no list of what counted | uncertain   |
      | no list of refusals     | uncertain   |
