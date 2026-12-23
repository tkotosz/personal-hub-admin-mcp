Feature: Get weight
  Rules:
    - The course is by week unless asked otherwise.
    - A day starts at midnight UTC; a moment with another offset is the same moment in UTC.
    - A sync that fails is said beside what is known.

  Scenario: The weight of a time, by month
    Given the health service knows two weigh-ins
    When the owner asks for the weight by "MONTH" from "2026-11-01" to "2026-12-01T01:00:00+01:00"
    Then the latest weigh-in is 71.4 kg of 2 in all
    And the course has the month of "2026-11-01"
    And the health service was asked by "MONTH" from "2026-11-01T00:00:00.000Z" to "2026-12-01T00:00:00.000Z"

  Scenario: Without anything given, the whole history by week
    Given the health service knows two weigh-ins
    When the owner asks for the weight
    Then the health service was asked by week for everything

  Scenario: Nobody was weighed in that time
    Given the health service knows no weigh-ins
    When the owner asks for the weight
    Then there is no weigh-in and no course

  Scenario: The sync fails
    Given the health service knows two weigh-ins
    But the sync with Garmin fails with "No Garmin key for health"
    When the owner asks for the weight
    Then the latest weigh-in is 71.4 kg of 2 in all
    And the problem is "No Garmin key for health"

  Scenario Outline: A question that is not valid is not asked
    When the owner asks for the weight with <problem>
    Then it is refused as "invalid_input"
    And the health service is asked nothing

    Examples:
      | problem                    |
      | a course by year           |
      | a day that does not exist  |
      | a moment without an offset |

  Scenario Outline: The health service gives no usable answer
    Given the health service <trouble>
    When the owner asks for the weight
    Then it is refused as "unavailable"

    Examples:
      | trouble                 |
      | is down                 |
      | answers without a list  |
      | answers without a count |
      | answers without a trend |
      | answers without a status |
