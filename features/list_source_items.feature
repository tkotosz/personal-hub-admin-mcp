Feature: List source items
  Rules:
    - The latest first seen is first.
    - A page is never the whole: totalCount says how many there are.

  Scenario: What came from a source
    Given the sync service has the item "New ferry line opens", and more of them
    When the owner asks what came from "ferry-news" since "2026-12-20"
    Then the item "New ferry line opens" is listed with its fields, one of 7, and where the next page starts
    And the sync service was asked for the first 20 of "ferry-news" since the start of "2026-12-20"

  Scenario: The next page of everything that came
    Given the sync service has the item "New ferry line opens", and more of them
    When the owner asks for the 5 that came after "cursor-1"
    Then the sync service was asked for the first 5 after "cursor-1"

  Scenario Outline: A question about items that is not valid is not sent
    When the owner asks what came with <problem>
    Then it is refused as "invalid_input", saying "<field>"
    And the sync service is asked nothing

    Examples:
      | problem          | field  |
      | an empty source  | source |
      | only a month     | since  |
      | a page of 51     | first  |

  Scenario: No usable answer about what came
    Given the sync service gives another answer
    When the owner asks for the 5 that came after "cursor-1"
    Then it is refused as "unavailable", saying "sync service"
