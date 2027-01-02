Feature: Change the places of a planned day
  Rules:
    - The places are in the GPX file of a way, so the day is given by the version it was read with.
    - It is one way: that of the day, of one of its versions, or one of its other ways.

  Scenario Outline: Places are added, changed and removed
    Given the trips service changes places
    When the owner changes places on <way> of "trip/1"
    Then the day with its changed places is shown in short
    And the trips service was asked to change the places on <way> of "trip/1"

    Examples:
      | way                           |
      | the way of day 1              |
      | the second version of day 1   |
      | the first other way of day 1  |

  Scenario Outline: The service refuses it
    Given the trips service refuses to "change the places" with "<code>"
    When the owner changes places on the way of day 1 of "trip/1"
    Then it is refused as "<kind>", saying "<next>"

    Examples:
      | code       | kind          | next                                 |
      | CHANGED    | conflict      | Read it again with read_trip_plan    |
      | NO_FILE    | invalid_input | give its fileId to draw_trip_plan_day |
      | SIGHT_LOST | invalid_input | hasNoPlace                           |

  Scenario Outline: What is not valid is not sent
    When the owner changes places with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem          | reason                         |
      | no trip          | tripId is required             |
      | no number        | dayNumber is required          |
      | no version       | version is required            |
      | the number 61    | dayNumber must be              |
      | the version -1   | version must be                |
      | the way -1       | versionIndex must be           |
      | the other way -1 | otherWayIndex must be          |
      | two ways         | not both                       |
      | nothing to do    | Give at least one place        |
      | empty lists      | Give at least one place        |
      | a place in words | add must be a list of places   |
      | one place alone  | remove must be a list of places |

  Scenario: It is not known whether they were changed
    Given the trips service does not confirm to "change the places"
    When the owner changes places on the way of day 1 of "trip/1"
    Then it is refused as "uncertain", saying "read_trip_plan"
