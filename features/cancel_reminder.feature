Feature: Cancel reminder
  Rules:
    - A canceled reminder ends for good, with its whole series.

  Scenario: The owner cancels a reminder
    When the owner cancels reminder "r1" occurrence "o1"
    Then the reminder cancellation is returned

  Scenario: A stale occurrence is refused
    When the owner cancels a stale reminder occurrence
    Then it is refused as "conflict", saying "current occurrence"

  Scenario: No occurrence is named
    When the owner cancels reminder "r1" occurrence " "
    Then it is refused as "invalid_input", saying "occurrence"
    And no reminder is read or saved
