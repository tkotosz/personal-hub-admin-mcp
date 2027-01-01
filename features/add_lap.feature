Feature: Add a lap
  Rules:
    - A lap that was not found is one ride, or several in the order they were ridden.
    - A ride is in one lap of a lake only: one that was left out is brought back, not added again.

  Scenario Outline: A lap the owner knows of
    Given the trips service adds laps
    When the owner says that <rides> went around "lake/1"
    Then the lake is shown with the lap that was added
    And the trips service was asked to add <rides> as one lap of "lake/1"

    Examples:
      | rides               |
      | ride-3              |
      | ride-2, then ride-1 |

  Scenario Outline: What is not valid is not sent
    When the owner adds a lap with <problem>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | problem       | reason                  |
      | no lake       | lakeId is required      |
      | no rides      | activityIds is required |
      | an empty lake | lakeId must be          |
      | an empty list | activityIds must be     |
      | an empty ride | activityIds 2 must be   |
      | 61 rides      | activityIds must be     |

  Scenario Outline: The trips service refuses
    Given the trips service refuses to "add the lap" with "<code>"
    When the owner says that ride-3 went around "lake/1"
    Then it is refused as "<kind>", saying "<next>"

    Examples:
      | code           | kind          | next                       |
      | NOT_FOUND      | not_found     | of a ride with search      |
      | NO_ROUTE       | invalid_input | without a recorded way     |
      | ALREADY_IN_LAP | conflict      | comes back with change_lap |

  Scenario: It is not known whether it was added
    Given the trips service does not confirm to "add the lap"
    When the owner says that ride-3 went around "lake/1"
    Then it is refused as "uncertain", saying "Look with list_lakes before trying again"
