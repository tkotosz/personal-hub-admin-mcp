Feature: Save an idea
  Rules:
    - A place has a name, a kind and a position; the video, post or page that showed it is kept with it.
    - The same place sent again stays one spot.
    - When it may be one that is there already, nothing is saved until it is said which it is.

  Scenario: A place from a video
    Given the explore service saves the spot as "CREATED"
    When the agent saves Heron Falls with the video that showed it
    Then the spot is given as "CREATED", with where to see it
    And the explore service was given Heron Falls with the video, and nothing else

  Scenario: A place the owner only named
    Given the explore service saves the spot as "CREATED"
    When the agent saves Heron Falls with only a name, a kind and a position
    Then the explore service was given only a name, a kind and a position

  Scenario Outline: A place the owner really dreams of, and one they do not
    Given the explore service saves the spot as "CREATED"
    When the agent saves Heron Falls <how>
    Then the explore service was given Heron Falls <how>

    Examples:
      | how         |
      | with a star |
      | without one |

  Scenario: A ride is a spot at its start
    Given the explore service saves the spot as "CREATED"
    When the agent saves a ride at its start
    Then the explore service was given a way to go, at its start

  Scenario Outline: The same place again
    Given the explore service saves the spot as "<outcome>"
    When the agent saves Heron Falls with the video that showed it
    Then the spot is given as "<outcome>", with where to see it

    Examples:
      | outcome   |
      | ADDED     |
      | UNCHANGED |

  Scenario: It may be one that is there already
    Given the explore service finds a spot that is similar
    When the agent saves Heron Falls with the video that showed it
    Then no spot is given as saved, only the similar one with where to see it

  Scenario Outline: Which one it is
    Given the explore service saves the spot as "CREATED"
    When the agent saves Heron Falls, saying it is <which>
    Then the explore service was told it is <which>

    Examples:
      | which           |
      | the spot spot-1 |
      | another one     |

  Scenario Outline: A place that is not valid is not sent
    When the agent saves a place with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem                          | reason                                      |
      | no name                          | name is required                            |
      | no kind                          | kind is required                            |
      | no latitude                      | latitude is required                        |
      | no longitude                     | longitude is required                       |
      | a name of 201 characters         | name must be 1 to 200                       |
      | a kind nobody knows              | kind must be one of WATERFALL               |
      | a latitude of 90.1               | latitude must be a number from -90 to 90    |
      | a latitude of -90.1              | latitude must be a number from -90 to 90    |
      | a latitude in words              | latitude must be a number                   |
      | a longitude of 180.1             | longitude must be a number from -180 to 180 |
      | an unknown sort of map id        | mapId must be                               |
      | a map id with more after it      | mapId must be                               |
      | a map id with more before it     | mapId must be                               |
      | a number as the map id           | mapId must be                               |
      | a country by its name            | countryCode must be                         |
      | a note of 2001 characters        | note must be 1 to 2000                      |
      | 21 links                         | references must be a list of 0 to 20        |
      | a link that goes nowhere         | references 2:                               |
      | a link of 2001 characters        | references 1:                               |
      | a title without a link           | references 1:                               |
      | a text for a link                | references 1:                               |
      | a link's title of 301 characters | references 1: title must be 1 to 300        |
      | a word for the star              | isStarred must be true or false             |
      | a word for another one           | isAnother must be true or false             |
      | a spot it is, and another one    | addTo or isAnother, not both                |

  Scenario: The largest values are fine
    Given the explore service saves the spot as "CREATED"
    When the agent saves a place with the longest texts and the most links
    Then the spot is given as "CREATED", with where to see it

  Scenario: A spot it is, and not another one
    Given the explore service saves the spot as "ADDED"
    When the agent saves a place with a spot it is, and not another one
    Then the spot is given as "ADDED", with where to see it

  Scenario: The spot it is said to be is not there
    Given the explore service refuses to "save the spot" with "NOT_FOUND"
    When the agent saves Heron Falls, saying it is the spot spot-1
    Then it is refused as "not_found", saying "list_spots"

  Scenario Outline: It is not known whether it was saved
    Given the explore service answers the save with <answer>
    When the agent saves Heron Falls with the video that showed it
    Then it is refused as "uncertain", saying "Look for it with list_spots (all: true)"
    And the explore service was asked once

    Examples:
      | answer                     |
      | nothing                    |
      | no spot                    |
      | an outcome nobody knows    |
      | a refusal without a reason |
