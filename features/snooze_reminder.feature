Feature: Snooze reminder
  Rules:
    - A reminder occurrence is snoozed to an explicit instant.

  Scenario: The owner snoozes the current occurrence
    When the owner snoozes reminder "r1" occurrence "o1" until "2027-03-15T10:00:00Z"
    Then the reminder snooze is returned

  Scenario: An instant without an offset is refused
    When the owner snoozes reminder "r1" occurrence "o1" until "2027-03-15T10:00:00"
    Then the reminder request is refused as invalid input
