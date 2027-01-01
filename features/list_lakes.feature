Feature: List the lakes
  Rules:
    - All lakes are given in short: how often and how fast the owner rode around each, and whether it is on the public site.
    - One asked for by its ID is given whole, with every lap and with what the owner said was none.
    - Outlines and ways are never asked for.

  Scenario: The lakes of the owner
    Given the owner has two lakes, one of them still to ride
    When the owner asks for their lakes
    Then the lakes are listed with how often they were ridden around and where to see them
    And the lakes were asked for in short

  Scenario: No lake yet
    Given no lake is on the list
    When the owner asks for their lakes
    Then an empty list is shown

  Scenario: One lake whole
    Given the owner has the lake "lake/1"
    When the owner opens the lake "lake/1"
    Then the lake is shown with its laps and those left out
    And the lake "lake/1" was asked for whole

  Scenario: There is no such lake
    Given there is no such lake
    When the owner opens the lake "lake-9"
    Then it is refused as "not_found", saying "with list_lakes"

  Scenario: No lake is named
    When the owner opens the lake ""
    Then it is refused as "invalid_input", saying "lakeId must be"
    And the trips service is asked nothing

  Scenario: The trips service gives no list
    Given the trips service gives no list of lakes
    When the owner asks for their lakes
    Then it is refused as "unavailable", saying "The trips service gave no usable answer"

  Scenario Outline: The trips service is down
    Given the trips service is down
    When the owner <asks>
    Then it is refused as "unavailable", saying "Hub could not complete this read"

    Examples:
      | asks                    |
      | asks for their lakes    |
      | opens the lake "lake/1" |
