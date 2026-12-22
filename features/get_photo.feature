Feature: Get photo
  Rules:
    - The small picture is shown beside the facts, never among them.
    - A photo without a small picture is still told about.

  Scenario: A photo is seen
    Given the photos service has the photo "photo-1" with a small picture
    When the owner looks at the photo "photo-1"
    Then the photo is told with its size and its camera
    And its small picture is shown
    And the photos service was asked for the photo "photo-1"

  Scenario Outline: A photo without a small picture
    Given the photos service has the photo "photo-1" with <picture>
    When the owner looks at the photo "photo-1"
    Then the photo is told with its size and its camera
    And no picture is shown

    Examples:
      | picture          |
      | no small picture |
      | an empty picture |

  Scenario: A photo that is not there
    Given the photos service has no such photo
    When the owner looks at the photo "photo-9"
    Then it is refused as "not_found"

  Scenario Outline: The photos service gives no usable answer
    Given the photos service <trouble>
    When the owner looks at the photo "photo-1"
    Then it is refused as "unavailable"

    Examples:
      | trouble               |
      | is down               |
      | answers with no photo |
      | answers with a text   |

  Scenario Outline: Without a photo to look at nothing is asked for
    When the owner looks at the photo "<photo>"
    Then it is refused as "invalid_input"
    And the photos service is asked nothing

    Examples:
      | photo |
      |       |
      | none  |
