Feature: Choose how a day of a trip goes
  Rules:
    - Choosing a version may choose others on other days, so every day with versions is given.
    - What was made for the trip elsewhere may no longer fit, and that is said.

  Scenario: Another version
    Given the trips service chooses versions
    When the owner chooses version 1 of day 1 of "trip/1"
    Then the days with versions are shown, each with the chosen one
    And the trips service was asked to choose version 1 of day 1 of "trip/1"
    And it is said that calendar entries and reminders may no longer fit

  Scenario: The day has no such version
    Given the trips service refuses to "choose the version" with "NOT_FOUND"
    When the owner chooses version 7 of day 1 of "trip/1"
    Then it is refused as "not_found", saying "read_trip_plan"

  Scenario Outline: What is not valid is not sent
    When the owner chooses a version with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem        | reason                   |
      | no trip        | tripId is required       |
      | no number      | dayNumber is required    |
      | no version     | versionIndex is required |
      | an empty trip  | tripId must be           |
      | the number 0   | dayNumber must be        |
      | the version -1 | versionIndex must be     |

  Scenario: It is not known whether it was chosen
    Given the trips service does not confirm to "choose the version"
    When the owner chooses version 1 of day 1 of "trip/1"
    Then it is refused as "uncertain", saying "read_trip_plan"

  Scenario: The answer has no trip in it
    Given the trips service answers to "choose the version" without a plan
    When the owner chooses version 1 of day 1 of "trip/1"
    Then it is refused as "uncertain", saying "read_trip_plan"
