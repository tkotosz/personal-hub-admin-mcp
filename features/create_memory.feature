Feature: Create memory
  Rules:
    - A new memory is made with its kind, title and origin, as the owner's or as the agent's own know-how.
    - It may say when it is worth knowing, shortly: that is shown with it when a conversation starts.
    - Its notes, its other names, its links to existing memories and its references are added after it is made, one by one.
    - A bookmark is a web page: it needs that page's address, and a page that a memory has already is not kept twice.
    - Every change is reported with its action, so that it can be undone.
    - The first refusal stops what is left, and says what was done before it.
    - What cannot be confirmed is never retried: the owner checks the memory first.

  Scenario: Make a memory with another name and a link
    Given Brain makes the memory "Water meter" and accepts its alias and link
    When I create a note "Water meter" from "the owner said so" called "Meter" and linked to the bicycle
    Then I receive the receipt of the new memory with 3 actions
    And Brain was asked to create, to add the alias, then to link, in that order

  Scenario: Make a memory with its text, its place and a reference
    Given Brain makes the memory "Water meter" and accepts its notes and reference
    When I create a note "Water meter" with two notes, a place and a reference
    Then I receive the receipt of the new memory with 4 actions
    And Brain was asked to create it there, then to add both notes and the reference

  Scenario: Make a topic that says when it is worth knowing
    Given Brain makes the memory "The model boat" and accepts its alias and link
    When I create a topic "The model boat" worth knowing when "the model boat is worked on"
    Then Brain was asked to create it with when it is worth knowing

  Scenario Outline: Make a memory of the agent's own
    Given <agent> is signed in
    And Brain makes the memory "Prefers short answers" and accepts its alias and link
    When I create a topic of my own "Prefers short answers" from "the owner said so"
    Then Brain was asked to create it in "<mind>"

    Examples:
      | agent   | mind    |
      | Claude  | CLAUDE  |
      | ChatGPT | CHATGPT |
      | Gemini  | GEMINI  |
      | Muse    | MUSE    |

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
      | the mind of another agent  |
      | a moment that is no date   |
      | properties that are a list |
      | an alias that is empty     |
      | a link of the wrong type   |
      | a place that is no memory  |
      | a note that is empty       |
      | an address that is empty   |
      | a too long when it applies |
      | a bookmark without a page  |
      | a bookmark of two pages    |
      | a bookmark of a file       |

  Scenario: Bookmark a page
    Given Brain makes the memory "Knots for sailors" and accepts its notes and reference
    And no memory has the page "https://www.example.test/knots"
    When I bookmark "https://WWW.Example.test/knots" as "Knots for sailors"
    Then Brain was asked to create a bookmark of the site "example.test" with the page "https://www.example.test/knots"

  Scenario: A page that a memory has already is not kept twice
    Given the memory "Knots for sailors" has the page "https://example.test/knots"
    When I bookmark "https://example.test/knots" as "Knots"
    Then the creation is refused as "conflict"
    And the refusal names the memory "Knots for sailors" and says to change it
    And Brain received no creation

  Scenario: A page that a deleted memory has can be brought back
    Given the deleted memory "Knots for sailors" has the page "https://example.test/knots"
    When I bookmark "https://example.test/knots" as "Knots"
    Then the creation is refused as "conflict"
    And the refusal names the memory "Knots for sailors" and says to undo its deletion
    And Brain received no creation

  Scenario Outline: Nothing is made when Brain does not say whether it has the page
    Given Brain answers "<answer>" about the page
    When I bookmark "https://example.test/knots" as "Knots"
    Then the creation is refused as "<refusal>"
    And Brain received no creation

    Examples:
      | answer               | refusal     |
      | not available        | unavailable |
      | nothing              | unavailable |
      | a memory without ID  | unavailable |
      | a memory without name | unavailable |

  Scenario: Brain could not confirm the memory was made
    Given Brain could not confirm the creation
    When I create a note "Water meter" from "the owner said so" called "Meter" and linked to the bicycle
    Then the creation is refused as "uncertain"
