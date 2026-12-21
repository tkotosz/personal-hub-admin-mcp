Feature: Complete reminder
  Rules:
    - Only the current reminder occurrence can be completed.

  Scenario: The owner completes the current occurrence
    When the owner completes reminder "r1" occurrence "o1"
    Then the reminder completion is returned

  Scenario: A stale occurrence is refused
    When the owner completes a stale reminder occurrence
    Then the reminder request is refused as a conflict
