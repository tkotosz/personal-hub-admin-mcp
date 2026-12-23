Feature: Get the weather
  Rules:
    - Without a place it is the owner's first one, with 24 hours ahead.
    - Wind is told in km/h, whole.
    - Only the places the owner follows are known; asked for another one, the answer names them.

  Scenario: The first place
    Given the owner follows "Riverton, Lakeside"
    When the owner asks for the weather
    Then it is the weather of "Riverton"
    And the wind now is 13 km/h with gusts of 30 km/h from 325 degrees
    And there are 1 hour and 1 day ahead
    And the weather service was asked for 24 hours of the first place

  Scenario: Another place, fewer hours
    Given the owner follows "Riverton, Lakeside"
    When the owner asks for 6 hours of weather in "Lakeside"
    Then the weather service was asked for 6 hours of "Lakeside"

  Scenario: No forecast yet
    Given the owner follows "Riverton"
    But no forecast came yet
    When the owner asks for the weather
    Then there is no weather yet

  Scenario: An older forecast
    Given the owner follows "Riverton"
    But the last forecast could not be renewed
    When the owner asks for the weather
    Then the forecast is an older one

  Scenario: A place the owner does not follow
    Given the owner follows "Riverton, Lakeside"
    But the weather service does not know the place
    When the owner asks for 6 hours of weather in "Eastport"
    Then it is refused as "not_found"
    And the reason names "Riverton, Lakeside"

  Scenario: No place at all
    Given the owner follows no place
    When the owner asks for the weather
    Then it is refused as "not_found"
    And the reason names "/weather"

  Scenario Outline: A question that is not valid is not asked
    When the owner asks for <hours> hours of weather in "<place>"
    Then it is refused as "invalid_input"
    And the weather service is asked nothing

    Examples:
      | hours | place    |
      | 0     | Riverton |
      | 49    | Riverton |
      | 6     |          |

  Scenario Outline: The weather service gives no usable answer
    Given the weather service <trouble>
    When the owner asks for the weather
    Then it is refused as "unavailable"

    Examples:
      | trouble                |
      | is down                |
      | answers without places |
