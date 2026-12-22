Feature: Change memory
  Rules:
    - Only what is given changes: fields, notes, aliases, links and references of one memory.
    - An alias is removed by its ID or by its text, a link by the other memory and its type, a reference by its ID or its address.
    - A note is rewritten or removed by its ID.
    - What is not on the memory is refused before anything changes.
    - The first refusal stops what is left, and says what was done before it.

  Scenario: Change the title and the other names
    Given Brain accepts every change of the bicycle
    When I rename the bicycle "City bike", add the alias "Bike" and remove the alias "Old bike"
    Then I receive the receipt of the bicycle with 3 actions
    And the changes were made in the order of fields, removal, addition

  Scenario: Take a link away
    Given Brain knows the bicycle's alias and its link with the helmet
    When I unlink the helmet from the bicycle
    Then I receive the receipt of the bicycle with 1 actions
    And Brain was asked to remove that link

  Scenario: An alias that is not there is refused before anything changes
    Given Brain knows the bicycle's alias and its link with the helmet
    When I rename the bicycle "City bike" and remove the alias "Missing"
    Then the change is refused as "not_found"
    And Brain was asked to change nothing

  Scenario: Remove an alias by its ID
    Given Brain accepts every change of the bicycle
    When I remove the alias with its ID from the bicycle
    Then I receive the receipt of the bicycle with 1 actions
    And Brain was asked to remove the alias by its ID

  Scenario: Empty a moment and replace the properties
    Given Brain accepts every change of the bicycle
    When I clear when the bicycle happened
    Then I receive the receipt of the bicycle with 1 actions
    And Brain was asked to change the moments and the properties

  Scenario Outline: Say when a memory is worth knowing, or no longer say it
    Given Brain accepts every change of the bicycle
    When I set when the bicycle is worth knowing to "<when>"
    Then Brain was asked to change only when it is worth knowing, to "<when>"

    Examples:
      | when               |
      | a ride is planned  |
      | nothing            |

  Scenario: A link of a type the memory does not have is refused
    Given Brain knows the bicycle's alias and its link with the helmet
    When I unlink the helmet from the bicycle by a type it has no link of
    Then the change is refused as "not_found"
    And Brain was asked to change nothing

  Scenario: The memory is named wrongly
    When I change another memory by the wrong ID
    Then the change is refused as "invalid_input"
    And Brain received no change

  Scenario: A deleted memory is refused
    Given the bicycle was deleted
    When I remove the alias "Old bike" from the bicycle
    Then the change is refused as "not_found"

  Scenario: A link added after a refused change is not tried
    Given Brain refuses the new title of the bicycle
    When I rename the bicycle "City bike" and link it to the helmet
    Then the change is refused as "invalid_input"
    And the refusal says nothing was done before it and a further step was not tried

  Scenario: A change that is not valid is not sent
    When I ask to change the bicycle in no way
    Then the change is refused as "invalid_input"
    And Brain received no change

  Scenario Outline: A value that is not valid is not sent
    When I change the bicycle with "<problem>"
    Then the change is refused as "invalid_input"
    And Brain received no change

    Examples:
      | problem                  |
      | an empty title           |
      | an empty when it applies |
      | a moment that is no date |
      | an empty set of properties |
      | an alias that is empty   |
      | too many links           |
      | a place that is no memory |
      | a note to change without its text |
      | notes to change that are no list |
      | a note to remove by its text |
      | too many notes to remove |
      | an address that is empty |

  Scenario: Brain could not confirm the change
    Given Brain could not confirm the change
    When I rename the bicycle "City bike" and link it to the helmet
    Then the change is refused as "uncertain"

  Scenario: Rewrite one note and remove another
    Given Brain accepts every change of the bicycle's notes and references
    When I rewrite the first note of the bicycle as "Tires: 32 mm" and remove the second
    Then I receive the receipt of the bicycle with 2 actions
    And Brain was asked to remove the second note, then to rewrite the first

  Scenario Outline: A note of another memory is refused before anything changes
    Given Brain accepts every change of the bicycle's notes and references
    When I rename the bicycle and <change> a note it does not have
    Then the change is refused as "not_found"
    And Brain was asked to change nothing

    Examples:
      | change  |
      | rewrite |
      | remove  |

  Scenario Outline: Replace a reference
    Given Brain accepts every change of the bicycle's notes and references
    When I replace the reference of the bicycle, named by its <name>
    Then I receive the receipt of the bicycle with 2 actions
    And Brain was asked to remove the old reference, then to add the new one

    Examples:
      | name    |
      | address |
      | ID      |

  Scenario: A reference that is not there is refused before anything changes
    Given Brain accepts every change of the bicycle's notes and references
    When I remove a reference the bicycle does not have
    Then the change is refused as "not_found"
    And Brain was asked to change nothing

  Scenario: Say where it happened, and take that back
    Given Brain accepts every change of the bicycle
    When I set where the bicycle happened to the helmet's place
    Then Brain was asked to set that place
    When I clear where the bicycle happened
    Then Brain was asked to clear the place

  Scenario: What the memory has can't be read
    Given Brain tells only half of what the bicycle has
    When I remove the alias "Old bike" from the bicycle
    Then the change is refused as "unavailable"
