Feature: Activity statistics
  In order to answer how much I did in a period
  As the owner
  I want totals from the activities service with units stated

  Rules:
    - Totals come from the service's aggregate query and never from one ranked page.
    - Filters are echoed exactly, with distance and elevation in meters and duration in seconds.
    - Period keys and boundaries use UTC.
    - Grouping must be YEAR, MONTH, WEEK, SPORT or ALL.

  Scenario: Activity totals retain filters and units
    Given activity totals include yearly cycling values
    When the owner asks for yearly activity statistics for cycling
    Then the totals and UTC units are returned

  Scenario: Unsupported grouping is refused
    When the owner asks for daily activity statistics
    Then the activity statistics input is refused

  Scenario: Activity totals outage is surfaced
    Given activity totals are unavailable
    When the owner asks for yearly activity statistics
    Then activity statistics are unavailable
