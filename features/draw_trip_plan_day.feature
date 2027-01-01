Feature: Draw a day of a plan
  Rules:
    - The way of a day comes from a file; of one of its versions when that is said.
    - The file is in the trips service's own folder.

  Scenario Outline: A day gets its way
    Given the trips service draws days
    When the owner draws <what> of "trip/1" from "file-1"
    Then the drawn day is shown in short
    And the trips service was asked to draw <what> of "trip/1" from "file-1"

    Examples:
      | what                          |
      | day 1                         |
      | the first version of day 1    |
      | the second version of day 1   |

  Scenario: The file is somewhere else
    Given the trips service refuses to "draw the day" with "NOT_READABLE"
    When the owner draws day 1 of "trip/1" from "file-1"
    Then it is refused as "invalid_input", saying "Move the file into trips/ with move_file"

  Scenario: There is no such file
    Given the trips service refuses to "draw the day" with "NOT_FOUND"
    When the owner draws day 1 of "trip/1" from "file-9"
    Then it is refused as "not_found", saying "browse_files"

  Scenario: The files cannot be read now
    Given the trips service refuses to "draw the day" with "UNAVAILABLE"
    When the owner draws day 1 of "trip/1" from "file-1"
    Then it is refused as "unavailable", saying "Try again shortly"

  Scenario Outline: What is not valid is not sent
    When the owner draws a day with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem        | reason                |
      | no trip        | tripId is required    |
      | no number      | dayNumber is required |
      | no file        | fileId is required    |
      | an empty trip  | tripId must be        |
      | the number 61  | dayNumber must be     |
      | the version -1 | versionIndex must be  |
      | an empty file  | fileId must be        |

  Scenario: It is not known whether it was drawn
    Given the trips service does not confirm to "draw the day"
    When the owner draws day 1 of "trip/1" from "file-1"
    Then it is refused as "uncertain", saying "read_trip_plan"
