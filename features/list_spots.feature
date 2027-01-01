Feature: List the ideas
  Rules:
    - Those still to visit are listed, unless the owner asks for those they were at, or for all.
    - Those the owner really dreams of have a star, and can be asked for alone.
    - Each comes with its note, the links that showed it, and where to see it.

  Scenario: What is still to visit
    Given the explore service has a spot
    When the owner asks for their places to visit
    Then the spot is listed with its links and where to see it
    And the explore service was asked for those still to visit

  Scenario: Some of them
    Given the explore service has a spot
    When the owner asks for the waterfalls in "XA" with "heron"
    Then the explore service was asked for the waterfalls in "XA" with "heron", still to visit

  Scenario: A ride among them
    Given the explore service has a ride
    When the owner asks for their places to visit
    Then the ride is listed with how long it is, and without the line

  Scenario Outline: Those they really dream of
    Given the explore service has a spot
    When the owner asks for <which>
    Then the explore service was asked for those still to visit, <how>

    Examples:
      | which                | how            |
      | those with a star    | with a star    |
      | those without a star | without a star |

  Scenario Outline: Those the owner was at
    Given the explore service has a spot
    When the owner asks for <which>
    Then the explore service was asked for <asked>

    Examples:
      | which                                | asked                  |
      | the places they were at              | those the owner was at |
      | all places                           | all of them            |
      | all places, and those still to visit | all of them            |
      | not all places                       | those still to visit   |

  Scenario Outline: A list that is not valid is not asked for
    When the owner asks for places with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem               | reason                |
      | a word for been       | been must be          |
      | a word for all        | all must be           |
      | a word for the star   | starred must be       |
      | a country by its name | countryCode must be   |
      | a kind nobody knows   | kind must be one of   |
      | only spaces as text   | text must be 1 to 200 |

  Scenario: The explore service is down
    Given the explore service is down
    When the owner asks for their places to visit
    Then it is refused as "unavailable", saying "Hub could not complete this read"

  Scenario: The explore service gives no usable answer
    Given the explore service answers without the spots
    When the owner asks for their places to visit
    Then it is refused as "unavailable", saying "The explore service gave no usable answer"
