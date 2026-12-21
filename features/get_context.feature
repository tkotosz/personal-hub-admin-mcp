Feature: Get context
  Rules:
    - Read one active owner memory by its exact ID.
    - The summary gives the recorded place when it is an active owner memory.
    - The summary contains no notes or arbitrary links.

  Scenario: An owner memory with a recorded place
    Given the owner bicycle memory has an active owner place
    When I ask for context for the owner bicycle memory
    Then I see the bicycle and its recorded place

  Scenario Outline: An unavailable place stays out of the summary
    Given the owner bicycle memory has a "<kind>" place
    When I ask for context for the owner bicycle memory
    Then I see the bicycle without a recorded place

    Examples:
      | kind           |
      | private        |
      | deleted owner  |

  Scenario: A deleted memory is unavailable
    Given the owner bicycle memory was deleted
    When I ask for context for the owner bicycle memory
    Then the memory summary is refused as "not_found"

  Scenario: A returned memory must belong to the requested owner
    Given the bicycle result names a private memory
    When I ask for context for the owner bicycle memory
    Then the memory summary is refused as "unavailable"
