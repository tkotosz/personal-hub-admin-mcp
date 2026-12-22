Feature: Read memory
  Rules:
    - One memory of either mind is read by its exact ID, with everything it has.
    - Its notes, other names and references come with their IDs, so that they can be changed.
    - A deleted memory is shown as deleted.
    - Opening a memory that is not deleted is told to Brain, which counts it a little; when that fails, the memory is read all the same.

  Scenario: A memory with everything it has
    Given Brain has the bicycle with a note, another name, a link and a reference
    When I read the bicycle
    Then I see its note, its other name, its link and its reference, each with its ID
    And Brain was told that the bicycle was opened

  Scenario: A memory with nothing but its title
    Given Brain has a memory of Claude's own with only a title
    When I read that memory of Claude's own
    Then I see its title and that it has nothing else

  Scenario: A deleted memory
    Given Brain has the bicycle, deleted
    When I read the bicycle
    Then I see when it was deleted
    And Brain was told of no opening

  Scenario: There is no such memory
    Given Brain has no such memory
    When I read the bicycle
    Then the reading is refused as "not_found"

  Scenario Outline: An answer that is not the memory asked for
    Given Brain answers the reading with "<answer>"
    When I read the bicycle
    Then the reading is refused as "unavailable"

    Examples:
      | answer         |
      | another memory |
      | nothing usable |
      | a failure      |

  Scenario: The memory is named wrongly
    When I read a memory by its title
    Then the reading is refused as "invalid_input"
    And Brain was not asked for a memory
