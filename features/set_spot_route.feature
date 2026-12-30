Feature: Give a spot its route
  Rules:
    - The line comes from exactly one source: a file with its track, marked routes in order, or stops in order.
    - The spot is given back with how long its route is and whether it is exact, never with the line itself.
    - Nothing is sent when the source is not valid.

  Scenario Outline: A route from one source
    Given the explore service sets routes
    When the agent gives "spot-2" its route from <source>
    Then the spot is given with how long its route is, and without the line
    And the explore service was given for "spot-2" the route from <source>

    Examples:
      | source                     |
      | a file with its track      |
      | two marked routes in order |
      | the towns it goes through  |

  Scenario Outline: A route that is not valid is not sent
    When the agent gives a spot its route with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem                            | reason                                      |
      | no spot                            | spotId is required                          |
      | no source                          | exactly one of gpxUrl, mapIds and stops     |
      | only drawn lines                   | exactly one of gpxUrl, mapIds and stops     |
      | a file and marked routes           | exactly one of gpxUrl, mapIds and stops     |
      | marked routes and stops            | exactly one of gpxUrl, mapIds and stops     |
      | all three sources                  | exactly one of gpxUrl, mapIds and stops     |
      | a file that is nowhere             | gpxUrl must be                              |
      | no marked routes                   | mapIds must be a list of 1 to 50            |
      | 51 marked routes                   | mapIds must be a list of 1 to 50            |
      | a path of the map                  | mapIds 2 must be the mapId of a route       |
      | a marked route with more after it  | mapIds 1 must be the mapId of a route       |
      | a marked route with more before it | mapIds 1 must be the mapId of a route       |
      | a number as a marked route         | mapIds 1 must be the mapId of a route       |
      | one stop                           | stops must be a list of 2 to 50             |
      | 51 stops                           | stops must be a list of 2 to 50             |
      | a stop by its name                 | stops 2: latitude is required               |
      | a stop off the map                 | stops 2: latitude must be a number from -90 |

  Scenario: No spot is named
    When the agent gives "" its route from a file with its track
    Then it is refused as "invalid_input", saying "spotId must be"

  Scenario Outline: The largest values are fine
    Given the explore service sets routes
    When the agent gives a spot its route with <values>
    Then the spot is given with how long its route is, and without the line

    Examples:
      | values                 |
      | the most marked routes |
      | the most stops         |

  Scenario Outline: The route is refused
    Given the explore service refuses to "set the route" with "<code>"
    When the agent gives "spot-9" its route from a file with its track
    Then it is refused as "<kind>", saying "<next>"

    Examples:
      | code        | kind          | next                |
      | NOT_FOUND   | not_found     | list_spots          |
      | UNAVAILABLE | unavailable   | Try again later     |
      | INVALID     | invalid_input | Correct the request |

  Scenario: It is not known whether the route was set
    Given the explore service does not confirm to "set the route"
    When the agent gives "spot-2" its route from two marked routes in order
    Then it is refused as "uncertain", saying "list_spots"
    And the explore service was asked once
