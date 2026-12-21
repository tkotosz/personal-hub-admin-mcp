Feature: Change memory
  Rules:
    - Only what is given changes: fields, aliases and links of one memory.
    - An alias is removed by its ID or by its text, a link by the other memory and its type.
    - An alias or a link that is not there is refused before anything changes.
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
      | a moment that is no date |
      | an empty set of properties |
      | an alias that is empty   |
      | too many links           |

  Scenario: Brain could not confirm the change
    Given Brain could not confirm the change
    When I rename the bicycle "City bike" and link it to the helmet
    Then the change is refused as "uncertain"
