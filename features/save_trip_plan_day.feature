Feature: Save a day of a plan
  Rules:
    - A day is saved whole, with the version it was read with, so that a change made in between is not lost.
    - Everything that is wrong in it is said at once, each with its place.
    - When a day that was planned already changes, it is said that what was made for it elsewhere may no longer fit.

  Scenario: A day that was read is changed
    Given the trips service saves days
    When the owner saves day 1 of "trip/1", read as version 3
    Then day 1 is shown in short, with its new version
    And the trips service was given the whole day 1 of "trip/1" for version 3
    And it is said that calendar entries and reminders may no longer fit

  Scenario: A day that had no plan
    Given the trips service saves days
    When the owner saves day 1 of "trip/1", read as version 0
    Then the trips service was given the whole day 1 of "trip/1" for version 0
    And no one is told that calendar entries and reminders may no longer fit

  Scenario: It was changed since it was read
    Given the trips service refuses to "save the day" with "CHANGED"
    When the owner saves day 1 of "trip/1", read as version 3
    Then it is refused as "conflict", saying "(CHANGED at input.here): Made up for the test. The day was changed since it was read. Read it again with read_trip_plan"

  Scenario: Two things are wrong in it
    Given the trips service finds two things wrong in the day
    When the owner saves day 1 of "trip/1", read as version 3
    Then it is refused as "invalid_input", saying "(INVALID at input.day.kind): Not one. (MISSING at input.day.versions.0.name): This is needed. Correct"

  Scenario: Two versions have the same name
    Given the trips service refuses to "save the day" with "TWICE"
    When the owner saves day 1 of "trip/1", read as version 3
    Then it is refused as "invalid_input", saying "(TWICE at input.here): Made up for the test. Give each one in that list a name of its own"

  Scenario Outline: What is not valid is not sent
    When the owner saves a day with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem            | reason                            |
      | no trip            | tripId is required                |
      | no number          | dayNumber is required             |
      | no version         | version is required               |
      | no day             | day is required                   |
      | an empty trip      | tripId must be                    |
      | the number 0       | dayNumber must be                 |
      | the version -1     | version must be                   |
      | a day without kind | day needs at least its kind       |
      | a day in words     | day needs at least its kind       |

  Scenario Outline: It is not known whether it was saved
    Given the trips service <answers>
    When the owner saves day 1 of "trip/1", read as version 3
    Then it is refused as "uncertain", saying "read_trip_plan"
    And the trips service was asked once

    Examples:
      | answers                                     |
      | does not confirm to "save the day"          |
      | answers to "save the day" without a plan    |
