Feature: Get sleep and heart
  Rules:
    - The course is by week unless asked otherwise.
    - The days are the owner's own, so no time of day is taken.
    - A sync that fails is said beside what is known.

  Scenario: The sleep and heart rate of a time, by month
    Given two nights and three days of heart rate are known
    When the owner asks for sleep and heart by "MONTH" from "2026-11-01" to "2026-12-01"
    Then the latest night is that of "2026-11-20", of 2 in all
    And the latest heart rate is that of "2026-11-21", of 3 in all
    And sleep and heart have a course with the month of "2026-11-01"
    And sleep and heart were asked for by "MONTH" from "2026-11-01" to "2026-12-01"

  Scenario: Without anything given, the whole history by week
    Given two nights and three days of heart rate are known
    When the owner asks for sleep and heart
    Then sleep and heart were asked for by week for everything

  Scenario: The watch was not worn in that time
    Given no nights and no heart rates are known
    When the owner asks for sleep and heart
    Then there is no night, no heart rate and no course

  Scenario: A day without heart rate variability
    Given two nights and three days of heart rate are known
    But the latest day has no heart rate variability
    When the owner asks for sleep and heart
    Then the latest heart rate comes without variability

  Scenario: The sync fails
    Given two nights and three days of heart rate are known
    But following Garmin's sleep and heart fails with "No Garmin key for health"
    When the owner asks for sleep and heart
    Then the latest night is that of "2026-11-20", of 2 in all
    And sleep and heart come with the problem "No Garmin key for health"

  Scenario Outline: A question that is not valid is not asked
    When the owner asks for sleep and heart with <problem>
    Then it is refused as "invalid_input"
    And nothing is asked about sleep and heart

    Examples:
      | problem                   |
      | a course by year          |
      | a day that does not exist |
      | a time of day             |

  Scenario Outline: The health service gives no usable answer
    Given the answer on sleep and heart <trouble>
    When the owner asks for sleep and heart
    Then it is refused as "unavailable"

    Examples:
      | trouble                      |
      | does not come                |
      | has no nights                |
      | has no count of the nights   |
      | has no heart rates           |
      | has no course of the sleep   |
      | has no course of the heart   |
      | has no word on the sync      |
