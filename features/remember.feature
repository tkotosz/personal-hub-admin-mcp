Feature: Remember
  Rules:
    - Save the intended note as written on a memory of either mind.
    - Give the owner the saved action's receipt.
    - If saving the note cannot be confirmed, identify the uncertain result before trying again.

  Scenario: Record a note on a known owner memory
    Given Brain confirms the note was saved
    When I ask to remember "The new tire is 32 millimeters wide." on the owner bicycle memory
    Then I receive the note receipt for the owner bicycle memory
    And the bicycle note was saved as "The new tire is 32 millimeters wide."

  Scenario: Record a note on a memory of Claude's own
    Given Brain confirms the note was saved
    When I ask to remember "Ask before deploying." on a memory of Claude's own
    Then the note was saved on that memory of Claude's own

  Scenario: The memory is named wrongly
    When I ask to remember "A note." on a memory named by its title
    Then the note is refused as "invalid_input"
    And Brain received no note

  Scenario: The memory changed before the note was saved
    Given Brain refuses the note because the memory changed
    When I ask to remember "The new tire is 32 millimeters wide." on the owner bicycle memory
    Then the note is refused as "conflict"

  Scenario: Brain could have saved the note
    Given Brain could not confirm the note was saved
    When I ask to remember "The new tire is 32 millimeters wide." on the owner bicycle memory
    Then the note outcome is uncertain and I am told where to verify it
