Feature: Find photos
  Rules:
    - Only the filters given narrow the list, and all of them have to hold.
    - A day starts at midnight UTC; a moment with another offset is the same moment in UTC.
    - Photos are listed a page at a time, 20 unless asked otherwise and at most 50, with how many there are in all.

  Scenario: The photos of a trip are found by when, where and who
    Given the photos service finds two photos and has more
    When the owner looks for photos of "Anna" within 500 m of the lake from "2026-07-18" to "2026-07-19T10:30:00+02:00"
    Then both photos are listed with their link
    And there is a next page
    And the photos service was asked for "Anna" within 500 m of the lake from "2026-07-18T00:00:00.000Z" to "2026-07-19T08:30:00.000Z"

  Scenario: Without filters the latest photos are listed
    Given the photos service finds two photos
    When the owner looks through the photos
    Then there is no next page
    And the photos service was asked for the latest 20

  Scenario: The next page of videos by words
    Given the photos service finds two photos
    When the owner looks for 5 videos with "lake" from the page "page-2"
    Then the photos service was asked for 5 videos with "lake" from the page "page-2"

  Scenario Outline: A search that is not valid is not asked for
    When the owner looks for photos with <problem>
    Then it is refused as "invalid_input"
    And the photos service is asked nothing

    Examples:
      | problem                      |
      | a day that does not exist    |
      | a moment without an offset   |
      | an end that is a word        |
      | a point without a longitude  |
      | a latitude above 90          |
      | a longitude below -180       |
      | a distance of 0              |
      | a distance above 1000000     |
      | a point that is a text       |
      | only spaces as a person      |
      | only spaces as words         |
      | a kind nobody knows          |
      | a page of 0                  |
      | a page of 51                 |
      | an empty page to start from  |

  Scenario Outline: The photos service gives no usable answer
    Given the photos service <trouble>
    When the owner looks through the photos
    Then it is refused as "unavailable"

    Examples:
      | trouble             |
      | is down             |
      | answers with no page |
