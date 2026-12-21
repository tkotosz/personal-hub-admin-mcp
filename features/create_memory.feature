Feature: Create memory
  Rules:
    - A new memory is made with its kind, title and origin, as the owner's or as Claude's own know-how.
    - Its other names and its links to existing memories are added after it is made, one by one.
    - Every change is reported with its action, so that it can be undone.
    - The first refusal stops what is left, and says what was done before it.
    - What cannot be confirmed is never retried: the owner checks the memory first.

  Scenario: Make a memory with another name and a link
    Given Brain makes the memory "Water meter" and accepts its alias and link
    When I create a note "Water meter" from "the owner said so" called "Meter" and linked to the bicycle
    Then I receive the receipt of the new memory with 3 actions
    And Brain was asked to create, to add the alias, then to link, in that order

  Scenario: Make a memory of Claude's own
    Given Brain makes the memory "Prefers short answers" and accepts its alias and link
    When I create a Claude topic "Prefers short answers" from "the owner said so"
    Then Brain was asked to create it as Claude's own memory

  Scenario: A refused alias stops the links after it
    Given Brain makes the memory "Water meter" but refuses its alias
    When I create a note "Water meter" from "the owner said so" called "Meter" and linked to the bicycle
    Then the creation is refused as "conflict"
    And the refusal says the memory was made and the link was not tried

  Scenario Outline: A memory that is not valid is not sent
    When I create a note with "<problem>"
    Then the creation is refused as "invalid_input"
    And Brain received no creation

    Examples:
      | problem                    |
      | no title                   |
      | no origin                  |
      | a kind nobody knows        |
      | a mind nobody knows        |
      | a moment that is no date   |
      | properties that are a list |
      | an alias that is empty     |
      | a link of the wrong type   |

  Scenario: Brain could not confirm the memory was made
    Given Brain could not confirm the creation
    When I create a note "Water meter" from "the owner said so" called "Meter" and linked to the bicycle
    Then the creation is refused as "uncertain"
