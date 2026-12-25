Feature: Find anime
  Rules:
    - Each title is given with the anime that may be meant by it; one without any has none.
    - Nothing is asked with titles that are not valid.

  Scenario: Titles of a list
    Given the anime service finds "Lantern Harbor" but not "Quiet Orbit"
    When the agent looks for the anime "Lantern Harbor, Quiet Orbit"
    Then "Lantern Harbor" has its match, and "Quiet Orbit" has none
    And the anime service was asked for "Lantern Harbor, Quiet Orbit"

  Scenario Outline: Titles that are not valid
    When the agent looks for <titles>
    Then it is refused as "invalid_input", saying "<reason>"
    And the anime service is asked nothing

    Examples:
      | titles                | reason                          |
      | no titles             | titles is required              |
      | an empty list         | titles must be a list of 1 to 25 |
      | 26 titles             | titles must be a list of 1 to 25 |
      | a title that is empty | titles 2 must be 1 to 200       |

  Scenario Outline: The anime service cannot search
    Given the anime service refuses to "find anime" with "<code>"
    When the agent looks for the anime "Lantern Harbor"
    Then it is refused as "<kind>", saying "<reason>"

    Examples:
      | code          | kind          | reason                      |
      | NOT_CONNECTED | unavailable   | in Admin: /connections      |
      | UNAVAILABLE   | unavailable   | Try again later             |
      | INVALID       | invalid_input | Nothing was read (INVALID)  |

  Scenario: The anime service gives no usable answer
    Given the anime service answers without the titles
    When the agent looks for the anime "Lantern Harbor"
    Then it is refused as "unavailable", saying "The anime service gave no usable answer"
