Feature: Read the plan of a trip
  Rules:
    - The plan is given as a whole with its days in short; a day is given whole when it is asked for by its number.
    - A day is given in the shape it is saved in, with the version it is changed with.
    - What is not known is left out, and lines are never given, only whether there is one.

  Scenario: The plan as a whole
    Given a trip of three days is planned
    When the owner opens the plan of "trip/1"
    Then the plan is shown with its days in short
    And the plan of "trip/1" was asked for in short

  Scenario: One day whole
    Given a trip of three days is planned
    When the owner opens day 1 of "trip/1"
    Then day 1 is shown whole, with its version and which of its ways are drawn
    And the plan of "trip/1" was asked for whole

  Scenario: A day nothing was planned for
    Given a trip of three days is planned
    When the owner opens day 3 of "trip/1"
    Then day 3 is shown empty, with version 0

  Scenario: A day whose way has no line yet
    Given a trip of three days is planned
    When the owner opens day 2 of "trip/1"
    Then day 2 is shown as not drawn

  Scenario: The trip has no such day
    Given a trip of three days is planned
    When the owner opens day 4 of "trip/1"
    Then it is refused as "not_found", saying "it has 3"

  Scenario: There is no such trip
    Given there is no such trip
    When the owner opens the plan of "trip-9"
    Then it is refused as "not_found", saying "list_trip_year"

  Scenario Outline: What is not valid is not asked for
    When the owner opens <what>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | what               | reason                                            |
      | the plan of ""     | tripId must be                                    |
      | day 0 of "trip/1"  | dayNumber must be a whole number between 1 and 60 |
      | day 61 of "trip/1" | dayNumber must be a whole number between 1 and 60 |

  Scenario: The answer has no trip in it
    Given the plan is answered without its trip
    When the owner opens the plan of "trip/1"
    Then it is refused as "unavailable", saying "The trips service gave no usable answer"

  Scenario: The trips service is down
    Given the trips service is down
    When the owner opens the plan of "trip/1"
    Then it is refused as "unavailable", saying "Hub could not complete this read"
