Feature: Save guidance
  Rules:
    - A core memory or a skill is saved as one change, and waits until the owner approves it.
    - A new one needs its name; a change names its memory, and gives only what changes.
    - What Brain refuses is given with its reason; what cannot be confirmed is never retried.

  Scenario: A new skill
    Given Brain saves the guidance
    When I save a new skill
    Then I am told that it waits for the owner, and where it is approved
    And Brain was asked to save all of it as a skill

  Scenario: A change of one part
    Given Brain saves the guidance
    When I change only the text of a skill
    Then Brain was asked to change only its text

  Scenario: An existing memory becomes a core memory
    Given Brain saves the guidance and nothing had to change
    When I save an existing memory as a core memory
    Then I am told that it waits for the owner, with no action to undo

  Scenario Outline: What is not valid is not sent
    When I save guidance with "<problem>"
    Then the guidance is refused as "invalid_input"
    And Brain was asked to save nothing

    Examples:
      | problem                |
      | no role                |
      | a role nobody knows    |
      | no name and no memory  |
      | a memory that is odd   |
      | a name that is too long|
      | a text that is no text |
      | an empty when          |

  Scenario Outline: Brain refuses it
    Given Brain refuses the guidance with "<code>"
    When I save a new skill
    Then the guidance is refused as "<kind>"

    Examples:
      | code             | kind          |
      | SKILL_NAME_TAKEN | conflict      |
      | HAS_ANOTHER_ROLE | conflict      |
      | SEVERAL_NOTES    | conflict      |
      | INVALID_VALUE    | invalid_input |

  Scenario Outline: It cannot be confirmed
    Given Brain gives <answer> after saving
    When I save a new skill
    Then the guidance is refused as "uncertain"

    Examples:
      | answer                    |
      | no confirmation           |
      | a payload without its row |
