Feature: Find a marked route
  Rules:
    - Each match has its short name, what it is for, where it goes and the area it lies in.
    - A route is looked for by words, around and between points on the map.
    - Nothing is asked with words or points that are not valid.

  Scenario: A route with a variant on each bank
    Given the map knows the Heron River Trail on both banks
    When the agent looks for the route "Heron River" between a start and an end
    Then both routes are given with the area each lies in
    And the map was asked for the route "Heron River" between the start and the end

  Scenario Outline: What is looked for is not valid
    When the agent looks for a route with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the explore service is asked nothing

    Examples:
      | problem                     | reason                                              |
      | no words                    | query is required                                   |
      | only spaces                 | query must be 1 to 200                              |
      | 201 characters              | query must be 1 to 200                              |
      | no points                   | near is required                                    |
      | an empty list of points     | near must be a list of 1 to 10                      |
      | 11 points                   | near must be a list of 1 to 10                      |
      | a point in words            | near 2: latitude is required                        |
      | a point without a latitude  | near 1: latitude is required                        |
      | a point without a longitude | near 1: longitude is required                       |
      | a latitude of 90.1          | near 1: latitude must be a number from -90 to 90    |
      | a longitude of -180.1       | near 2: longitude must be a number from -180 to 180 |

  Scenario Outline: The largest values are fine
    Given the map knows no route by these words
    When the agent looks for a route with <values>
    Then no routes are given

    Examples:
      | values                          |
      | the longest words and one point |
      | the most points                 |

  Scenario: The map does not answer
    Given the explore service refuses to "look for routes" with "UNAVAILABLE"
    When the agent looks for the route "Heron River" between a start and an end
    Then it is refused as "unavailable", saying "Try again later"

  Scenario: The explore service gives no usable answer
    Given the explore service answers without the routes
    When the agent looks for the route "Heron River" between a start and an end
    Then it is refused as "unavailable", saying "The explore service gave no usable answer"
