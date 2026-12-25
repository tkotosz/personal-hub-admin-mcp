Feature: Make a deck of anime
  Rules:
    - The deck comes with the link to it, what is to decide, and what was left out.
    - There is no deck when nothing of the list is left to decide.
    - Nothing is made of a list that is not valid.

  Scenario: The anime of a video
    Given the anime service makes a deck
    When the agent makes a deck of a video's anime
    Then the deck is given with its link, what is to decide and what was left out
    And the anime service was given the video's anime

  Scenario: A deck without a source
    Given the anime service makes a deck
    When the agent makes a deck without a source
    Then the anime service was given no source

  Scenario: Everything was decided before
    Given the anime service has nothing left to decide
    When the agent makes a deck of a video's anime
    Then there is no deck, only what was left out

  Scenario Outline: A deck that is not valid is not made
    When the agent makes a deck with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the anime service is asked nothing

    Examples:
      | problem                  | reason                                |
      | no name                  | name is required                      |
      | a name that is too long  | name must be 1 to 100 characters      |
      | a source that is no link | source must be an                     |
      | no anime given           | malIds is required                    |
      | an empty list            | malIds must be a list of 1 to 50      |
      | 51 anime                 | malIds must be a list of 1 to 50      |
      | a title for an ID        | malIds 2 must be a malId from find_anime |

  Scenario: The anime service refuses the deck
    Given the anime service refuses to "make a deck" with "NOT_CONNECTED"
    When the agent makes a deck of a video's anime
    Then it is refused as "unavailable", saying "Nothing was changed (NOT_CONNECTED)"

  Scenario: It is not known whether the deck was made
    Given the anime service does not confirm the deck
    When the agent makes a deck of a video's anime
    Then it is refused as "uncertain", saying "look at /anime in Admin"
