Feature: List the trips of a year
  Rules:
    - Every trip with a day in the year is listed, with how it is planned.
    - What is still to do for all of them stands together, the earliest first, without what is done and without the trips that are over.
    - The days off work are counted once each, and only those in the year.

  Scenario: The year with its trips
    Given the owner has a planned trip, one without a plan, and one that is over
    When the owner asks for the year 2027
    Then the trips are listed with what is planned and where to see them
    And what is still to do is listed, the earliest first
    And the trips service was asked for the year 2027

  Scenario: The days off
    Given two trips share a day off, and one goes on into the next year
    When the owner asks for the year 2027
    Then 3 of 26 days off are planned, and 23 are left

  Scenario: Nobody said how many days off there are
    Given the year has no trips and no number of days off
    When the owner asks for the year 2027
    Then no trips are listed, and it is not known how many days off are left

  Scenario Outline: A year that is not valid is not asked for
    When the owner asks for the year <year>
    Then it is refused as "invalid_input", saying "<reason>"
    And the trips service is asked nothing

    Examples:
      | year   | reason                                 |
      | 1999   | year must be a whole number between 20 |
      | 2101   | year must be a whole number between 20 |
      | nobody | year is required                       |

  Scenario Outline: The first and the last year
    Given the year has no trips and no number of days off
    When the owner asks for the year <year>
    Then the trips service was asked for the year <year>

    Examples:
      | year |
      | 2000 |
      | 2100 |

  Scenario: The trips service is down
    Given the trips service is down
    When the owner asks for the year 2027
    Then it is refused as "unavailable", saying "Hub could not complete this read"
