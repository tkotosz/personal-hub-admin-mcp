Feature: See what is near a place to visit
  Rules:
    - The nearest comes first, with how far it is and where along each route that is.
    - Within 50 kilometers unless the owner asks for another distance, at most 500 kilometers.
    - A spot that is not there is said to be missing, never to have nothing near it.

  Scenario: What can be combined with a ride
    Given the explore service has a spot near a ride
    When the owner asks what is near "spot-2"
    Then the ride is given, and the spot near it with how far it is and where along the ride
    And the explore service was asked what is within "50000" meters of "spot-2"

  Scenario Outline: Another distance
    Given the explore service has nothing near a ride
    When the owner asks what is within <meters> meters of "spot-2"
    Then the ride is given, with nothing near it
    And the explore service was asked what is within "<meters>" meters of "spot-2"

    Examples:
      | meters |
      | 0      |
      | 1500.5 |
      | 500000 |

  Scenario Outline: A distance that is not valid is not asked for
    When the owner asks what is within <meters> meters of "spot-2"
    Then it is refused as "invalid_input", saying "withinMeters must be a number from 0 to 500000"
    And the explore service is asked nothing

    Examples:
      | meters   |
      | -1       |
      | 500000.1 |

  Scenario Outline: What is asked is not valid
    When the owner asks what is near with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem             | reason                        |
      | no spot             | spotId is required            |
      | a distance in words | withinMeters must be a number |

  Scenario: The spot is not named
    When the owner asks what is near ""
    Then it is refused as "invalid_input", saying "spotId must be"

  Scenario: The spot is not there
    Given the explore service does not know the spot
    When the owner asks what is near "spot-9"
    Then it is refused as "not_found", saying "list_spots"

  Scenario: The explore service gives no usable answer
    Given the explore service answers without those near
    When the owner asks what is near "spot-2"
    Then it is refused as "unavailable", saying "The explore service gave no usable answer"
